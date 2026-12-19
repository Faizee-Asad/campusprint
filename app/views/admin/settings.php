<?php require __DIR__ . '/_nav.php'; ?>

<section class="page-head">
    <h1>Global Platform Settings</h1>
    <p class="text-muted">Changes take effect immediately across the platform (no config file edits needed).</p>
</section>

<section class="card">
    <form method="post" action="<?= e(url('/admin/settings')) ?>" class="stack-form">
        <?= csrf_field() ?>
        <?php foreach ($settings as $row): ?>
            <div class="field">
                <label for="set-<?= e($row['key']) ?>">
                    <code><?= e($row['key']) ?></code>
                    <span class="text-muted">— <?= e($row['description'] ?? '') ?></span>
                </label>
                <input
                    type="text"
                    id="set-<?= e($row['key']) ?>"
                    name="settings[<?= e($row['key']) ?>]"
                    value="<?= e((string) ($row['value'] ?? '')) ?>"
                >
            </div>
        <?php endforeach; ?>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save Settings</button>
        </div>
    </form>
</section>
