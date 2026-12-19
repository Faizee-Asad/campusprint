<section class="profile-shell">
    <div class="card">
        <div class="card-header">
            <h1><?= e($heading) ?></h1>
            <small class="text-muted">Updated <?= e($updated) ?></small>
        </div>

        <div class="legal-body">
            <?php foreach ($sections as $sec): ?>
                <section class="legal-section">
                    <h2><?= e($sec['title']) ?></h2>
                    <p><?= e($sec['body']) ?></p>
                </section>
            <?php endforeach; ?>
        </div>

        <div class="form-actions mt-4">
            <a href="<?= e(url('/')) ?>" class="btn btn-outline">&larr; Back to Home</a>
        </div>
    </div>
</section>
