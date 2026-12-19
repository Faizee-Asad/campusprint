<?php require __DIR__ . '/_nav.php'; ?>

<section class="page-head queue-head">
    <div>
        <h1>Shop Reports (Last <?= (int) $days ?> Days)</h1>
        <p class="text-muted">Orders, revenue, B/W vs color volume, top hostels, and CSV export.</p>
    </div>
    <div class="actions-cell">
        <a href="<?= e(url('/shop/reports?range=7d')) ?>" class="filter-chip <?= $range === '7d' ? 'is-active' : '' ?>">7D</a>
        <a href="<?= e(url('/shop/reports?range=14d')) ?>" class="filter-chip <?= $range === '14d' ? 'is-active' : '' ?>">14D</a>
        <a href="<?= e(url('/shop/reports?range=30d')) ?>" class="filter-chip <?= $range === '30d' ? 'is-active' : '' ?>">30D</a>
        <a href="<?= e(url('/shop/reports/export?range=' . $range)) ?>" class="btn btn-sm btn-primary">Export CSV</a>
    </div>
</section>

<section class="stats-grid">
    <div class="card stat-card">
        <span class="stat-label">Orders</span>
        <strong class="stat-value"><?= (int) $kpis['total_orders'] ?></strong>
    </div>
    <div class="card stat-card">
        <span class="stat-label">Revenue (Delivered)</span>
        <strong class="stat-value"><?= money((int) $kpis['revenue_paise']) ?></strong>
    </div>
    <div class="card stat-card">
        <span class="stat-label">B/W Pages</span>
        <strong class="stat-value"><?= (int) $kpis['bw_pages'] ?></strong>
    </div>
    <div class="card stat-card">
        <span class="stat-label">Color Pages</span>
        <strong class="stat-value"><?= (int) $kpis['color_pages'] ?></strong>
    </div>
    <div class="card stat-card">
        <span class="stat-label">Pending Cash</span>
        <strong class="stat-value" style="color: var(--color-accent);"><?= money((int) $kpis['pending_cash_paise']) ?></strong>
    </div>
    <div class="card stat-card">
        <span class="stat-label">Avg Rating</span>
        <strong class="stat-value"><?= $ratingStats['count'] > 0 ? e((string) $ratingStats['avg_rating']) . '★' : '—' ?></strong>
    </div>
</section>

<section class="charts-grid section-gap">
    <div class="card">
        <div class="card-header">
            <h2>Daily Orders &amp; Revenue (₹)</h2>
        </div>
        <div class="chart-box">
            <canvas id="chart-daily"></canvas>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>Pages Printed (B/W vs Color)</h2>
        </div>
        <div class="chart-box">
            <canvas id="chart-pages"></canvas>
        </div>
    </div>
</section>

<section class="card section-gap">
    <div class="card-header">
        <h2>Top Hostels</h2>
    </div>

    <?php if (empty($topHostels)): ?>
        <p class="text-muted">No orders recorded in this window yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Hostel</th>
                        <th>Type</th>
                        <th>Orders</th>
                        <th class="text-right">Revenue</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($topHostels as $h): ?>
                        <tr>
                            <td><strong><?= e($h['hostel_name']) ?></strong></td>
                            <td><span class="chip <?= $h['hostel_type'] === 'girls' ? 'chip-warm' : 'chip-teal' ?>"><?= e(ucfirst((string) $h['hostel_type'])) ?></span></td>
                            <td><?= (int) $h['orders_cnt'] ?></td>
                            <td class="text-right"><strong><?= money((int) $h['rev_paise']) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js" crossorigin="anonymous"></script>
<script>
(function () {
    if (!window.Chart) return;
    var d = <?= json_encode($chartData, JSON_UNESCAPED_UNICODE) ?>;

    new Chart(document.getElementById('chart-daily'), {
        type: 'bar',
        data: {
            labels: d.labels,
            datasets: [
                { label: 'Orders', data: d.orders, backgroundColor: '#0d6e7a', borderRadius: 6, yAxisID: 'y' },
                { label: 'Revenue (₹)', data: d.revenue, type: 'line', borderColor: '#e07a3d', backgroundColor: '#e07a3d', tension: 0.3, yAxisID: 'y1' }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0 }, position: 'left' },
                y1: { beginAtZero: true, grid: { drawOnChartArea: false }, position: 'right' }
            }
        }
    });

    new Chart(document.getElementById('chart-pages'), {
        type: 'doughnut',
        data: {
            labels: ['B/W Pages', 'Color Pages'],
            datasets: [{
                data: [Math.max(0, d.bw), Math.max(0, d.color)],
                backgroundColor: ['#0d6e7a', '#e07a3d']
            }]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });
})();
</script>
