<?php
/**
 * Shared Shop Owner sub-navigation bar.
 * Expects $shopTab ('dashboard' | 'settings' | 'rate_card' | 'services' | 'hostels').
 */
$tab = $shopTab ?? 'dashboard';
$items = [
    'dashboard' => ['label' => 'Overview', 'url' => '/shop'],
    'orders'    => ['label' => 'Live Queue', 'url' => '/shop/orders'],
    'runs'      => ['label' => 'Delivery Runs', 'url' => '/shop/runs'],
    'ledger'    => ['label' => 'Cash Ledger', 'url' => '/shop/ledger'],
    'reports'   => ['label' => 'Reports', 'url' => '/shop/reports'],
    'rate_card' => ['label' => 'Rate Card', 'url' => '/shop/rate-card'],
    'services'  => ['label' => 'Services', 'url' => '/shop/services'],
    'hostels'   => ['label' => 'Hostels & Fees', 'url' => '/shop/hostels'],
    'settings'  => ['label' => 'Settings & QR', 'url' => '/shop/settings'],
];
?>
<nav class="subnav" aria-label="Shop panel sections">
    <?php foreach ($items as $key => $item): ?>
        <a
            href="<?= e(url($item['url'])) ?>"
            class="subnav-link <?= $tab === $key ? 'is-active' : '' ?>"
        >
            <?= e($item['label']) ?>
        </a>
    <?php endforeach; ?>
</nav>
