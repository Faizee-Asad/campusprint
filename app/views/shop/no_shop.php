<section class="profile-shell">
    <div class="card">
        <h1>No Print Shop Assigned Yet</h1>
        <p class="text-muted">
            Your account (<strong><?= e($user['email'] ?: $user['phone']) ?></strong>) does not have a shop linked to it yet.
            Ask the Super Admin to create or assign a shop under <strong>Admin &rarr; Shops</strong>.
        </p>
        <div class="form-actions mt-4">
            <a href="<?= e(url('/profile')) ?>" class="btn btn-primary">My Profile</a>
            <a href="<?= e(url('/')) ?>" class="btn btn-outline">Home</a>
        </div>
    </div>
</section>
