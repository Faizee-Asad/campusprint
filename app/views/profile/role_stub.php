<section class="profile-shell">
    <div class="card">
        <div class="card-header">
            <div>
                <span class="chip chip-warm">Access Verified</span>
                <h1 class="mt-2"><?= e($panelTitle) ?></h1>
            </div>
            <span class="chip chip-teal"><?= e(str_replace('_', ' ', ucfirst((string) $user['role']))) ?></span>
        </div>

        <p><?= e($summary) ?></p>
        <p class="text-muted">Signed in as <strong><?= e($user['name'] ?: $user['email'] ?: $user['phone']) ?></strong>. Full features arrive in <strong><?= e($milestone) ?></strong>.</p>

        <div class="form-actions mt-4">
            <a href="<?= e(url('/profile')) ?>" class="btn btn-primary">Open Profile</a>
            <a href="<?= e(url('/')) ?>" class="btn btn-outline">Home</a>
        </div>
    </div>
</section>
