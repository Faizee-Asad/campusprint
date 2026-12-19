<?php
/**
 * Shared Super Admin sub-navigation bar.
 */
$tab = $adminTab ?? 'dashboard';
$items = [
    'dashboard'   => ['label' => 'Overview', 'url' => '/admin'],
    'orders'      => ['label' => 'Orders', 'url' => '/admin/orders'],
    'complaints'  => ['label' => 'Complaints', 'url' => '/admin/complaints'],
    'users'       => ['label' => 'Users', 'url' => '/admin/users'],
    'shops'       => ['label' => 'Shops', 'url' => '/admin/shops'],
    'hostels'     => ['label' => 'Hostels', 'url' => '/admin/hostels'],
    'colleges'    => ['label' => 'Colleges', 'url' => '/admin/colleges'],
    'cities'      => ['label' => 'Cities', 'url' => '/admin/cities'],
    'coupons'     => ['label' => 'Coupons', 'url' => '/admin/coupons'],
    'settlements' => ['label' => 'Settlements', 'url' => '/admin/settlements'],
    'settings'    => ['label' => 'Settings', 'url' => '/admin/settings'],
    'logs'        => ['label' => 'Audit Logs', 'url' => '/admin/logs'],
];
?>
<nav class="subnav" aria-label="Admin sections">
    <?php foreach ($items as $key => $item): ?>
        <a
            href="<?= e(url($item['url'])) ?>"
            class="subnav-link <?= $tab === $key ? 'is-active' : '' ?>"
        >
            <?= e($item['label']) ?>
        </a>
    <?php endforeach; ?>
</nav>
