<?php
/**
 * Application route definitions.
 *
 * Returns a configured Router instance dispatched by /public/index.php.
 */

declare(strict_types=1);

$router = new Router();

// -----------------------------------------------------------------------------
// Milestone 1 — Foundation
// -----------------------------------------------------------------------------
$router->get('/', [HomeController::class, 'index']);
$router->get('/health', [HomeController::class, 'health']);
$router->get('/terms', [HomeController::class, 'terms']);
$router->get('/privacy', [HomeController::class, 'privacy']);
$router->get('/refunds', [HomeController::class, 'refunds']);
$router->post('/api/csrf-check', [HomeController::class, 'csrfCheck'], ['CsrfMiddleware']);

// -----------------------------------------------------------------------------
// Milestone 2 — Authentication & Profile
// -----------------------------------------------------------------------------
$router->get('/login', [AuthController::class, 'showLogin'], ['GuestMiddleware']);
$router->post('/login/staff', [AuthController::class, 'staffLogin'], ['CsrfMiddleware']);
$router->post('/logout', [AuthController::class, 'logout'], ['CsrfMiddleware']);

$router->post('/api/auth/send-otp', [AuthController::class, 'sendOtp'], ['CsrfMiddleware']);
$router->post('/api/auth/verify-otp', [AuthController::class, 'verifyOtp'], ['CsrfMiddleware']);

$router->get('/profile', [ProfileController::class, 'show'], ['AuthMiddleware']);
$router->post('/profile', [ProfileController::class, 'update'], ['AuthMiddleware', 'CsrfMiddleware']);

// -----------------------------------------------------------------------------
// Milestone 4 — Shop Owner Setup (Dashboard, Profile, Rate Card, Services, Hostels)
// -----------------------------------------------------------------------------
$router->group('/shop', ['AuthMiddleware:owner,delivery,super_admin'], static function (Router $r): void {
    $r->get('/', [ShopSetupController::class, 'dashboard']);
    $r->post('/toggle-online', [ShopSetupController::class, 'toggleOnline'], ['CsrfMiddleware']);

    $r->get('/settings', [ShopSetupController::class, 'settings']);
    $r->post('/settings', [ShopSetupController::class, 'saveSettings'], ['CsrfMiddleware']);

    $r->get('/rate-card', [ShopSetupController::class, 'rateCard']);
    $r->post('/rate-card', [ShopSetupController::class, 'storeRate'], ['CsrfMiddleware']);
    $r->post('/rate-card/seed-defaults', [ShopSetupController::class, 'seedDefaultRates'], ['CsrfMiddleware']);
    $r->post('/rate-card/{id}/update', [ShopSetupController::class, 'updateRate'], ['CsrfMiddleware']);
    $r->post('/rate-card/{id}/delete', [ShopSetupController::class, 'deleteRate'], ['CsrfMiddleware']);

    $r->get('/services', [ShopSetupController::class, 'services']);
    $r->post('/services', [ShopSetupController::class, 'storeService'], ['CsrfMiddleware']);
    $r->post('/services/{id}/update', [ShopSetupController::class, 'updateService'], ['CsrfMiddleware']);
    $r->post('/services/{id}/toggle', [ShopSetupController::class, 'toggleService'], ['CsrfMiddleware']);
    $r->post('/services/{id}/delete', [ShopSetupController::class, 'deleteService'], ['CsrfMiddleware']);

    $r->get('/hostels', [ShopSetupController::class, 'hostels']);
    $r->post('/hostels', [ShopSetupController::class, 'saveHostels'], ['CsrfMiddleware']);

    // Milestone 7 — Live Order Queue & Actions
    $r->get('/orders', [ShopOrderController::class, 'queue']);
    $r->get('/orders/{id}', [ShopOrderController::class, 'show']);
    $r->post('/orders/{id}/confirm-price', [ShopOrderController::class, 'confirmPrice'], ['CsrfMiddleware']);
    $r->post('/orders/{id}/delete-files', [ShopOrderController::class, 'deleteFiles'], ['CsrfMiddleware']);
    $r->get('/files/{fileId}/download', [ShopOrderController::class, 'downloadFile']);

    // Milestone 8 — Batch Delivery Runs, Route Sheet & Cash/UPI Ledger
    $r->get('/runs', [DeliveryPaymentController::class, 'runs']);
    $r->post('/runs', [DeliveryPaymentController::class, 'createRun'], ['CsrfMiddleware']);
    $r->post('/runs/{id}/start', [DeliveryPaymentController::class, 'startRun'], ['CsrfMiddleware']);
    $r->post('/runs/{id}/complete', [DeliveryPaymentController::class, 'completeRun'], ['CsrfMiddleware']);
    $r->get('/runs/{id}/sheet', [DeliveryPaymentController::class, 'routeSheet']);
    $r->get('/ledger', [DeliveryPaymentController::class, 'ledger']);

    // Milestone 10 — Owner Reports & CSV Export
    $r->get('/reports', [ShopReportController::class, 'index']);
    $r->get('/reports/export', [ShopReportController::class, 'exportCsv']);
});

// Milestone 7 & 8 — Shop Queue, Delivery OTP & Payment JSON APIs
$router->group('/api/shop/orders', ['AuthMiddleware:owner,delivery,super_admin'], static function (Router $r): void {
    $r->get('/poll', [ShopOrderController::class, 'poll']);
    $r->post('/{id}/accept', [ShopOrderController::class, 'accept'], ['CsrfMiddleware']);
    $r->post('/{id}/reject', [ShopOrderController::class, 'reject'], ['CsrfMiddleware']);
    $r->post('/{id}/request-change', [ShopOrderController::class, 'requestChange'], ['CsrfMiddleware']);
    $r->post('/{id}/status', [ShopOrderController::class, 'updateStatus'], ['CsrfMiddleware']);
    $r->post('/{id}/deliver', [DeliveryPaymentController::class, 'deliver'], ['CsrfMiddleware']);
});

$router->post('/api/payments/mark-paid', [DeliveryPaymentController::class, 'markPaid'], ['AuthMiddleware:owner,delivery,super_admin', 'CsrfMiddleware']);

// -----------------------------------------------------------------------------
// Milestone 3 — Super Admin Masters (Cities, Colleges, Hostels, Shops CRUD)
// -----------------------------------------------------------------------------
$router->group('/admin', ['AuthMiddleware:super_admin'], static function (Router $r): void {
    $r->get('/', [AdminMastersController::class, 'dashboard']);

    $r->get('/cities', [AdminMastersController::class, 'cities']);
    $r->post('/cities', [AdminMastersController::class, 'storeCity'], ['CsrfMiddleware']);
    $r->post('/cities/{id}/update', [AdminMastersController::class, 'updateCity'], ['CsrfMiddleware']);
    $r->post('/cities/{id}/toggle', [AdminMastersController::class, 'toggleCity'], ['CsrfMiddleware']);

    $r->get('/colleges', [AdminMastersController::class, 'colleges']);
    $r->post('/colleges', [AdminMastersController::class, 'storeCollege'], ['CsrfMiddleware']);
    $r->post('/colleges/{id}/update', [AdminMastersController::class, 'updateCollege'], ['CsrfMiddleware']);
    $r->post('/colleges/{id}/delete', [AdminMastersController::class, 'deleteCollege'], ['CsrfMiddleware']);

    $r->get('/hostels', [AdminMastersController::class, 'hostels']);
    $r->post('/hostels', [AdminMastersController::class, 'storeHostel'], ['CsrfMiddleware']);
    $r->post('/hostels/{id}/update', [AdminMastersController::class, 'updateHostel'], ['CsrfMiddleware']);
    $r->post('/hostels/{id}/toggle', [AdminMastersController::class, 'toggleHostel'], ['CsrfMiddleware']);

    $r->get('/shops', [AdminMastersController::class, 'shops']);
    $r->post('/shops', [AdminMastersController::class, 'storeShop'], ['CsrfMiddleware']);
    $r->post('/shops/{id}/update', [AdminMastersController::class, 'updateShop'], ['CsrfMiddleware']);
    $r->post('/shops/{id}/status', [AdminMastersController::class, 'setShopStatus'], ['CsrfMiddleware']);

    // Milestone 11 — Platform Operations, Moderation, Coupons, Settlements & Settings
    $r->get('/orders', [AdminPanelController::class, 'orders']);
    $r->get('/users', [AdminPanelController::class, 'users']);
    $r->post('/users/{id}/status', [AdminPanelController::class, 'setUserStatus'], ['CsrfMiddleware']);
    $r->get('/complaints', [AdminPanelController::class, 'complaints']);
    $r->post('/complaints/{id}/resolve', [AdminPanelController::class, 'resolveComplaint'], ['CsrfMiddleware']);
    $r->get('/coupons', [AdminPanelController::class, 'coupons']);
    $r->post('/coupons', [AdminPanelController::class, 'storeCoupon'], ['CsrfMiddleware']);
    $r->post('/coupons/{id}/toggle', [AdminPanelController::class, 'toggleCoupon'], ['CsrfMiddleware']);
    $r->post('/coupons/{id}/delete', [AdminPanelController::class, 'deleteCoupon'], ['CsrfMiddleware']);
    $r->get('/settlements', [AdminPanelController::class, 'settlements']);
    $r->post('/settlements', [AdminPanelController::class, 'settleShop'], ['CsrfMiddleware']);
    $r->get('/settings', [AdminPanelController::class, 'settings']);
    $r->post('/settings', [AdminPanelController::class, 'saveSettings'], ['CsrfMiddleware']);
    $r->get('/logs', [AdminPanelController::class, 'logs']);
});

// -----------------------------------------------------------------------------
// Milestone 5 & 6 — Order Creation & Customer Order Tracking
// -----------------------------------------------------------------------------
$router->get('/new-order', [OrderController::class, 'create'], ['AuthMiddleware']);
$router->post('/api/upload', [OrderController::class, 'upload'], ['AuthMiddleware', 'CsrfMiddleware']);
$router->post('/api/upload/remove', [OrderController::class, 'removeUpload'], ['AuthMiddleware', 'CsrfMiddleware']);
$router->post('/api/price/quote', [OrderController::class, 'quote'], ['AuthMiddleware', 'CsrfMiddleware']);
$router->post('/api/orders', [OrderController::class, 'store'], ['AuthMiddleware', 'CsrfMiddleware']);

$router->get('/orders', [OrderController::class, 'index'], ['AuthMiddleware']);
$router->get('/orders/{order_no}', [OrderController::class, 'show'], ['AuthMiddleware']);
$router->post('/orders/{order_no}/delete-files', [OrderController::class, 'deleteFiles'], ['AuthMiddleware', 'CsrfMiddleware']);
$router->get('/reorder/{id}', [OrderController::class, 'reorder'], ['AuthMiddleware']);
$router->get('/api/orders/{id}/status', [OrderController::class, 'status'], ['AuthMiddleware']);
$router->post('/api/orders/{id}/cancel', [OrderController::class, 'cancel'], ['AuthMiddleware', 'CsrfMiddleware']);

// -----------------------------------------------------------------------------
// Milestone 10 — Reviews, Complaints, Support & Notifications
// -----------------------------------------------------------------------------
$router->post('/orders/{order_no}/review', [EngagementController::class, 'submitReview'], ['AuthMiddleware', 'CsrfMiddleware']);
$router->post('/orders/{order_no}/complaint', [EngagementController::class, 'submitComplaint'], ['AuthMiddleware', 'CsrfMiddleware']);
$router->get('/support', [EngagementController::class, 'support'], ['AuthMiddleware']);
$router->get('/notifications', [EngagementController::class, 'notifications'], ['AuthMiddleware']);
$router->post('/notifications/read-all', [EngagementController::class, 'markAllRead'], ['AuthMiddleware', 'CsrfMiddleware']);

// -----------------------------------------------------------------------------
// Milestone 9 — Privacy & Signed Expiring File Access
// -----------------------------------------------------------------------------
$router->get('/file/{token}', [FileController::class, 'serve'], ['AuthMiddleware']);

// -----------------------------------------------------------------------------
// Upcoming Milestones (PRD Section 11)
// -----------------------------------------------------------------------------
// Milestone 7–8 (Owner Queue, Delivery & Payment):
//   GET  /shop/orders/{id}, /shop/runs, /shop/ledger
//   GET  /api/shop/orders/poll
//   POST /api/shop/orders/{id}/accept|reject|status|request-change|deliver
//   POST /api/payments/mark-paid
//
// Milestone 9 (Privacy & Signed File Delivery):
//   GET  /file/{token}

return $router;
