<?php
/**
 * Order Creation Controller — Milestone 5.
 *
 * Handles:
 *  - GET  /new-order         Mobile-first stepper UI (Upload → Options → Delivery → Confirm)
 *  - POST /api/upload        Validated upload into private storage/uploads/
 *  - POST /api/upload/remove Delete a staged temp upload belonging to current user
 *  - POST /api/price/quote   Authoritative server-side price calculation
 *  - POST /api/orders        Place order (server recalculates, enforces cutoff & limits)
 *  - GET  /orders/{order_no} Order confirmation view (expanded with tracking/cancel in M6)
 */

declare(strict_types=1);

class OrderController extends Controller
{
    public function create(Request $request): void
    {
        $user = Auth::user();
        $hostels = Hostel::all(true);

        // Pre-select user's saved hostel (or first active hostel)
        $selectedHostelId = (int) $request->query('hostel_id', (int) ($user['hostel_id'] ?? 0));
        if ($selectedHostelId === 0 && !empty($hostels)) {
            $selectedHostelId = (int) $hostels[0]['id'];
        }

        // Build shop pricing catalog payload for all active hostels so switching hostel updates live JS pricer
        $catalog = [
            'platformFeePaise' => max(0, (int) setting('platform_fee_paise', 0)),
            'maxFileBytes'     => (int) config('uploads.max_file_bytes', 20 * 1024 * 1024),
            'maxOrderBytes'    => (int) config('uploads.max_order_bytes', 50 * 1024 * 1024),
            'hostels'          => [],
        ];

        foreach ($hostels as $h) {
            $hid = (int) $h['id'];
            $shops = ShopHostel::shopsForHostel($hid);
            $shopPayloads = [];
            foreach ($shops as $s) {
                $sid = (int) $s['id'];
                $shopPayloads[] = [
                    'id'                        => $sid,
                    'name'                      => (string) $s['name'],
                    'is_online'                 => (int) $s['is_online'],
                    'opens_at'                  => substr((string) $s['opens_at'], 0, 5),
                    'closes_at'                 => substr((string) $s['closes_at'], 0, 5),
                    'min_order_paise'           => (int) $s['min_order_paise'],
                    'express_fee_paise'         => (int) ($s['express_fee_paise'] ?? 0),
                    'slab_basis'                => (string) ($s['slab_basis'] ?? 'page'),
                    'delivery_fee_paise'        => (int) $s['delivery_fee_paise'],
                    'free_delivery_above_paise' => $s['free_delivery_above_paise'] !== null ? (int) $s['free_delivery_above_paise'] : null,
                    'rate_cards'                => RateCard::forShop($sid),
                    'services'                  => Service::forShop($sid, true),
                ];
            }

            $catalog['hostels'][$hid] = [
                'id'             => $hid,
                'name'           => (string) $h['name'],
                'city'           => (string) $h['city_name'],
                'type'           => (string) $h['type'],
                'handover_point' => (string) $h['handover_point'],
                'cutoff_time'    => $h['delivery_cutoff_time'] ? substr((string) $h['delivery_cutoff_time'], 0, 5) : null,
                'is_past_cutoff' => Hostel::isPastCutoff($h),
                'shops'          => $shopPayloads,
            ];
        }

        // Pre-fill support for one-tap reorder (if files were still on disk)
        $reorderDraft = Session::get('reorder_draft');
        Session::remove('reorder_draft');
        if (is_array($reorderDraft) && !empty($reorderDraft['hostel_id'])) {
            $selectedHostelId = (int) $reorderDraft['hostel_id'];
        }

        $this->render('orders/new', [
            'pageTitle'        => 'New Print Order — ' . config('app.name'),
            'user'             => $user,
            'hostels'          => $hostels,
            'selectedHostelId' => $selectedHostelId,
            'catalog'          => $catalog,
            'reorderDraft'     => is_array($reorderDraft) ? $reorderDraft : null,
        ]);
    }

    /**
     * JSON API: upload a single document into private storage/uploads/.
     */
    public function upload(Request $request): void
    {
        $user = Auth::user();
        if ($user === null) {
            $this->json(['ok' => false, 'message' => 'Authentication required.'], 401);
        }

        // Rate limit uploads: max 40 files / 15 min per user
        if (!Security::checkRateLimit('upload:' . $user['id'], 40, 900)) {
            $this->json(['ok' => false, 'message' => 'Upload limit reached. Please wait a few minutes.'], 429);
        }

        if (empty($_FILES['file']) || !is_array($_FILES['file'])) {
            $this->json(['ok' => false, 'message' => 'No file received.'], 422);
        }

        $file = $_FILES['file'];
        $errorCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($errorCode !== UPLOAD_ERR_OK) {
            $msg = match ($errorCode) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'File exceeds the maximum allowed upload size (20 MB).',
                UPLOAD_ERR_PARTIAL => 'Upload was interrupted. Please retry.',
                default => 'Upload failed. Please try again.',
            };
            $this->json(['ok' => false, 'message' => $msg], 422);
        }

        $maxBytes = (int) config('uploads.max_file_bytes', 20 * 1024 * 1024);
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > $maxBytes) {
            $this->json(['ok' => false, 'message' => 'File must be between 1 byte and 20 MB.'], 422);
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if (!is_uploaded_file($tmpPath)) {
            $this->json(['ok' => false, 'message' => 'Invalid upload source.'], 422);
        }

        $originalName = basename((string) ($file['name'] ?? 'document'));
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $allowedExt = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'ppt', 'pptx'];
        if (!in_array($ext, $allowedExt, true)) {
            $this->json(['ok' => false, 'message' => 'Allowed formats: PDF, JPG, PNG, DOC, DOCX, PPT, PPTX.'], 422);
        }

        // Strict server-side MIME inspection via finfo
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmpPath);
        $allowedMimes = [
            'pdf'  => ['application/pdf'],
            'jpg'  => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png'  => ['image/png'],
            'doc'  => ['application/msword', 'application/CDFV2', 'application/octet-stream'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
            'ppt'  => ['application/vnd.ms-powerpoint', 'application/CDFV2', 'application/octet-stream'],
            'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip', 'application/octet-stream'],
        ];

        if (!in_array($mime, $allowedMimes[$ext], true)) {
            $this->json(['ok' => false, 'message' => 'File content does not match its extension (' . $mime . ').'], 422);
        }

        $privateDir = rtrim((string) config('uploads.private_dir'), '/\\');
        if (!is_dir($privateDir)) {
            @mkdir($privateDir, 0700, true);
        }

        $storedName = date('Ymd') . '_' . bin2hex(random_bytes(16)) . '.' . $ext;
        $dest = $privateDir . DIRECTORY_SEPARATOR . $storedName;

        if (!move_uploaded_file($tmpPath, $dest)) {
            $this->json(['ok' => false, 'message' => 'Server could not store file safely.'], 500);
        }

        $temp = TempUpload::create((int) $user['id'], $originalName, $storedName, $mime, $size);

        $this->json([
            'ok'            => true,
            'upload_token'  => $temp['upload_token'],
            'original_name' => $temp['original_name'],
            'mime'          => $mime,
            'ext'           => $ext,
            'size'          => $size,
            'needs_manual'  => in_array($ext, ['doc', 'docx', 'ppt', 'pptx'], true),
        ], 201);
    }

    /**
     * JSON API: delete a staged temp upload belonging to the current user.
     */
    public function removeUpload(Request $request): void
    {
        $user = Auth::user();
        $token = trim((string) $request->input('upload_token', ''));
        if ($token === '') {
            $this->json(['ok' => false, 'message' => 'Missing upload token.'], 422);
        }

        $temp = TempUpload::findByTokenForUser($token, (int) $user['id']);
        if ($temp === null) {
            $this->json(['ok' => false, 'message' => 'Upload not found.'], 404);
        }

        $path = rtrim((string) config('uploads.private_dir'), '/\\') . DIRECTORY_SEPARATOR . $temp['stored_name'];
        if (is_file($path)) {
            @unlink($path);
        }
        TempUpload::deleteById((int) $temp['id']);

        $this->json(['ok' => true]);
    }

    /**
     * JSON API: authoritative server-side price quote.
     */
    public function quote(Request $request): void
    {
        $shopId       = (int) $request->input('shop_id', 0);
        $hostelId     = (int) $request->input('hostel_id', 0);
        $deliverySlot = (string) $request->input('delivery_slot', 'asap');
        $items        = $request->input('items', []);

        $context = $this->resolveShopHostelContext($shopId, $hostelId);
        if (!$context['ok']) {
            $this->json(['ok' => false, 'message' => $context['error']], 422);
        }

        if (!is_array($items)) {
            $this->json(['ok' => false, 'message' => 'Invalid items payload.'], 422);
        }

        $calc = PricingEngine::calculate(
            $context['shop'],
            $context['fee'],
            $context['rates'],
            $context['services'],
            $items,
            $deliverySlot,
            (int) setting('platform_fee_paise', 0)
        );

        if (!$calc['ok']) {
            $this->json(['ok' => false, 'message' => $calc['error']], 422);
        }

        $this->json([
            'ok'      => true,
            'lines'   => $calc['lines'],
            'summary' => $calc['summary'],
        ]);
    }

    /**
     * JSON API: place an order (server recalculates total and enforces all rules).
     */
    public function store(Request $request): void
    {
        $user = Auth::user();
        if (!Security::checkRateLimit('order_create:' . $user['id'], 15, 600)) {
            $this->json(['ok' => false, 'message' => 'Too many order requests. Please wait a few minutes.'], 429);
        }

        $hostelId      = (int) $request->input('hostel_id', 0);
        $shopId        = (int) $request->input('shop_id', 0);
        $roomInfo      = trim((string) $request->input('room_info', ''));
        $deliverySlot  = (string) $request->input('delivery_slot', 'asap');
        $paymentMode   = (string) $request->input('payment_mode', 'upi_on_delivery');
        $notes         = mb_substr(trim((string) $request->input('notes', '')), 0, 500);
        $confidential  = !empty($request->input('confidential')) ? 1 : 0;
        $acceptedTerms = !empty($request->input('accept_terms'));
        $expectedTotal = $request->input('expected_total_paise');
        $items         = $request->input('items', []);

        if (!$acceptedTerms) {
            $this->json(['ok' => false, 'message' => 'Please accept the Terms & Content Policy before placing your order.'], 422);
        }
        if (!in_array($deliverySlot, ['asap', 'today_evening', 'tomorrow_morning'], true)) {
            $this->json(['ok' => false, 'message' => 'Invalid delivery slot selected.'], 422);
        }
        if (!in_array($paymentMode, ['cod', 'upi_on_delivery'], true)) {
            $this->json(['ok' => false, 'message' => 'Invalid payment mode selected.'], 422);
        }
        if ($roomInfo === '' || mb_strlen($roomInfo) > 100) {
            $this->json(['ok' => false, 'message' => 'Please enter your Room / Block details (max 100 chars).'], 422);
        }
        if (!is_array($items) || empty($items)) {
            $this->json(['ok' => false, 'message' => 'Please upload at least one file.'], 422);
        }

        $context = $this->resolveShopHostelContext($shopId, $hostelId);
        if (!$context['ok']) {
            $this->json(['ok' => false, 'message' => $context['error']], 422);
        }

        $hostel = $context['hostel'];
        $shop   = $context['shop'];

        // Girls hostel / hostel cut-off safety rule (blocks same-day slots after cut-off!)
        if (Hostel::isPastCutoff($hostel) && in_array($deliverySlot, ['asap', 'today_evening'], true)) {
            $cutoff = substr((string) $hostel['delivery_cutoff_time'], 0, 5);
            $this->json([
                'ok'      => false,
                'message' => "Same-day deliveries to {$hostel['name']} close at {$cutoff}. Please select 'Tomorrow morning' slot.",
            ], 422);
        }

        // Verify every uploaded file belongs to this user and check 50 MB total order cap
        $maxOrderBytes = (int) config('uploads.max_order_bytes', 50 * 1024 * 1024);
        $totalBytes = 0;
        $verifiedTemps = [];
        $tempIds = [];

        foreach ($items as $idx => $item) {
            $tok = trim((string) ($item['upload_token'] ?? ''));
            if ($tok === '') {
                $this->json(['ok' => false, 'message' => 'File ' . ($idx + 1) . ' is missing its upload reference.'], 422);
            }
            $temp = TempUpload::findByTokenForUser($tok, (int) $user['id']);
            if ($temp === null) {
                $this->json(['ok' => false, 'message' => 'One of your uploaded files is invalid or expired. Please re-upload.'], 422);
            }
            $totalBytes += (int) $temp['size'];
            $verifiedTemps[$idx] = $temp;
            $tempIds[] = (int) $temp['id'];
        }

        if ($totalBytes > $maxOrderBytes) {
            $this->json(['ok' => false, 'message' => 'Total order size exceeds the 50 MB limit.'], 422);
        }

        // Recalculate price on server (SOURCE OF TRUTH)
        $calc = PricingEngine::calculate(
            $shop,
            $context['fee'],
            $context['rates'],
            $context['services'],
            $items,
            $deliverySlot,
            (int) setting('platform_fee_paise', 0)
        );

        if (!$calc['ok']) {
            $this->json(['ok' => false, 'message' => $calc['error']], 422);
        }

        $summary = $calc['summary'];

        // Check minimum order value
        if ((int) $shop['min_order_paise'] > 0 && $summary['subtotal_paise'] < (int) $shop['min_order_paise']) {
            $this->json([
                'ok'      => false,
                'message' => 'Minimum order value for ' . $shop['name'] . ' is ' . money((int) $shop['min_order_paise']) . '.',
            ], 422);
        }

        // Reject client/server price mismatches (tampering or stale rate card)
        if ($expectedTotal !== null && $expectedTotal !== '' && (int) $expectedTotal !== (int) $summary['total_paise']) {
            $this->json([
                'ok'           => false,
                'code'         => 'PRICE_MISMATCH',
                'message'      => 'Rates were updated — please review the refreshed price (' . money((int) $summary['total_paise']) . ') and confirm again.',
                'fresh_total'  => (int) $summary['total_paise'],
                'summary'      => $summary,
            ], 409);
        }

        // Assemble immutable order_files snapshots
        $fileRows = [];
        foreach ($calc['lines'] as $idx => $line) {
            $temp = $verifiedTemps[$idx];
            $fileRows[] = [
                'original_name'          => $temp['original_name'],
                'stored_name'            => $temp['stored_name'],
                'mime'                   => $temp['mime'],
                'size'                   => (int) $temp['size'],
                'page_count'             => $line['page_count'],
                'pages_selected'         => $line['pages_selected'],
                'page_range'             => $line['page_range'],
                'needs_page_confirm'     => $line['needs_page_confirm'],
                'color_mode'             => $line['color_mode'],
                'side'                   => $line['side'],
                'paper_size'             => $line['paper_size'],
                'paper_type'             => $line['paper_type'],
                'copies'                 => $line['copies'],
                'pages_per_sheet'        => $line['pages_per_sheet'],
                'orientation'            => $line['orientation'],
                'binding_service_id'     => $line['binding_service_id'],
                'binding_name'           => $line['binding_name'],
                'binding_price_paise'    => $line['binding_price_paise'],
                'lamination'             => $line['lamination'],
                'lamination_price_paise' => $line['lamination_price_paise'],
                'unit_rate_paise'        => $line['unit_rate_paise'],
                'line_price_paise'       => $line['line_price_paise'],
            ];
        }

        $orderData = [
            'customer_id'        => (int) $user['id'],
            'shop_id'            => (int) $shop['id'],
            'hostel_id'          => (int) $hostel['id'],
            'room_info'          => $roomInfo,
            'status'             => 'placed',
            'payment_mode'       => $paymentMode,
            'payment_status'     => 'unpaid',
            'subtotal_paise'     => $summary['subtotal_paise'],
            'delivery_fee_paise' => $summary['delivery_fee_paise'],
            'express_fee_paise'  => $summary['express_fee_paise'],
            'platform_fee_paise' => $summary['platform_fee_paise'],
            'discount_paise'     => $summary['discount_paise'],
            'total_paise'        => $summary['total_paise'],
            'delivery_slot'      => $deliverySlot,
            'notes'              => $notes !== '' ? $notes : null,
            'confidential'       => $confidential,
            'price_confirmed'    => $summary['price_confirmed'],
        ];

        $created = Order::createWithFiles($orderData, $fileRows, $tempIds, (int) $user['id']);

        // Remember customer's hostel & room on profile for next time
        User::updateProfile((int) $user['id'], [
            'hostel_id' => (int) $hostel['id'],
            'room_info' => $roomInfo,
        ]);

        // Notify shop owner + confirm to customer
        Notification::push(
            (int) $shop['owner_id'],
            'New order: ' . $created['order_no'],
            $hostel['name'] . ' (' . $roomInfo . ') — ' . money((int) $summary['total_paise']),
            '/shop/orders/' . $created['id']
        );
        Notification::push(
            (int) $user['id'],
            'Order placed: ' . $created['order_no'],
            'Sent to ' . $shop['name'] . '. Delivery OTP is ready in your order details.',
            '/orders/' . $created['order_no']
        );

        Security::audit('order_placed', 'order', $created['id'], [
            'order_no'    => $created['order_no'],
            'shop_id'     => $shop['id'],
            'total_paise' => $summary['total_paise'],
            'files'       => count($fileRows),
        ]);

        $this->json([
            'ok'           => true,
            'order_no'     => $created['order_no'],
            'total_paise'  => $summary['total_paise'],
            'redirect'     => url('/orders/' . $created['order_no']),
        ], 201);
    }

    /**
     * GET /orders — Customer order history list.
     */
    public function index(Request $request): void
    {
        $user = Auth::user();
        $orders = Order::listForCustomer((int) $user['id']);

        $this->render('orders/index', [
            'pageTitle' => 'My Orders — ' . config('app.name'),
            'orders'    => $orders,
        ]);
    }

    /**
     * Order detail page with vertical tracking timeline, OTP, QR, cancel & reorder.
     */
    public function show(Request $request): void
    {
        $user = Auth::user();
        $orderNo = trim((string) $request->param('order_no'));
        $order = Order::findByOrderNoForCustomer($orderNo, (int) $user['id']);

        if ($order === null) {
            (new ErrorController())->show($request, 404, 'Order Not Found', 'This order does not exist or does not belong to your account.');
            return;
        }

        $files = Order::filesForOrder((int) $order['id']);
        $history = Order::historyForOrder((int) $order['id']);
        $deliveryOtp = Security::decrypt($order['delivery_otp_enc'] ?? null);

        $hasLiveFiles = false;
        foreach ($files as $f) {
            if (empty($f['file_deleted_at'])) {
                $hasLiveFiles = true;
                break;
            }
        }

        $this->render('orders/show', [
            'pageTitle'    => 'Order ' . $order['order_no'] . ' — ' . config('app.name'),
            'order'        => $order,
            'files'        => $files,
            'history'      => $history,
            'deliveryOtp'  => $deliveryOtp,
            'hasLiveFiles' => $hasLiveFiles,
            'review'       => Review::forOrder((int) $order['id']),
            'complaints'   => Complaint::forOrder((int) $order['id']),
        ]);
    }

    /**
     * GET /api/orders/{id}/status — Lightweight polling endpoint (tenant-isolated).
     */
    public function status(Request $request): void
    {
        $user = Auth::user();
        $orderId = (int) $request->param('id');
        $order = Order::findByIdForCustomer($orderId, (int) $user['id']);

        if ($order === null) {
            $this->json(['ok' => false, 'message' => 'Order not found.'], 404);
        }

        $this->json([
            'ok'              => true,
            'id'              => (int) $order['id'],
            'order_no'        => $order['order_no'],
            'status'          => $order['status'],
            'status_label'    => Order::statusLabel((string) $order['status']),
            'payment_status'  => $order['payment_status'],
            'price_confirmed' => (int) $order['price_confirmed'],
            'total_paise'     => (int) $order['total_paise'],
            'updated_at'      => $order['updated_at'],
        ]);
    }

    /**
     * POST /api/orders/{id}/cancel — Free cancellation before Accepted.
     */
    public function cancel(Request $request): void
    {
        $user = Auth::user();
        $orderId = (int) $request->param('id');
        $reason = trim((string) $request->input('reason', 'Cancelled by customer before acceptance.'));

        $order = Order::findByIdForCustomer($orderId, (int) $user['id']);
        if ($order === null) {
            $this->json(['ok' => false, 'message' => 'Order not found.'], 404);
        }

        if ($order['status'] !== 'placed') {
            $this->json([
                'ok'      => false,
                'message' => 'This order has already been accepted and can no longer be cancelled online. Please contact the shop.',
            ], 409);
        }

        $ok = Order::cancelByCustomer($orderId, (int) $user['id'], $reason);
        if (!$ok) {
            $this->json(['ok' => false, 'message' => 'Could not cancel order right now.'], 409);
        }

        Security::audit('order_cancelled_by_customer', 'order', $orderId, ['order_no' => $order['order_no']]);

        if ($request->wantsJson()) {
            $this->json(['ok' => true, 'message' => 'Order cancelled successfully.']);
        }

        Session::flash('success', 'Order ' . $order['order_no'] . ' has been cancelled.');
        $this->redirect('/orders/' . $order['order_no']);
    }

    /**
     * POST /orders/{order_no}/delete-files — Customer privacy right to delete uploaded files anytime.
     */
    public function deleteFiles(Request $request): void
    {
        $user = Auth::user();
        $orderNo = trim((string) $request->param('order_no'));
        $order = Order::findByOrderNoForCustomer($orderNo, (int) $user['id']);

        if ($order === null) {
            Session::flash('error', 'Order not found.');
            $this->redirect('/orders');
        }

        $terminal = ['delivered', 'cancelled', 'rejected', 'failed_delivery'];
        if (!in_array((string) $order['status'], $terminal, true)) {
            Session::flash('warning', 'Active order files cannot be deleted until delivery or cancellation.');
            $this->redirect('/orders/' . $orderNo);
        }

        $count = Order::deleteFilesForOrder((int) $order['id']);
        Security::audit('customer_deleted_files', 'order', (int) $order['id'], ['files_deleted' => $count]);

        Session::flash('success', $count > 0 ? "Deleted {$count} uploaded file(s) permanently for your privacy." : 'All files were already deleted.');
        $this->redirect('/orders/' . $orderNo);
    }

    /**
     * GET /reorder/{id} — One-tap reorder (clones live files into fresh temp uploads if still on disk).
     */
    public function reorder(Request $request): void
    {
        $user = Auth::user();
        $orderId = (int) $request->param('id');
        $order = Order::findByIdForCustomer($orderId, (int) $user['id']);

        if ($order === null) {
            Session::flash('error', 'Order not found.');
            $this->redirect('/orders');
        }

        $files = Order::filesForOrder($orderId);
        $privateDir = rtrim((string) config('uploads.private_dir'), '/\\');
        $cloned = [];
        $missingCount = 0;

        foreach ($files as $f) {
            $srcPath = $privateDir . DIRECTORY_SEPARATOR . basename((string) $f['stored_name']);
            if (!empty($f['file_deleted_at']) || !is_file($srcPath)) {
                $missingCount++;
                continue;
            }

            $ext = strtolower(pathinfo((string) $f['stored_name'], PATHINFO_EXTENSION)) ?: 'pdf';
            $newStored = date('Ymd') . '_' . bin2hex(random_bytes(16)) . '.' . $ext;
            $dstPath = $privateDir . DIRECTORY_SEPARATOR . $newStored;
            if (!@copy($srcPath, $dstPath)) {
                $missingCount++;
                continue;
            }

            $temp = TempUpload::create(
                (int) $user['id'],
                (string) $f['original_name'],
                $newStored,
                (string) $f['mime'],
                (int) $f['size']
            );

            $cloned[] = [
                'token'            => $temp['upload_token'],
                'name'             => $temp['original_name'],
                'ext'              => $ext,
                'size'             => (int) $f['size'],
                'mime'             => (string) $f['mime'],
                'pageCount'        => (int) $f['page_count'],
                'pageRange'        => (string) ($f['page_range'] ?? ''),
                'needsConfirm'     => !empty($f['needs_page_confirm']),
                'thumbUrl'         => null,
                'colorMode'        => (string) $f['color_mode'],
                'side'             => (string) $f['side'],
                'paperSize'        => (string) $f['paper_size'],
                'paperType'        => (string) $f['paper_type'],
                'copies'           => (int) $f['copies'],
                'pps'              => (int) $f['pages_per_sheet'],
                'orientation'      => (string) $f['orientation'],
                'bindingServiceId' => $f['binding_service_id'] ? (string) $f['binding_service_id'] : '',
                'lamination'       => !empty($f['lamination']),
            ];
        }

        if (empty($cloned)) {
            Session::flash('info', 'Files from ' . $order['order_no'] . ' were auto-deleted for privacy. Please re-upload them to reorder.');
            $this->redirect('/new-order?hostel_id=' . (int) $order['hostel_id']);
        }

        Session::set('reorder_draft', [
            'hostel_id'    => (int) $order['hostel_id'],
            'shop_id'      => (int) $order['shop_id'],
            'room_info'    => (string) ($order['room_info'] ?? ''),
            'payment_mode' => (string) $order['payment_mode'],
            'notes'        => (string) ($order['notes'] ?? ''),
            'files'        => $cloned,
        ]);

        if ($missingCount > 0) {
            Session::flash('warning', "Pre-loaded " . count($cloned) . " file(s) from {$order['order_no']}. {$missingCount} file(s) had already been deleted.");
        } else {
            Session::flash('success', "Pre-loaded your files & print options from {$order['order_no']}. Review price and place order.");
        }

        $this->redirect('/new-order?hostel_id=' . (int) $order['hostel_id']);
    }

    /**
     * Validate shop + hostel + active mapping and return pricing data.
     */
    private function resolveShopHostelContext(int $shopId, int $hostelId): array
    {
        $hostel = Hostel::find($hostelId);
        if ($hostel === null || empty($hostel['is_active'])) {
            return ['ok' => false, 'error' => 'Selected hostel is unavailable.'];
        }

        $serving = ShopHostel::shopsForHostel($hostelId);
        $matchedShop = null;
        foreach ($serving as $s) {
            if ((int) $s['id'] === $shopId) {
                $matchedShop = $s;
                break;
            }
        }

        if ($matchedShop === null) {
            return ['ok' => false, 'error' => 'Selected print shop does not serve this hostel.'];
        }

        return [
            'ok'       => true,
            'hostel'   => $hostel,
            'shop'     => $matchedShop,
            'fee'      => [
                'delivery_fee_paise'        => (int) $matchedShop['delivery_fee_paise'],
                'free_delivery_above_paise' => $matchedShop['free_delivery_above_paise'] !== null ? (int) $matchedShop['free_delivery_above_paise'] : null,
            ],
            'rates'    => RateCard::forShop($shopId),
            'services' => Service::forShop($shopId, true),
        ];
    }
}
