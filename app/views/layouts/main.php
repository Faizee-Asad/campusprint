<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#0d6e7a">
    <meta name="description" content="<?= e(config('app.tagline')) ?>">
    <?= Csrf::meta() ?>

    <title><?= e($pageTitle ?? config('app.name')) ?></title>

    <link rel="manifest" href="<?= e(url('manifest.webmanifest')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>?v=<?= e(config('app.version')) ?>">
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <a href="<?= e(url('/')) ?>" class="brand" aria-label="<?= e(config('app.name')) ?> home">
                <span class="brand-mark" aria-hidden="true">CP</span>
                <span class="brand-text">
                    <strong><?= e(config('app.name')) ?></strong>
                    <small>Hostel Print Delivery</small>
                </span>
            </a>

            <nav class="site-nav" aria-label="Primary">
                <?php $currentUser = auth_user(); ?>
                <?php if ($currentUser !== null): ?>
                    <?php $unreadNotifs = Notification::unreadCount((int) $currentUser['id']); ?>
                    <?php if (in_array($currentUser['role'], ['owner', 'delivery'], true)): ?>
                        <a href="<?= e(url('/shop')) ?>" class="nav-link">Shop Panel</a>
                    <?php elseif ($currentUser['role'] === 'super_admin'): ?>
                        <a href="<?= e(url('/admin')) ?>" class="nav-link">Admin</a>
                        <a href="<?= e(url('/shop')) ?>" class="nav-link">Shop View</a>
                    <?php else: ?>
                        <a href="<?= e(url('/orders')) ?>" class="nav-link">My Orders</a>
                        <a href="<?= e(url('/support')) ?>" class="nav-link">Support</a>
                        <a href="<?= e(url('/new-order')) ?>" class="btn btn-sm btn-primary">+ New Order</a>
                    <?php endif; ?>
                    <a href="<?= e(url('/notifications')) ?>" class="nav-link">
                        Alerts<?php if ($unreadNotifs > 0): ?> <span class="notif-badge"><?= $unreadNotifs ?></span><?php endif; ?>
                    </a>
                    <a href="<?= e(url('/profile')) ?>" class="nav-link">Profile</a>
                    <form method="post" action="<?= e(url('/logout')) ?>" class="inline-form">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm btn-outline">Sign Out</button>
                    </form>
                <?php else: ?>
                    <a href="<?= e(url('/')) ?>" class="nav-link">Home</a>
                    <a href="<?= e(url('/login')) ?>" class="btn btn-sm btn-primary">Sign In</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="site-main">
        <div class="container">
            <?php $flashes = Session::pullFlashes(); ?>
            <?php if (!empty($flashes)): ?>
                <div class="flash-stack" role="status" aria-live="polite">
                    <?php foreach ($flashes as $type => $messages): ?>
                        <?php foreach ($messages as $msg): ?>
                            <div class="alert alert-<?= e($type) ?>">
                                <span><?= e($msg) ?></span>
                                <button type="button" class="alert-close" data-dismiss="alert" aria-label="Dismiss">&times;</button>
                            </div>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?= $content ?>
        </div>
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <p class="footer-trust">
                Files auto-deleted after <?= e((string) config('uploads.retention_hours', 48)) ?> hrs &bull;
                OTP-verified hostel gate delivery
            </p>
            <p class="footer-links">
                <a href="<?= e(url('/terms')) ?>">Terms &amp; Content Policy</a> &middot;
                <a href="<?= e(url('/privacy')) ?>">Privacy Policy</a> &middot;
                <a href="<?= e(url('/refunds')) ?>">Refund &amp; Cancellation</a>
            </p>
            <p class="footer-meta">
                &copy; <?= date('Y') ?> <?= e(config('app.name')) ?> &middot; Safe Hostel Print-on-Demand
            </p>
        </div>
    </footer>

    <script src="<?= e(asset('js/app.js')) ?>?v=<?= e(config('app.version')) ?>" defer></script>
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('<?= e(url('sw.js')) ?>').catch(function () {});
            });
        }
    </script>
</body>
</html>
