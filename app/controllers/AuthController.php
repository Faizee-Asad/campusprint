<?php
/**
 * Authentication Controller.
 *
 * Handles:
 *  - GET  /login               Unified login page (Student OTP + Shop/Admin password)
 *  - POST /api/auth/send-otp   Send OTP to student mobile number (rate-limited)
 *  - POST /api/auth/verify-otp Verify OTP & create/sign in customer session
 *  - POST /login/staff         Email + password login for owner / delivery / super_admin
 *  - POST /logout              Destroy session cleanly
 */

declare(strict_types=1);

class AuthController extends Controller
{
    public function showLogin(Request $request): void
    {
        $activeTab = $request->query('tab') === 'staff' ? 'staff' : 'customer';

        $this->render('auth/login', [
            'pageTitle' => 'Sign In — ' . config('app.name'),
            'activeTab' => $activeTab,
        ]);
    }

    /**
     * JSON API: send OTP to a customer's 10-digit Indian mobile number.
     */
    public function sendOtp(Request $request): void
    {
        $v = Validator::make($request->all(), [
            'phone' => 'required|phone',
        ], ['phone' => 'Mobile number']);

        if ($v->fails()) {
            $this->json([
                'ok'      => false,
                'message' => $v->firstError(),
                'errors'  => $v->errors(),
            ], 422);
        }

        $phone = Security::normalizePhone((string) $request->input('phone'));
        if ($phone === null) {
            $this->json([
                'ok'      => false,
                'message' => 'Please enter a valid 10-digit Indian mobile number.',
            ], 422);
        }

        $result = OtpService::send($phone, $request->ip());
        $status = (int) ($result['status'] ?? 200);
        unset($result['status']);

        $this->json($result, $status);
    }

    /**
     * JSON API: verify OTP and sign in (auto-registering new student accounts).
     */
    public function verifyOtp(Request $request): void
    {
        $v = Validator::make($request->all(), [
            'phone' => 'required|phone',
            'otp'   => 'required|regex:/^\d{6}$/',
        ], [
            'phone' => 'Mobile number',
            'otp'   => 'OTP code',
        ]);

        if ($v->fails()) {
            $this->json([
                'ok'      => false,
                'message' => $v->firstError(),
                'errors'  => $v->errors(),
            ], 422);
        }

        $phone = Security::normalizePhone((string) $request->input('phone'));
        $otp   = trim((string) $request->input('otp'));

        if ($phone === null) {
            $this->json(['ok' => false, 'message' => 'Invalid mobile number.'], 422);
        }

        $check = OtpService::verify($phone, $otp);
        if (!$check['ok']) {
            $status = (int) ($check['status'] ?? 422);
            $this->json([
                'ok'      => false,
                'message' => $check['message'],
            ], $status);
        }

        $user = User::findByPhone($phone);
        $isNew = false;

        if ($user === null) {
            $user = User::createCustomerByPhone($phone);
            $isNew = true;
            Security::audit('customer_registered', 'user', (int) $user['id'], [
                'phone' => Security::maskPhone($phone),
            ], (int) $user['id'], 'customer');
        }

        if (($user['status'] ?? '') !== 'active') {
            Security::audit('login_blocked_banned', 'user', (int) $user['id'], [
                'role' => $user['role'],
            ], (int) $user['id'], (string) $user['role']);
            $this->json([
                'ok'      => false,
                'message' => 'This account has been suspended. Please contact support.',
            ], 403);
        }

        Auth::loginUser($user);

        // Prompt brand-new or unnamed students to complete their profile
        $redirect = ($isNew || empty($user['name']))
            ? '/profile'
            : Auth::homeRouteForRole((string) $user['role']);

        $this->json([
            'ok'       => true,
            'message'  => 'Signed in successfully.',
            'redirect' => url($redirect),
            'csrf'     => Csrf::token(),
        ]);
    }

    /**
     * Form POST: email + password sign-in for shop owners, delivery staff, and super admins.
     */
    public function staffLogin(Request $request): void
    {
        $v = Validator::make($request->all(), [
            'email'    => 'required|email',
            'password' => 'required|min:6',
        ]);

        if ($v->fails()) {
            Session::flashOld(['email' => (string) $request->input('email')]);
            Session::flash('error', (string) $v->firstError());
            $this->redirect('/login?tab=staff');
        }

        $email = strtolower(trim((string) $request->input('email')));
        $password = (string) $request->input('password');

        // Brute-force protection: max 10 staff login attempts per 15 min per IP + email
        $rateKey = 'staff_login:' . sha1($request->ip() . '|' . $email);
        if (!Security::checkRateLimit($rateKey, 10, 900)) {
            Session::flashOld(['email' => $email]);
            Session::flash('error', 'Too many failed login attempts. Please wait 15 minutes and try again.');
            $this->redirect('/login?tab=staff');
        }

        $user = User::findByEmail($email);

        // Allow only non-customer roles to authenticate via password
        $isStaff = $user !== null && in_array((string) $user['role'], ['owner', 'delivery', 'super_admin'], true);
        $validPassword = $isStaff && !empty($user['password_hash']) && Security::verifyPassword($password, (string) $user['password_hash']);

        if (!$validPassword) {
            Security::audit('staff_login_failed', 'user', $user ? (int) $user['id'] : null, ['email' => $email]);
            Session::flashOld(['email' => $email]);
            Session::flash('error', 'Invalid email or password.');
            $this->redirect('/login?tab=staff');
        }

        if (($user['status'] ?? '') !== 'active') {
            Security::audit('login_blocked_banned', 'user', (int) $user['id'], ['role' => $user['role']]);
            Session::flash('error', 'This account has been suspended. Please contact the administrator.');
            $this->redirect('/login?tab=staff');
        }

        Auth::loginUser($user);
        Session::flash('success', 'Welcome back, ' . ($user['name'] ?: 'Team Member') . '.');
        $this->redirect(Auth::homeRouteForRole((string) $user['role']));
    }

    /**
     * Form POST: log out and destroy the current session.
     */
    public function logout(Request $request): void
    {
        Auth::logout();
        Session::start(config('session'));
        Csrf::rotate();
        Session::flash('success', 'You have been signed out safely.');
        $this->redirect('/login');
    }
}
