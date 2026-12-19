<section class="profile-shell">
    <div class="card">
        <div class="card-header">
            <div>
                <h1>My Profile</h1>
                <p class="text-muted">Keep your delivery details up to date for faster hostel gate handovers.</p>
            </div>
            <span class="chip chip-teal"><?= e(str_replace('_', ' ', ucfirst((string) $user['role']))) ?></span>
        </div>

        <dl class="meta-grid">
            <div>
                <dt>Mobile</dt>
                <dd><?= $user['phone'] ? '+91 ' . e($user['phone']) : 'Not set' ?></dd>
            </div>
            <div>
                <dt>Email</dt>
                <dd><?= $user['email'] ? e($user['email']) : 'Not set' ?></dd>
            </div>
            <div>
                <dt>Account Status</dt>
                <dd><span class="status-chip status-ok"><?= e(ucfirst((string) $user['status'])) ?></span></dd>
            </div>
            <div>
                <dt>Last Login</dt>
                <dd><?= $user['last_login_at'] ? e($user['last_login_at']) : 'First visit' ?></dd>
            </div>
        </dl>

        <hr class="divider">

        <form method="post" action="<?= e(url('/profile')) ?>" class="stack-form">
            <?= csrf_field() ?>

            <div class="field">
                <label for="profile-name">Full Name</label>
                <input
                    type="text"
                    id="profile-name"
                    name="name"
                    value="<?= e(old('name', (string) ($user['name'] ?? ''))) ?>"
                    placeholder="e.g. Ayesha Siddiqui"
                    required
                >
            </div>

            <div class="field">
                <label for="profile-hostel">Hostel</label>
                <?php $selectedHostelId = (int) old('hostel_id', (int) ($user['hostel_id'] ?? 0)); ?>
                <select id="profile-hostel" name="hostel_id">
                    <option value="">Select your hostel...</option>
                    <?php foreach (($hostels ?? []) as $h): ?>
                        <option value="<?= (int) $h['id'] ?>" <?= $selectedHostelId === (int) $h['id'] ? 'selected' : '' ?>>
                            <?= e($h['name']) ?> — <?= e($h['city_name']) ?> (<?= e(ucfirst((string) $h['type'])) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <small class="field-hint">
                    <?php if (empty($hostels ?? [])): ?>
                        No hostels configured yet — Super Admin can add them under Admin &rarr; Hostels.
                    <?php else: ?>
                        Girls hostels enforce gate/reception handover and cut-off timings for safety.
                    <?php endif; ?>
                </small>
            </div>

            <div class="field-row">
                <div class="field">
                    <label for="profile-room">Room / Block</label>
                    <input
                        type="text"
                        id="profile-room"
                        name="room_info"
                        value="<?= e(old('room_info', (string) ($user['room_info'] ?? ''))) ?>"
                        placeholder="e.g. Block B, Room 204"
                    >
                </div>

                <div class="field">
                    <label for="profile-cid">College ID (last 4 digits, optional)</label>
                    <input
                        type="text"
                        id="profile-cid"
                        name="college_id_last4"
                        inputmode="numeric"
                        maxlength="4"
                        value="<?= e(old('college_id_last4', (string) ($user['college_id_last4'] ?? ''))) ?>"
                        placeholder="e.g. 4821"
                    >
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Save Profile</button>
                <a href="<?= e(url('/')) ?>" class="btn btn-outline">Back to Home</a>
            </div>
        </form>
    </div>
</section>
