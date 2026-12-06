<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

/* ---------- DELETE ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    db()->prepare('DELETE FROM subscribers WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
    flash('success', 'Subscriber removed.');
    redirect('admin/subscribers.php');
}

$subscribers = db()->query('SELECT id, email, created_at FROM subscribers ORDER BY created_at DESC')->fetchAll();

$pageTitle = 'Subscribers | ÉLLE® Admin';
$adminPage = 'subs';
include __DIR__ . '/../includes/header.php';
?>

    <section class="admin-page">
        <p class="label">ÉLLE / ADMIN PANEL</p>
        <h1>SUBSCRI<span>BERS.</span></h1>

        <?php include __DIR__ . '/_nav.php'; ?>

        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>EMAIL</th><th>JOINED</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($subscribers as $s): ?>
                    <tr>
                        <td><?= e($s['email']) ?></td>
                        <td><?= e(date('M d, Y', strtotime($s['created_at']))) ?></td>
                        <td class="actions">
                            <form method="post" data-confirm="Remove this subscriber?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                                <button type="submit" class="btn btn-small btn-danger">REMOVE</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$subscribers): ?><tr><td colspan="3" class="empty-row">NO SUBSCRIBERS YET</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
