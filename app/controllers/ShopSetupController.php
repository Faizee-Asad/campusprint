<?php
/**
 * Shop Owner Setup Controller — Milestone 4.
 *
 * Strictly tenant-isolated: owners can only view/modify their own shop.
 * Super Admin can pass ?shop_id= or manage the first active shop.
 */

declare(strict_types=1);

class ShopSetupController extends Controller
{
    /**
     * Dashboard with online/offline toggle and setup readiness checklist.
     */
    public function dashboard(Request $request): void
    {
        $shop = $this->requireShop($request);
        if ($shop === null) {
            return;
        }

        $shopId = (int) $shop['id'];
        $rateCount    = RateCard::countForShop($shopId);
        $serviceCount = Service::countForShop($shopId);
        $hostelCount  = ShopHostel::countServedByShop($shopId);
        $todayStats   = Order::todayStatsForShop($shopId);

        $this->render('shop/dashboard', [
            'pageTitle'    => $shop['name'] . ' — Shop Panel',
            'shopTab'      => 'dashboard',
            'shop'         => $shop,
            'rateCount'    => $rateCount,
            'serviceCount' => $serviceCount,
            'hostelCount'  => $hostelCount,
            'todayStats'   => $todayStats,
        ]);
    }

    public function toggleOnline(Request $request): void
    {
        $shop = $this->requireShop($request);
        if ($shop === null) {
            return;
        }

        $isNowOnline = Shop::toggleOnline((int) $shop['id']);
        Security::audit('shop_online_toggled', 'shop', (int) $shop['id'], ['is_online' => $isNowOnline]);
        Session::flash('success', $isNowOnline ? 'Shop is now ONLINE and accepting orders.' : 'Shop is now OFFLINE.');
        $this->redirect('/shop');
    }

    // -------------------------------------------------------------------------
    // Shop Profile, Timings, Slab Basis, Express Fee & UPI QR Upload
    // -------------------------------------------------------------------------
    public function settings(Request $request): void
    {
        $shop = $this->requireShop($request);
        if ($shop === null) {
            return;
        }

        $this->render('shop/settings', [
            'pageTitle' => 'Shop Settings — ' . $shop['name'],
            'shopTab'   => 'settings',
            'shop'      => $shop,
        ]);
    }

    public function saveSettings(Request $request): void
    {
        $shop = $this->requireShop($request);
        if ($shop === null) {
            return;
        }

        $v = Validator::make($request->all(), [
            'name'               => 'required|min:2|max:150',
            'phone'              => 'required|phone',
            'address'            => 'max:255',
            'upi_id'             => 'max:100',
            'opens_at'           => 'required|time',
            'closes_at'          => 'required|time',
            'min_order_rupees'   => 'numeric|min_val:0',
            'express_fee_rupees' => 'numeric|min_val:0',
            'slab_basis'         => 'required|in:page,sheet',
        ]);

        if ($v->fails()) {
            Session::flashOld($request->all());
            Session::flash('error', (string) $v->firstError());
            $this->redirect('/shop/settings');
        }

        $data = $v->validated();
        $phone = Security::normalizePhone((string) $data['phone']);
        if ($phone === null) {
            Session::flash('error', 'Enter a valid 10-digit Indian phone number.');
            $this->redirect('/shop/settings');
        }

        Shop::updateOwnerSettings((int) $shop['id'], [
            'name'              => $data['name'],
            'phone'             => $phone,
            'address'           => $data['address'] ?? '',
            'upi_id'            => $data['upi_id'] ?? '',
            'opens_at'          => $data['opens_at'],
            'closes_at'         => $data['closes_at'],
            'min_order_paise'   => (int) round(((float) ($data['min_order_rupees'] ?? 0)) * 100),
            'express_fee_paise' => (int) round(((float) ($data['express_fee_rupees'] ?? 0)) * 100),
            'slab_basis'        => $data['slab_basis'],
        ]);

        // Optional UPI QR image upload (safe MIME + extension check, random filename)
        if (!empty($_FILES['upi_qr']) && (int) ($_FILES['upi_qr']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $uploadResult = $this->handleQrUpload($_FILES['upi_qr'], (string) ($shop['upi_qr_image'] ?? ''));
            if (!$uploadResult['ok']) {
                Session::flash('warning', 'Settings saved, but QR upload failed: ' . $uploadResult['error']);
                $this->redirect('/shop/settings');
            }
            Shop::updateQrImage((int) $shop['id'], $uploadResult['path']);
        }

        Security::audit('shop_settings_updated', 'shop', (int) $shop['id']);
        Session::flash('success', 'Shop settings saved.');
        $this->redirect('/shop/settings');
    }

    // -------------------------------------------------------------------------
    // Rate Card (Per-page pricing slabs)
    // -------------------------------------------------------------------------
    public function rateCard(Request $request): void
    {
        $shop = $this->requireShop($request);
        if ($shop === null) {
            return;
        }

        $editId = (int) $request->query('edit', 0);
        $editing = $editId > 0 ? RateCard::findForShop($editId, (int) $shop['id']) : null;

        $this->render('shop/rate_card', [
            'pageTitle' => 'Rate Card — ' . $shop['name'],
            'shopTab'   => 'rate_card',
            'shop'      => $shop,
            'rates'     => RateCard::forShop((int) $shop['id']),
            'editing'   => $editing,
        ]);
    }

    public function storeRate(Request $request): void
    {
        $shop = $this->requireShop($request);
        if ($shop === null) {
            return;
        }

        $data = $this->validateRate($request);
        if ($data === null) {
            $this->redirect('/shop/rate-card');
        }

        $id = RateCard::create((int) $shop['id'], $data);
        Security::audit('rate_card_created', 'rate_card', $id, ['shop_id' => $shop['id']]);
        Session::flash('success', 'Rate slab added.');
        $this->redirect('/shop/rate-card');
    }

    public function updateRate(Request $request): void
    {
        $shop = $this->requireShop($request);
        if ($shop === null) {
            return;
        }

        $id = (int) $request->param('id');
        $data = $this->validateRate($request);
        if ($data === null) {
            $this->redirect('/shop/rate-card?edit=' . $id);
        }

        if (!RateCard::updateForShop($id, (int) $shop['id'], $data)) {
            Session::flash('error', 'Rate slab not found.');
        } else {
            Security::audit('rate_card_updated', 'rate_card', $id, ['shop_id' => $shop['id']]);
            Session::flash('success', 'Rate slab updated.');
        }
        $this->redirect('/shop/rate-card');
    }

    public function deleteRate(Request $request): void
    {
        $shop = $this->requireShop($request);
        if ($shop === null) {
            return;
        }

        $id = (int) $request->param('id');
        RateCard::deleteForShop($id, (int) $shop['id']);
        Security::audit('rate_card_deleted', 'rate_card', $id, ['shop_id' => $shop['id']]);
        Session::flash('success', 'Rate slab removed.');
        $this->redirect('/shop/rate-card');
    }

    public function seedDefaultRates(Request $request): void
    {
        $shop = $this->requireShop($request);
        if ($shop === null) {
            return;
        }

        if (RateCard::countForShop((int) $shop['id']) > 0) {
            Session::flash('warning', 'Your rate card already has slabs. Remove them first if you want to load the starter preset.');
            $this->redirect('/shop/rate-card');
        }

        $count = RateCard::seedDefaults((int) $shop['id']);
        Security::audit('rate_card_seeded', 'shop', (int) $shop['id'], ['rows' => $count]);
        Session::flash('success', "Loaded {$count} starter pricing slabs. Adjust them to match your shop rates.");
        $this->redirect('/shop/rate-card');
    }

    // -------------------------------------------------------------------------
    // Add-on Services (binding, lamination, photos, scanning)
    // -------------------------------------------------------------------------
    public function services(Request $request): void
    {
        $shop = $this->requireShop($request);
        if ($shop === null) {
            return;
        }

        $editId = (int) $request->query('edit', 0);
        $editing = $editId > 0 ? Service::findForShop($editId, (int) $shop['id']) : null;

        $this->render('shop/services', [
            'pageTitle' => 'Services — ' . $shop['name'],
            'shopTab'   => 'services',
            'shop'      => $shop,
            'services'  => Service::forShop((int) $shop['id']),
            'editing'   => $editing,
        ]);
    }

    public function storeService(Request $request): void
    {
        $shop = $this->requireShop($request);
        if ($shop === null) {
            return;
        }

        $data = $this->validateService($request);
        if ($data === null) {
            $this->redirect('/shop/services');
        }

        $id = Service::create((int) $shop['id'], $data);
        Security::audit('service_created', 'service', $id, ['shop_id' => $shop['id']]);
        Session::flash('success', 'Service added.');
        $this->redirect('/shop/services');
    }

    public function updateService(Request $request): void
    {
        $shop = $this->requireShop($request);
        if ($shop === null) {
            return;
        }

        $id = (int) $request->param('id');
        $data = $this->validateService($request);
        if ($data === null) {
            $this->redirect('/shop/services?edit=' . $id);
        }

        if (!Service::updateForShop($id, (int) $shop['id'], $data)) {
            Session::flash('error', 'Service not found.');
        } else {
            Security::audit('service_updated', 'service', $id, ['shop_id' => $shop['id']]);
            Session::flash('success', 'Service updated.');
        }
        $this->redirect('/shop/services');
    }

    public function toggleService(Request $request): void
    {
        $shop = $this->requireShop($request);
        if ($shop === null) {
            return;
        }

        $id = (int) $request->param('id');
        if (Service::toggleForShop($id, (int) $shop['id'])) {
            Session::flash('success', 'Service status updated.');
        }
        $this->redirect('/shop/services');
    }

    public function deleteService(Request $request): void
    {
        $shop = $this->requireShop($request);
        if ($shop === null) {
            return;
        }

        $id = (int) $request->param('id');
        Service::deleteForShop($id, (int) $shop['id']);
        Security::audit('service_deleted', 'service', $id, ['shop_id' => $shop['id']]);
        Session::flash('success', 'Service removed.');
        $this->redirect('/shop/services');
    }

    // -------------------------------------------------------------------------
    // Hostels Served & Delivery Fees
    // -------------------------------------------------------------------------
    public function hostels(Request $request): void
    {
        $shop = $this->requireShop($request);
        if ($shop === null) {
            return;
        }

        $this->render('shop/hostels', [
            'pageTitle' => 'Hostels & Delivery Fees — ' . $shop['name'],
            'shopTab'   => 'hostels',
            'shop'      => $shop,
            'matrix'    => ShopHostel::matrixForShop((int) $shop['id']),
        ]);
    }

    public function saveHostels(Request $request): void
    {
        $shop = $this->requireShop($request);
        if ($shop === null) {
            return;
        }

        $rows = $request->input('hostels', []);
        if (!is_array($rows)) {
            Session::flash('error', 'Invalid submission.');
            $this->redirect('/shop/hostels');
        }

        $shopId = (int) $shop['id'];
        foreach ($rows as $hostelIdStr => $cfg) {
            $hostelId = (int) $hostelIdStr;
            if ($hostelId <= 0 || !is_array($cfg)) {
                continue;
            }
            if (Hostel::find($hostelId) === null) {
                continue;
            }

            $isActive = !empty($cfg['is_served']);
            $feePaise = (int) round(max(0, (float) ($cfg['delivery_fee'] ?? 0)) * 100);
            $freeRaw = trim((string) ($cfg['free_above'] ?? ''));
            $freePaise = $freeRaw === '' ? null : (int) round(max(0, (float) $freeRaw) * 100);

            ShopHostel::upsert($shopId, $hostelId, $feePaise, $freePaise, $isActive);
        }

        Security::audit('shop_hostels_updated', 'shop', $shopId);
        Session::flash('success', 'Hostel service area and delivery fees saved.');
        $this->redirect('/shop/hostels');
    }

    // -------------------------------------------------------------------------
    // Helpers (strict tenant isolation + safe QR upload)
    // -------------------------------------------------------------------------
    private function requireShop(Request $request): ?array
    {
        $user = Auth::user();
        if ($user === null) {
            $this->redirect('/login');
        }

        $shop = null;
        if ($user['role'] === 'super_admin') {
            $requestedId = (int) $request->query('shop_id', Session::get('admin_active_shop_id', 0));
            if ($requestedId > 0) {
                $shop = Shop::find($requestedId);
            }
            if ($shop === null) {
                $all = Shop::all();
                $shop = $all[0] ?? null;
            }
            if ($shop !== null) {
                Session::set('admin_active_shop_id', (int) $shop['id']);
            }
        } else {
            // Owners (strictly isolated to their own shop)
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

    private function validateRate(Request $request): ?array
    {
        $v = Validator::make($request->all(), [
            'color_mode'   => 'required|in:bw,color,color_photo',
            'side'         => 'required|in:single,double',
            'paper_size'   => 'required|in:A4,A3,Legal',
            'min_pages'    => 'required|int|min_val:1',
            'max_pages'    => 'int|min_val:1',
            'price_rupees' => 'required|numeric|min_val:0',
        ]);

        if ($v->fails()) {
            Session::flashOld($request->all());
            Session::flash('error', (string) $v->firstError());
            return null;
        }

        $d = $v->validated();
        $min = (int) $d['min_pages'];
        $max = ($d['max_pages'] ?? '') !== '' ? (int) $d['max_pages'] : null;

        if ($max !== null && $max < $min) {
            Session::flashOld($request->all());
            Session::flash('error', 'Max pages must be greater than or equal to min pages.');
            return null;
        }

        return [
            'color_mode'  => $d['color_mode'],
            'side'        => $d['side'],
            'paper_size'  => $d['paper_size'],
            'min_pages'   => $min,
            'max_pages'   => $max,
            'price_paise' => (int) round(((float) $d['price_rupees']) * 100),
        ];
    }

    private function validateService(Request $request): ?array
    {
        $v = Validator::make($request->all(), [
            'name'         => 'required|min:2|max:120',
            'category'     => 'required|in:binding,lamination,addon',
            'price_rupees' => 'required|numeric|min_val:0',
            'unit'         => 'required|min:1|max:40',
        ]);

        if ($v->fails()) {
            Session::flashOld($request->all());
            Session::flash('error', (string) $v->firstError());
            return null;
        }

        $d = $v->validated();
        return [
            'name'        => $d['name'],
            'category'    => $d['category'],
            'price_paise' => (int) round(((float) $d['price_rupees']) * 100),
            'unit'        => $d['unit'],
        ];
    }

    /**
     * Validate and store shop UPI QR image safely under public/uploads/qr/.
     *
     * @return array{ok:bool, path?:string, error?:string}
     */
    private function handleQrUpload(array $file, string $previousPath): array
    {
        if ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Upload failed. Please try again.'];
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > 2 * 1024 * 1024) {
            return ['ok' => false, 'error' => 'QR image must be under 2 MB.'];
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if (!is_uploaded_file($tmpPath)) {
            return ['ok' => false, 'error' => 'Invalid upload source.'];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmpPath);
        $mimeMap = [
            'image/png'  => 'png',
            'image/jpeg' => 'jpg',
            'image/webp' => 'webp',
        ];

        if (!isset($mimeMap[$mime])) {
            return ['ok' => false, 'error' => 'Only PNG, JPG, or WEBP QR images are allowed.'];
        }

        $qrDir = rtrim((string) config('uploads.public_dir'), '/\\') . '/qr';
        if (!is_dir($qrDir)) {
            @mkdir($qrDir, 0755, true);
        }

        $filename = 'qr_' . bin2hex(random_bytes(12)) . '.' . $mimeMap[$mime];
        $dest = $qrDir . '/' . $filename;

        if (!move_uploaded_file($tmpPath, $dest)) {
            return ['ok' => false, 'error' => 'Could not save QR image on server.'];
        }

        // Remove old QR file if replaced
        if ($previousPath !== '' && str_starts_with($previousPath, 'uploads/qr/')) {
            $oldFull = rtrim((string) config('paths.public'), '/\\') . '/' . $previousPath;
            if (is_file($oldFull)) {
                @unlink($oldFull);
            }
        }

        return ['ok' => true, 'path' => 'uploads/qr/' . $filename];
    }
}
