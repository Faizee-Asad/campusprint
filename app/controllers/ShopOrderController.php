<?php
/**
 * Shop Owner Live Queue Controller — Milestone 7.
 *
 * Strictly tenant-isolated to the authenticated owner's shop_id (Super Admin can
 * inspect via Session::get('admin_active_shop_id')).
 * Marking orders 'delivered' requires 4-digit Customer OTP verification (Milestone 8).
 */

declare(strict_types=1);

class ShopOrderController extends Controller
{
    public function queue(Request $request): void
    {
        $shop = $this->requireShop($request);
        if ($shop === null) {
            return;
        }

        $filter = (string) $request->query('filter', 'active');
        $shopId = (int) $shop['id'];

        $this->render('shop/orders', [
            'pageTitle' => 'Order Queue — ' . $shop['name'],
            'shopTab'   => 'orders',
            'shop'      => $shop,
            'filter'    => $filter,
            'orders'    => Order::listForShop($shopId, $filter),
            'stats'     => Order::todayStatsForShop($shopId),
            'maxId'     => Order::maxOrderIdForShop($shopId),
        ]);
    }

    public function show(Request $request): void
    {
        $shop = $this->requireShop($request);
        if ($shop === null) {
            return;
        }

        $orderId = (int) $request->param('id');
        $order = Order::findByIdForShop($orderId, (int) $shop['id']);
        if ($order === null) {
            (new ErrorController())->show($request, 404, 'Order Not Found', 'This order does not exist or belongs to another shop.');
            return;
        }

        $files = Order::filesForOrder($orderId);
        $history = Order::historyForOrder($orderId);
        $hasLiveFiles = false;
        foreach ($files as $f) {
            if (empty($f['file_deleted_at'])) {
                $hasLiveFiles = true;
                break;
            }
        }

        $this->render('shop/order_detail', [
            'pageTitle'    => 'Order ' . $order['order_no'] . ' — ' . $shop['name'],
            'shopTab'      => 'orders',
            'shop'         => $shop,
            'order'        => $order,
            'files'        => $files,
            'history'      => $history,
            'hasLiveFiles' => $hasLiveFiles,
        ]);
    }

    /**
     * GET /api/shop/orders/poll?since=ID — Polling endpoint for 10s live queue alert.
     */
    public function poll(Request $request): void
    {
        $shop = $this->requireShopJson();
        if ($shop === null) {
            return;
        }

        $sinceId = max(0, (int) $request->query('since', 0));
        $shopId = (int) $shop['id'];
        $newOrders = Order::newSinceForShop($shopId, $sinceId);

        $this->json([
            'ok'         => true,
            'max_id'     => Order::maxOrderIdForShop($shopId),
            'new_count'  => count($newOrders),
            'new_orders' => $newOrders,
            'stats'      => Order::todayStatsForShop($shopId),
        ]);
    }

    public function accept(Request $request): void
    {
        $shop = $this->requireShop($request);
        if ($shop === null) {
            return;
        }

        $orderId = (int) $request->param('id');
        $eta = (int) $request->input('eta_minutes', 30);
        $ok = Order::acceptByShop($orderId, (int) $shop['id'], (int) Auth::id(), $eta);

        if ($ok) {
            Security::audit('order_accepted', 'order', $orderId, ['shop_id' => $shop['id'], 'eta' => $eta]);
            $ord = Order::findByIdForShop($orderId, (int) $shop['id']);
            if ($ord !== null) {
                Notification::push((int) $ord['customer_id'], 'Order Accepted: ' . $ord['order_no'], "Estimated delivery in {$eta} min.", '/orders/' . $ord['order_no']);
            }
            $this->respondAction($request, true, "Order accepted (ETA {$eta} min).", '/shop/orders/' . $orderId);
        } else {
            $this->respondAction($request, false, 'Could not accept order in its current state.', '/shop/orders/' . $orderId, 409);
        }
    }

    public function reject(Request $request): void
    {
        $shop = $this->requireShop($request);
        if ($shop === null) {
            return;
        }

        $orderId = (int) $request->param('id');
        $reason = trim((string) $request->input('reason', ''));
        $ok = Order::rejectByShop($orderId, (int) $shop['id'], (int) Auth::id(), $reason);

        if ($ok) {
            Security::audit('order_rejected', 'order', $orderId, ['shop_id' => $shop['id'], 'reason' => $reason]);
            $this->respondAction($request, true, 'Order rejected.', '/shop/orders');
        } else {
            $this->respondAction($request, false, 'Could not reject order in its current state.', '/shop/orders/' . $orderId, 409);
        }
    }

    public function requestChange(Request $request): void
    {
        $shop = $this->requireShop($request);
        if ($shop === null) {
            return;
        }

        $orderId = (int) $request->param('id');
        $note = trim((string) $request->input('note', ''));
        $ok = Order::requestChangeByShop($orderId, (int) $shop['id'], (int) Auth::id(), $note);

        if ($ok) {
            Security::audit('order_change_requested', 'order', $orderId, ['shop_id' => $shop['id'], 'note' => $note]);
            $this->respondAction($request, true, 'Change request sent to student.', '/shop/orders/' . $orderId);
        } else {
            $this->respondAction($request, false, 'Cannot request a change in the current order state.', '/shop/orders/' . $orderId, 409);
        }
    }

    public function updateStatus(Request $request): void
    {
        $shop = $this->requireShop($request);
        if ($shop === null) {
            return;
        }

        $orderId = (int) $request->param('id');
        $target = (string) $request->input('status', '');
        $note = trim((string) $request->input('note', ''));

        if ($target === 'delivered') {
            $this->respondAction($request, false, 'Marking delivered requires customer 4-digit OTP verification (Milestone 8).', '/shop/orders/' . $orderId, 422);
            return;
        }

        $ok = Order::updateStatusByShop($orderId, (int) $shop['id'], (int) Auth::id(), $target, $note);
        if ($ok) {
            Security::audit('order_status_updated', 'order', $orderId, ['shop_id' => $shop['id'], 'status' => $target]);
            $ord = Order::findByIdForShop($orderId, (int) $shop['id']);
            if ($ord !== null) {
                Notification::push((int) $ord['customer_id'], 'Order Update: ' . $ord['order_no'], 'Status is now: ' . Order::statusLabel($target) . '.', '/orders/' . $ord['order_no']);
            }
            $this->respondAction($request, true, 'Status updated to ' . Order::statusLabel($target) . '.', '/shop/orders/' . $orderId);
        } else {
            $this->respondAction($request, false, 'Invalid status transition.', '/shop/orders/' . $orderId, 409);
        }
    }

    public function confirmPrice(Request $request): void
    {
        $shop = $this->requireShop($request);
        if ($shop === null) {
            return;
        }

        $orderId = (int) $request->param('id');
        $rupees = (float) $request->input('total_rupees', -1);
        if ($rupees < 0) {
            Session::flash('error', 'Enter a valid order total.');
            $this->redirect('/shop/orders/' . $orderId);
        }

        $ok = Order::confirmPriceByShop($orderId, (int) $shop['id'], (int) round($rupees * 100), (int) Auth::id());
        if ($ok) {
            Session::flash('success', 'Final price confirmed.');
        } else {
            Session::flash('error', 'Order not found.');
        }
        $this->redirect('/shop/orders/' . $orderId);
    }

    /**
     * Owner early privacy deletion of uploaded files.
     */
    public function deleteFiles(Request $request): void
    {
        $shop = $this->requireShop($request);
        if ($shop === null) {
            return;
        }

        $orderId = (int) $request->param('id');
        $order = Order::findByIdForShop($orderId, (int) $shop['id']);
        if ($order === null) {
            Session::flash('error', 'Order not found.');
            $this->redirect('/shop/orders');
        }

        $count = Order::deleteFilesForOrder($orderId);
        Security::audit('shop_deleted_files', 'order', $orderId, ['files_deleted' => $count]);
        Session::flash('success', $count > 0 ? "Deleted {$count} file(s) permanently." : 'Files were already deleted.');
        $this->redirect('/shop/orders/' . $orderId);
    }

    /**
     * GET /shop/files/{fileId}/download — Authenticated tenant-isolated file streaming.
     * (Expiring HMAC signed URLs /file/{token} arrive in Milestone 9.)
     */
    public function downloadFile(Request $request): void
    {
        $shop = $this->requireShop($request);
        if ($shop === null) {
            return;
        }

        $fileId = (int) $request->param('fileId');
        $file = Order::findFileForShop($fileId, (int) $shop['id']);
        if ($file === null || !empty($file['file_deleted_at'])) {
            (new ErrorController())->show($request, 404, 'File Unavailable', 'This file was deleted for privacy or does not belong to your shop.');
            return;
        }

        $path = rtrim((string) config('uploads.private_dir'), '/\\') . DIRECTORY_SEPARATOR . basename((string) $file['stored_name']);
        if (!is_file($path)) {
            (new ErrorController())->show($request, 404, 'File Missing', 'The uploaded file is no longer present on storage.');
            return;
        }

        $inline = $request->query('inline') === '1' && in_array($file['mime'], ['application/pdf', 'image/jpeg', 'image/png'], true);
        $safeName = preg_replace('/[^A-Za-z0-9._\- ]/', '_', basename((string) $file['original_name'])) ?: 'document';

        Security::audit('shop_file_accessed', 'order_file', $fileId, ['order_id' => $file['order_id']]);

        header('Content-Type: ' . $file['mime']);
        header('Content-Length: ' . filesize($path));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store, max-age=0');
        header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $safeName . '"');
        readfile($path);
        exit;
    }

    private function respondAction(Request $request, bool $ok, string $message, string $redirectTo, int $errStatus = 400): void
    {
        if ($request->wantsJson()) {
            $this->json(['ok' => $ok, 'message' => $message], $ok ? 200 : $errStatus);
        }
        Session::flash($ok ? 'success' : 'error', $message);
        $this->redirect($redirectTo);
    }

    private function requireShop(Request $request): ?array
    {
        $user = Auth::user();
        if ($user === null) {
            $this->redirect('/login');
        }
        $shop = $this->resolveShopForUser($user, $request);
        if ($shop === null) {
            $this->render('shop/no_shop', [
                'pageTitle' => 'Shop Not Assigned — ' . config('app.name'),
                'user'      => $user,
            ]);
            return null;
        }
        return $shop;
    }

    private function requireShopJson(): ?array
    {
        $user = Auth::user();
        if ($user === null) {
            $this->json(['ok' => false, 'message' => 'Authentication required.'], 401);
        }
        $shop = $this->resolveShopForUser($user, request());
        if ($shop === null) {
            $this->json(['ok' => false, 'message' => 'No shop assigned.'], 404);
        }
        return $shop;
    }

    private function resolveShopForUser(array $user, Request $request): ?array
    {
        if ($user['role'] === 'super_admin') {
            $requestedId = (int) $request->query('shop_id', Session::get('admin_active_shop_id', 0));
            $shop = $requestedId > 0 ? Shop::find($requestedId) : null;
            if ($shop === null) {
                $all = Shop::all();
                $shop = $all[0] ?? null;
            }
            if ($shop !== null) {
                Session::set('admin_active_shop_id', (int) $shop['id']);
            }
            return $shop;
        }
        return Shop::findByOwner((int) $user['id']);
    }
}
