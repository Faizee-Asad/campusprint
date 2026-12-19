<?php
/**
 * Delivery Handover (OTP), Batch Runs, Route Sheet & Payment Ledger Controller — Milestone 8.
 */

declare(strict_types=1);

class DeliveryPaymentController extends Controller
{
    /**
     * POST /api/shop/orders/{id}/deliver — Verify 4-digit customer OTP & mark delivered.
     */
    public function deliver(Request $request): void
    {
        $shop = $this->requireShop($request);
        if ($shop === null) {
            return;
        }

        $orderId    = (int) $request->param('id');
        $otp        = (string) $request->input('delivery_otp', '');
        $markPaid   = !empty($request->input('mark_paid'));
        $payMode    = (string) $request->input('payment_mode', 'cod');
        $payRef     = trim((string) $request->input('payment_reference', ''));

        $res = Order::deliverWithOtp($orderId, (int) $shop['id'], $otp, (int) Auth::id(), $markPaid, $payMode, $payRef);

        if ($request->wantsJson()) {
            $this->json(['ok' => $res['ok'], 'message' => $res['message']], (int) ($res['status'] ?? 200));
        }

        Session::flash($res['ok'] ? 'success' : 'error', $res['message']);
        $this->redirect('/shop/orders/' . $orderId);
    }

    /**
     * POST /api/payments/mark-paid — Record cash/UPI payment against a shop's order.
     */
    public function markPaid(Request $request): void
    {
        $shop = $this->requireShop($request);
        if ($shop === null) {
            return;
        }

        $orderId    = (int) $request->input('order_id', 0);
        $mode       = (string) $request->input('mode', 'cod');
        $status     = (string) $request->input('status', 'paid');
        $amountRupees = $request->input('amount_rupees');
        $amountPaise  = ($amountRupees !== null && $amountRupees !== '') ? (int) round(((float) $amountRupees) * 100) : 0;
        $ref        = trim((string) $request->input('reference', ''));

        $ok = Payment::recordForShopOrder($orderId, (int) $shop['id'], $mode, $amountPaise, $status, $ref, (int) Auth::id());
        if ($ok) {
            Security::audit('payment_marked', 'order', $orderId, ['mode' => $mode, 'status' => $status, 'reference' => $ref]);
        }

        if ($request->wantsJson()) {
            $this->json([
                'ok'      => $ok,
                'message' => $ok ? 'Payment recorded.' : 'Could not record payment.',
            ], $ok ? 200 : 422);
        }

        Session::flash($ok ? 'success' : 'error', $ok ? 'Payment marked as ' . str_replace('_', ' ', $status) . '.' : 'Could not record payment.');
        $redirectBack = (string) $request->input('redirect_to', '/shop/ledger');
        if (!str_starts_with($redirectBack, '/shop')) {
            $redirectBack = '/shop/ledger';
        }
        $this->redirect($redirectBack);
    }

    /**
     * GET /shop/runs — Suggested batch groups by hostel + slot and existing delivery runs.
     */
    public function runs(Request $request): void
    {
        $shop = $this->requireShop($request);
        if ($shop === null) {
            return;
        }

        $shopId = (int) $shop['id'];
        $this->render('shop/runs', [
            'pageTitle' => 'Delivery Runs — ' . $shop['name'],
            'shopTab'   => 'runs',
            'shop'      => $shop,
            'groups'    => DeliveryRun::batchableGroupsForShop($shopId),
            'runs'      => DeliveryRun::listForShop($shopId),
        ]);
    }

    public function createRun(Request $request): void
    {
        $shop = $this->requireShop($request);
        if ($shop === null) {
            return;
        }

        $hostelId = (int) $request->input('hostel_id', 0);
        $orderIds = $request->input('order_ids', []);
        $personName = trim((string) $request->input('delivery_person_name', 'Shop Owner'));
        $personPhone = trim((string) $request->input('delivery_person_phone', (string) $shop['phone']));

        if ($hostelId <= 0 || !is_array($orderIds) || empty($orderIds)) {
            Session::flash('error', 'Select at least one order to create a delivery run.');
            $this->redirect('/shop/runs');
        }

        $runId = DeliveryRun::createForShop((int) $shop['id'], $hostelId, $orderIds, $personName, $personPhone, (int) Auth::id());
        Security::audit('delivery_run_created', 'delivery_run', $runId, ['hostel_id' => $hostelId, 'count' => count($orderIds)]);
        Session::flash('success', "Created delivery run #{$runId}.");
        $this->redirect('/shop/runs');
    }

    public function startRun(Request $request): void
    {
        $shop = $this->requireShop($request);
        if ($shop === null) {
            return;
        }

        $runId = (int) $request->param('id');
        if (DeliveryRun::startForShop($runId, (int) $shop['id'], (int) Auth::id())) {
            Security::audit('delivery_run_started', 'delivery_run', $runId);
            Session::flash('success', "Run #{$runId} started — ready orders marked Out for delivery.");
        } else {
            Session::flash('error', 'Could not start delivery run.');
        }
        $this->redirect('/shop/runs');
    }

    public function completeRun(Request $request): void
    {
        $shop = $this->requireShop($request);
        if ($shop === null) {
            return;
        }

        $runId = (int) $request->param('id');
        if (DeliveryRun::completeForShop($runId, (int) $shop['id'])) {
            Security::audit('delivery_run_completed', 'delivery_run', $runId);
            Session::flash('success', "Run #{$runId} marked completed.");
        } else {
            Session::flash('error', 'Could not complete delivery run.');
        }
        $this->redirect('/shop/runs');
    }

    /**
     * GET /shop/runs/{id}/sheet — Clean print-ready combined hostel route sheet.
     */
    public function routeSheet(Request $request): void
    {
        $shop = $this->requireShop($request);
        if ($shop === null) {
            return;
        }

        $runId = (int) $request->param('id');
        $run = DeliveryRun::findForShop($runId, (int) $shop['id']);
        if ($run === null) {
            (new ErrorController())->show($request, 404, 'Run Not Found', 'Delivery run not found.');
            return;
        }

        $orders = DeliveryRun::ordersForRun($runId);
        $this->render('shop/route_sheet', [
            'pageTitle' => "Route Sheet — Run #{$runId}",
            'run'       => $run,
            'orders'    => $orders,
        ], null); // Standalone printable page without app nav/footer
    }

    /**
     * GET /shop/ledger — Owner cash & UPI collection ledger.
     */
    public function ledger(Request $request): void
    {
        $shop = $this->requireShop($request);
        if ($shop === null) {
            return;
        }

        $shopId = (int) $shop['id'];
        $this->render('shop/ledger', [
            'pageTitle' => 'Cash & UPI Ledger — ' . $shop['name'],
            'shopTab'   => 'ledger',
            'shop'      => $shop,
            'summary'   => Payment::summaryForShop($shopId),
            'unpaid'    => Payment::unpaidOrdersForShop($shopId),
            'payments'  => Payment::recentForShop($shopId),
        ]);
    }

    private function requireShop(Request $request): ?array
    {
        $user = Auth::user();
        if ($user === null) {
            $this->redirect('/login');
        }
        $shop = null;
        if ($user['role'] === 'super_admin') {
            $requestedId = (int) $request->query('shop_id', Session::get('admin_active_shop_id', 0));
            $shop = $requestedId > 0 ? Shop::find($requestedId) : null;
            if ($shop === null) {
                $all = Shop::all();
                $shop = $all[0] ?? null;
            }
        } else {
            $shop = Shop::findByOwner((int) $user['id']);
        }
        if ($shop === null) {
            $this->render('shop/no_shop', [
                'pageTitle' => 'Shop Not Assigned — ' . config('app.name'),
                'user'      => $user,
            ]);
            return null;
        }
        return $shop;
    }
}
