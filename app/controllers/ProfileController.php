<?php
/**
 * Profile Controller — allows any authenticated user to view/update their profile.
 * Also hosts temporary role-gated dashboard views for /shop and /admin until
 * Milestones 7 and 11 build the full dashboards.
 */

declare(strict_types=1);

class ProfileController extends Controller
{
    public function show(Request $request): void
    {
        $user = Auth::user();
        $hostels = [];
        try {
            $hostels = Hostel::all(true);
        } catch (Throwable) {
            $hostels = [];
        }

        $this->render('profile/index', [
            'pageTitle' => 'My Profile — ' . config('app.name'),
            'user'      => $user,
            'hostels'   => $hostels,
        ]);
    }

    public function update(Request $request): void
    {
        $user = Auth::user();
        if ($user === null) {
            $this->redirect('/login');
        }

        $v = Validator::make($request->all(), [
            'name'             => 'required|min:2|max:100',
            'hostel_id'        => 'int',
            'room_info'        => 'max:100',
            'college_id_last4' => 'regex:/^\d{4}$/',
        ], [
            'name'             => 'Full name',
            'hostel_id'        => 'Hostel',
            'room_info'        => 'Room / Block',
            'college_id_last4' => 'College ID (last 4 digits)',
        ]);

        if ($v->fails()) {
            Session::flashOld($request->all());
            Session::flash('error', (string) $v->firstError());
            $this->redirect('/profile');
        }

        $data = $v->validated();
        if (!empty($data['hostel_id']) && Hostel::find((int) $data['hostel_id']) === null) {
            Session::flash('error', 'Selected hostel does not exist.');
            $this->redirect('/profile');
        }

        User::updateProfile((int) $user['id'], $data);
        Security::audit('profile_updated', 'user', (int) $user['id']);

        Session::flash('success', 'Profile saved successfully.');
        $this->redirect('/profile');
    }

    /**
     * Minimal placeholder dashboard for owner/delivery role verification (expanded in M7).
     */
    public function shopStub(Request $request): void
    {
        $this->render('profile/role_stub', [
            'pageTitle'  => 'Shop Panel — ' . config('app.name'),
            'panelTitle' => 'Shop Owner Panel',
            'milestone'  => 'Milestone 4 (Setup) & Milestone 7 (Live Order Queue)',
            'user'       => Auth::user(),
            'summary'    => 'Role-based access check passed for shop owner / delivery staff.',
        ]);
    }

    /**
     * Minimal placeholder dashboard for super_admin role verification (expanded in M3/M11).
     */
    public function adminStub(Request $request): void
    {
        $this->render('profile/role_stub', [
            'pageTitle'  => 'Super Admin — ' . config('app.name'),
            'panelTitle' => 'Super Admin Panel',
            'milestone'  => 'Milestone 3 (Cities, Colleges, Hostels, Shops CRUD)',
            'user'       => Auth::user(),
            'summary'    => 'Role-based access check passed for Super Admin.',
        ]);
    }
}
