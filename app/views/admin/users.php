<?php require __DIR__ . '/_nav.php'; ?>

<section class="page-head">
    <h1>Users &amp; Moderation</h1>
    <p class="text-muted">Review registered students, owners, and staff. Banning immediately revokes active sessions.</p>
</section>

<nav class="filter-chips">
    <?php foreach (['all' => 'All', 'customer' => 'Students', 'owner' => 'Owners', 'delivery' => 'Delivery', 'super_admin' => 'Admins'] as $k => $lbl): ?>
        <a href="<?= e(url('/admin/users?role=' . $k)) ?>" class="filter-chip <?= $roleFilter === $k ? 'is-active' : '' ?>"><?= e($lbl) ?></a>
    <?php endforeach; ?>
</nav>

<section class="card section-gap">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Contact</th>
                    <th>Role</th>
                    <th>Hostel</th>
                    <th>Status</th>
                    <th class="text-right">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td><strong><?= e($u['name'] ?: 'Unnamed') ?></strong></td>
                        <td>
                            <?= $u['phone'] ? '+91 ' . e($u['phone']) : '' ?>
                            <?= $u['email'] ? '<br><small class="text-muted">' . e($u['email']) . '</small>' : '' ?>
                        </td>
                        <td><span class="chip chip-teal"><?= e(str_replace('_', ' ', ucfirst((string) $u['role']))) ?></span></td>
                        <td><?= e($u['hostel_name'] ?: '—') ?></td>
                        <td><span class="status-chip <?= $u['status'] === 'active' ? 'status-ok' : 'status-danger' ?>"><?= e(ucfirst((string) $u['status'])) ?></span></td>
                        <td class="actions-cell">
                            <?php if ((int) $u['id'] !== (int) auth_user()['id']): ?>
                                <form method="post" action="<?= e(url('/admin/users/' . (int) $u['id'] . '/status')) ?>" class="inline-form" data-confirm="Change account status for this user?">
                                    <?= csrf_field() ?>
                                    <?php if ($u['status'] === 'active'): ?>
                                        <input type="hidden" name="status" value="banned">
                                        <button type="submit" class="btn btn-sm btn-danger-outline">Ban</button>
                                    <?php else: ?>
                                        <input type="hidden" name="status" value="active">
                                        <button type="submit" class="btn btn-sm btn-outline">Unban</button>
                                    <?php endif; ?>
                                </form>
                            <?php else: ?>
                                <small class="text-muted">You</small>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
