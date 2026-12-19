<section class="card error-card">
    <div class="error-code"><?= e((string) ($status ?? 404)) ?></div>
    <h1><?= e($title ?? 'Something went wrong') ?></h1>
    <p class="text-muted"><?= e($message ?? 'Please return to the home page and try again.') ?></p>
    <div class="error-actions">
        <a href="<?= e(url('/')) ?>" class="btn btn-primary">Back to Home</a>
    </div>
</section>
