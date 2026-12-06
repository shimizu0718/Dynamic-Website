<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

/* ---------- DELETE a user ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    csrf_check();

    $id = (int) ($_POST['id'] ?? 0);

    $stmt = db()->prepare('SELECT role FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $target = $stmt->fetch();

    if (!$target) {
        flash('error', 'User not found.');
    } elseif ($target['role'] === 'admin') {
        flash('error', 'Admin accounts cannot be removed here.');
    } else {
        db()->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
        flash('success', 'User removed.');
    }

    redirect('admin/users.php');
}

/* ---------- LIST users (with optional search) ---------- */
$search = trim($_GET['q'] ?? '');

if ($search !== '') {
    $stmt = db()->prepare(
        'SELECT id, full_name, email, phone, role, created_at FROM users
         WHERE full_name LIKE ? OR email LIKE ? ORDER BY created_at DESC'
    );
    $like = '%' . $search . '%';
    $stmt->execute([$like, $like]);
} else {
    $stmt = db()->query('SELECT id, full_name, email, phone, role, created_at FROM users ORDER BY created_at DESC');
}
$users = $stmt->fetchAll();

$pageTitle = 'Users | ÉLLE® Admin';
$adminPage = 'users';
include __DIR__ . '/../includes/header.php';
?>

    <section class="admin-page">
        <p class="label">ÉLLE / ADMIN PANEL</p>
        <h1>USERS<span>.</span></h1>

        <?php include __DIR__ . '/_nav.php'; ?>

        <div class="toolbar">
            <form method="get">
                <input type="text" name="q" value="<?= e($search) ?>" placeholder="SEARCH NAME OR EMAIL">
                <button class="btn btn-small" type="submit">SEARCH</button>
                <?php if ($search !== ''): ?><a class="btn btn-small btn-light" href="<?= url('admin/users.php') ?>">CLEAR</a><?php endif; ?>
            </form>
            <span class="tag"><?= count($users) ?> ACCOUNTS</span>
        </div>

        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr><th>ID</th><th>NAME</th><th>EMAIL</th><th>PHONE</th><th>ROLE</th><th>JOINED</th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?= (int) $u['id'] ?></td>
                        <td><?= e($u['full_name']) ?></td>
                        <td><?= e($u['email']) ?></td>
                        <td><?= e($u['phone'] ?: '—') ?></td>
                        <td><span class="tag <?= $u['role'] === 'admin' ? 'tag-admin' : '' ?>"><?= e(strtoupper($u['role'])) ?></span></td>
                        <td><?= e(date('M d, Y', strtotime($u['created_at']))) ?></td>
                        <td class="actions">
                            <?php if ($u['role'] !== 'admin'): ?>
                                <form method="post" data-confirm="Remove <?= e($u['full_name']) ?>? This cannot be undone.">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                    <button type="submit" class="btn btn-small btn-danger">REMOVE</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$users): ?><tr><td colspan="7" class="empty-row">NO USERS FOUND</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
