<?php
/**
 * Super Admin Masters Controller — Milestone 3.
 *
 * Manages Cities, Colleges, Hostels (with girls hostel safety rules),
 * and Partner Print Shops (with inline owner creation option).
 * Every route is gated by AuthMiddleware:super_admin and CsrfMiddleware on POST.
 */

declare(strict_types=1);

class AdminMastersController extends Controller
{
    public function dashboard(Request $request): void
    {
        $orderStats = Database::fetchOne(
            "SELECT
                COUNT(*) AS total_orders,
                SUM(CASE WHEN status = 'delivered' THEN total_paise ELSE 0 END) AS gmv_paise,
                SUM(CASE WHEN status IN ('cancelled','rejected') THEN 1 ELSE 0 END) AS cancelled_orders
             FROM orders"
        );
        $activeShops = Database::fetchOne("SELECT COUNT(*) AS cnt FROM shops WHERE status = 'active'");
        $customers = Database::fetchOne("SELECT COUNT(*) AS cnt FROM users WHERE role = 'customer'");
        $recentOrders = Database::fetchAll(
            'SELECT o.order_no, o.status, o.total_paise, o.created_at, s.name AS shop_name, h.name AS hostel_name
             FROM orders o
             INNER JOIN shops s ON s.id = o.shop_id
             INNER JOIN hostels h ON h.id = o.hostel_id
             ORDER BY o.created_at DESC
             LIMIT 8'
        );

        $this->render('admin/dashboard', [
            'pageTitle' => 'Super Admin — ' . config('app.name'),
            'adminTab'  => 'dashboard',
            'stats'     => [
                'cities'           => City::countAll(),
                'colleges'         => College::countAll(),
                'hostels'          => Hostel::countAll(),
                'shops'            => Shop::countAll(),
                'active_shops'     => (int) ($activeShops['cnt'] ?? 0),
                'users'            => User::countAll(),
                'customers'        => (int) ($customers['cnt'] ?? 0),
                'total_orders'     => (int) ($orderStats['total_orders'] ?? 0),
                'gmv_paise'        => (int) ($orderStats['gmv_paise'] ?? 0),
                'cancelled_orders' => (int) ($orderStats['cancelled_orders'] ?? 0),
                'open_complaints'  => Complaint::countOpen(),
            ],
            'recentOrders' => $recentOrders,
        ]);
    }

    // -------------------------------------------------------------------------
    // Cities CRUD
    // -------------------------------------------------------------------------
    public function cities(Request $request): void
    {
        $editId = (int) $request->query('edit', 0);
        $editing = $editId > 0 ? City::find($editId) : null;

        $this->render('admin/cities', [
            'pageTitle' => 'Cities — Super Admin',
            'adminTab'  => 'cities',
            'cities'    => City::all(),
            'editing'   => $editing,
        ]);
    }

    public function storeCity(Request $request): void
    {
        $v = Validator::make($request->all(), [
            'name'  => 'required|min:2|max:100',
            'state' => 'required|min:2|max:100',
        ]);
        if ($v->fails()) {
            Session::flashOld($request->all());
            Session::flash('error', (string) $v->firstError());
            $this->redirect('/admin/cities');
        }

        try {
            $data = $v->validated();
            $id = City::create((string) $data['name'], (string) $data['state']);
            Security::audit('city_created', 'city', $id, $data);
            Session::flash('success', 'City added.');
        } catch (PDOException) {
            Session::flashOld($request->all());
            Session::flash('error', 'A city with that name and state already exists.');
        }

        $this->redirect('/admin/cities');
    }

    public function updateCity(Request $request): void
    {
        $id = (int) $request->param('id');
        if (City::find($id) === null) {
            Session::flash('error', 'City not found.');
            $this->redirect('/admin/cities');
        }

        $v = Validator::make($request->all(), [
            'name'  => 'required|min:2|max:100',
            'state' => 'required|min:2|max:100',
        ]);
        if ($v->fails()) {
            Session::flash('error', (string) $v->firstError());
            $this->redirect('/admin/cities?edit=' . $id);
        }

        try {
            $data = $v->validated();
            City::update($id, (string) $data['name'], (string) $data['state']);
            Security::audit('city_updated', 'city', $id, $data);
            Session::flash('success', 'City updated.');
        } catch (PDOException) {
            Session::flash('error', 'Could not update city (duplicate name/state).');
        }

        $this->redirect('/admin/cities');
    }

    public function toggleCity(Request $request): void
    {
        $id = (int) $request->param('id');
        if (City::toggleActive($id)) {
            Security::audit('city_toggled', 'city', $id);
            Session::flash('success', 'City status updated.');
        } else {
            Session::flash('error', 'City not found.');
        }
        $this->redirect('/admin/cities');
    }

    // -------------------------------------------------------------------------
    // Colleges CRUD
    // -------------------------------------------------------------------------
    public function colleges(Request $request): void
    {
        $editId = (int) $request->query('edit', 0);
        $editing = $editId > 0 ? College::find($editId) : null;

        $this->render('admin/colleges', [
            'pageTitle' => 'Colleges — Super Admin',
            'adminTab'  => 'colleges',
            'cities'    => City::all(),
            'colleges'  => College::all(),
            'editing'   => $editing,
        ]);
    }

    public function storeCollege(Request $request): void
    {
        $v = Validator::make($request->all(), [
            'city_id' => 'required|int|min_val:1',
            'name'    => 'required|min:2|max:150',
        ], ['city_id' => 'City']);

        if ($v->fails()) {
            Session::flashOld($request->all());
            Session::flash('error', (string) $v->firstError());
            $this->redirect('/admin/colleges');
        }

        $data = $v->validated();
        if (City::find((int) $data['city_id']) === null) {
            Session::flash('error', 'Selected city does not exist.');
            $this->redirect('/admin/colleges');
        }

        $id = College::create((int) $data['city_id'], (string) $data['name']);
        Security::audit('college_created', 'college', $id, $data);
        Session::flash('success', 'College added.');
        $this->redirect('/admin/colleges');
    }

    public function updateCollege(Request $request): void
    {
        $id = (int) $request->param('id');
        if (College::find($id) === null) {
            Session::flash('error', 'College not found.');
            $this->redirect('/admin/colleges');
        }

        $v = Validator::make($request->all(), [
            'city_id' => 'required|int|min_val:1',
            'name'    => 'required|min:2|max:150',
        ], ['city_id' => 'City']);

        if ($v->fails()) {
            Session::flash('error', (string) $v->firstError());
            $this->redirect('/admin/colleges?edit=' . $id);
        }

        $data = $v->validated();
        College::update($id, (int) $data['city_id'], (string) $data['name']);
        Security::audit('college_updated', 'college', $id, $data);
        Session::flash('success', 'College updated.');
        $this->redirect('/admin/colleges');
    }

    public function deleteCollege(Request $request): void
    {
        $id = (int) $request->param('id');
        if (College::find($id) === null) {
            Session::flash('error', 'College not found.');
            $this->redirect('/admin/colleges');
        }

        College::delete($id);
        Security::audit('college_deleted', 'college', $id);
        Session::flash('success', 'College removed (linked hostels kept without college).');
        $this->redirect('/admin/colleges');
    }

    // -------------------------------------------------------------------------
    // Hostels CRUD (with girls hostel safety rules)
    // -------------------------------------------------------------------------
    public function hostels(Request $request): void
    {
        $editId = (int) $request->query('edit', 0);
        $editing = $editId > 0 ? Hostel::find($editId) : null;

        $this->render('admin/hostels', [
            'pageTitle'     => 'Hostels — Super Admin',
            'adminTab'      => 'hostels',
            'cities'        => City::all(),
            'colleges'      => College::all(),
            'hostels'       => Hostel::all(),
            'editing'       => $editing,
            'defaultCutoff' => (string) setting('girls_hostel_cutoff_time', '21:00'),
        ]);
    }

    public function storeHostel(Request $request): void
    {
        $v = Validator::make($request->all(), [
            'city_id'              => 'required|int|min_val:1',
            'college_id'           => 'int',
            'name'                 => 'required|min:2|max:150',
            'type'                 => 'required|in:girls,boys,pg,other',
            'address'              => 'max:255',
            'handover_point'       => 'required|min:2|max:150',
            'delivery_cutoff_time' => 'time',
        ], [
            'city_id'              => 'City',
            'handover_point'       => 'Handover point',
            'delivery_cutoff_time' => 'Delivery cutoff time',
        ]);

        if ($v->fails()) {
            Session::flashOld($request->all());
            Session::flash('error', (string) $v->firstError());
            $this->redirect('/admin/hostels');
        }

        $data = $v->validated();
        $data['allow_entry'] = $request->input('allow_entry') ? 1 : 0;

        if (City::find((int) $data['city_id']) === null) {
            Session::flash('error', 'Selected city does not exist.');
            $this->redirect('/admin/hostels');
        }

        $id = Hostel::create($data);
        Security::audit('hostel_created', 'hostel', $id, ['name' => $data['name'], 'type' => $data['type']]);
        Session::flash('success', 'Hostel added.');
        $this->redirect('/admin/hostels');
    }

    public function updateHostel(Request $request): void
    {
        $id = (int) $request->param('id');
        if (Hostel::find($id) === null) {
            Session::flash('error', 'Hostel not found.');
            $this->redirect('/admin/hostels');
        }

        $v = Validator::make($request->all(), [
            'city_id'              => 'required|int|min_val:1',
            'college_id'           => 'int',
            'name'                 => 'required|min:2|max:150',
            'type'                 => 'required|in:girls,boys,pg,other',
            'address'              => 'max:255',
            'handover_point'       => 'required|min:2|max:150',
            'delivery_cutoff_time' => 'time',
        ]);

        if ($v->fails()) {
            Session::flash('error', (string) $v->firstError());
            $this->redirect('/admin/hostels?edit=' . $id);
        }

        $data = $v->validated();
        $data['allow_entry'] = $request->input('allow_entry') ? 1 : 0;

        Hostel::update($id, $data);
        Security::audit('hostel_updated', 'hostel', $id, ['name' => $data['name'], 'type' => $data['type']]);
        Session::flash('success', 'Hostel updated.');
        $this->redirect('/admin/hostels');
    }

    public function toggleHostel(Request $request): void
    {
        $id = (int) $request->param('id');
        if (Hostel::toggleActive($id)) {
            Security::audit('hostel_toggled', 'hostel', $id);
            Session::flash('success', 'Hostel status updated.');
        } else {
            Session::flash('error', 'Hostel not found.');
        }
        $this->redirect('/admin/hostels');
    }

    // -------------------------------------------------------------------------
    // Shops CRUD (assign existing owner or create new owner inline)
    // -------------------------------------------------------------------------
    public function shops(Request $request): void
    {
        $editId = (int) $request->query('edit', 0);
        $editing = $editId > 0 ? Shop::find($editId) : null;

        $this->render('admin/shops', [
            'pageTitle' => 'Print Shops — Super Admin',
            'adminTab'  => 'shops',
            'shops'     => Shop::all(),
            'owners'    => User::listOwners(),
            'editing'   => $editing,
        ]);
    }

    public function storeShop(Request $request): void
    {
        $ownerMode = $request->input('owner_mode') === 'new' ? 'new' : 'existing';

        $rules = [
            'name'             => 'required|min:2|max:150',
            'phone'            => 'required|phone',
            'address'          => 'max:255',
            'upi_id'           => 'max:100',
            'opens_at'         => 'required|time',
            'closes_at'        => 'required|time',
            'min_order_rupees' => 'numeric|min_val:0',
            'commission_type'  => 'required|in:flat,percent,subscription,hybrid',
            'commission_value' => 'numeric|min_val:0',
        ];

        if ($ownerMode === 'new') {
            $rules['owner_name']     = 'required|min:2|max:100';
            $rules['owner_email']    = 'required|email|max:150';
            $rules['owner_password'] = 'required|min:8|max:100';
        } else {
            $rules['owner_id'] = 'required|int|min_val:1';
        }

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            Session::flashOld($request->all());
            Session::flash('error', (string) $v->firstError());
            $this->redirect('/admin/shops');
        }

        $data = $v->validated();
        $phone = Security::normalizePhone((string) $data['phone']);
        if ($phone === null) {
            Session::flashOld($request->all());
            Session::flash('error', 'Enter a valid 10-digit Indian phone number.');
            $this->redirect('/admin/shops');
        }

        $commissionValue = $this->parseCommissionValue((string) $data['commission_type'], (float) ($data['commission_value'] ?? 0));
        $minOrderPaise = (int) round(((float) ($data['min_order_rupees'] ?? 0)) * 100);

        try {
            $shopId = Database::transaction(static function () use ($ownerMode, $data, $phone, $commissionValue, $minOrderPaise): int {
                if ($ownerMode === 'new') {
                    if (User::findByEmail((string) $data['owner_email']) !== null) {
                        throw new RuntimeException('An account with that owner email already exists.');
                    }
                    if (User::findByPhone($phone) !== null) {
                        throw new RuntimeException('An account with that mobile number already exists.');
                    }
                    $ownerId = User::createOwner(
                        (string) $data['owner_name'],
                        (string) $data['owner_email'],
                        $phone,
                        (string) $data['owner_password']
                    );
                } else {
                    $ownerId = (int) $data['owner_id'];
                    $owner = User::findById($ownerId);
                    if ($owner === null || $owner['role'] !== 'owner') {
                        throw new RuntimeException('Selected owner account is invalid.');
                    }
                }

                return Shop::create([
                    'owner_id'         => $ownerId,
                    'name'             => $data['name'],
                    'phone'            => $phone,
                    'address'          => $data['address'] ?? '',
                    'upi_id'           => $data['upi_id'] ?? '',
                    'opens_at'         => $data['opens_at'],
                    'closes_at'        => $data['closes_at'],
                    'min_order_paise'  => $minOrderPaise,
                    'commission_type'  => $data['commission_type'],
                    'commission_value' => $commissionValue,
                ]);
            });

            Security::audit('shop_created', 'shop', $shopId, ['name' => $data['name']]);
            Session::flash('success', 'Print shop created.');
        } catch (RuntimeException $e) {
            Session::flashOld($request->all());
            Session::flash('error', $e->getMessage());
        }

        $this->redirect('/admin/shops');
    }

    public function updateShop(Request $request): void
    {
        $id = (int) $request->param('id');
        if (Shop::find($id) === null) {
            Session::flash('error', 'Shop not found.');
            $this->redirect('/admin/shops');
        }

        $v = Validator::make($request->all(), [
            'name'             => 'required|min:2|max:150',
            'phone'            => 'required|phone',
            'address'          => 'max:255',
            'upi_id'           => 'max:100',
            'opens_at'         => 'required|time',
            'closes_at'        => 'required|time',
            'min_order_rupees' => 'numeric|min_val:0',
            'commission_type'  => 'required|in:flat,percent,subscription,hybrid',
            'commission_value' => 'numeric|min_val:0',
        ]);

        if ($v->fails()) {
            Session::flash('error', (string) $v->firstError());
            $this->redirect('/admin/shops?edit=' . $id);
        }

        $data = $v->validated();
        $phone = Security::normalizePhone((string) $data['phone']);
        if ($phone === null) {
            Session::flash('error', 'Enter a valid 10-digit Indian phone number.');
            $this->redirect('/admin/shops?edit=' . $id);
        }

        Shop::update($id, [
            'name'             => $data['name'],
            'phone'            => $phone,
            'address'          => $data['address'] ?? '',
            'upi_id'           => $data['upi_id'] ?? '',
            'opens_at'         => $data['opens_at'],
            'closes_at'        => $data['closes_at'],
            'min_order_paise'  => (int) round(((float) ($data['min_order_rupees'] ?? 0)) * 100),
            'commission_type'  => $data['commission_type'],
            'commission_value' => $this->parseCommissionValue((string) $data['commission_type'], (float) ($data['commission_value'] ?? 0)),
        ]);

        Security::audit('shop_updated', 'shop', $id, ['name' => $data['name']]);
        Session::flash('success', 'Shop updated.');
        $this->redirect('/admin/shops');
    }

    public function setShopStatus(Request $request): void
    {
        $id = (int) $request->param('id');
        $status = (string) $request->input('status', '');

        if (!in_array($status, ['active', 'inactive', 'suspended'], true) || Shop::find($id) === null) {
            Session::flash('error', 'Invalid shop or status.');
            $this->redirect('/admin/shops');
        }

        Shop::setStatus($id, $status);
        Security::audit('shop_status_changed', 'shop', $id, ['status' => $status]);
        Session::flash('success', 'Shop status set to ' . ucfirst($status) . '.');
        $this->redirect('/admin/shops');
    }

    /**
     * Store flat/subscription/hybrid values in paise; percent in basis points (e.g. 7.5% -> 750).
     */
    private function parseCommissionValue(string $type, float $raw): int
    {
        return (int) round(max(0, $raw) * 100);
    }
}
