<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

/* ---------- UPDATE status / DELETE ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $id     = (int) ($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($action === 'read') {
        db()->prepare("UPDATE inquiries SET status = 'read' WHERE id = ?")->execute([$id]);
        flash('success', 'Marked as read.');
    } elseif ($action === 'delete') {
        db()->prepare('DELETE FROM inquiries WHERE id = ?')->execute([$id]);
        flash('success', 'Inquiry deleted.');
    }

    redirect('admin/inquiries.php');
}

/* ---------- READ ---------- */
$inquiries = db()->query('SELECT * FROM inquiries ORDER BY created_at DESC')->fetchAll();

$pageTitle = 'Inquiries | ÉLLE® Admin';
$adminPage = 'inquiries';
include __DIR__ . '/../includes/header.php';
?>

    <section class="admin-page">
        <p class="label">ÉLLE / ADMIN PANEL</p>
        <h1>INQUI<span>RIES.</span></h1>

        <?php include __DIR__ . '/_nav.php'; ?>

        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr><th>DATE</th><th>FROM</th><th>TOPIC</th><th>MESSAGE</th><th>STATUS</th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($inquiries as $q): ?>
                    <tr>
                        <td><?= e(date('M d, Y H:i', strtotime($q['created_at']))) ?></td>
                        <td>
                            <?= e($q['name']) ?><br>
                            <a href="mailto:<?= e($q['email']) ?>" style="color:#ff1493;"><?= e($q['email']) ?></a>
                        </td>
                        <td><?= e($q['subject']) ?></td>
                        <td class="message-cell"><?= nl2br(e($q['message'])) ?></td>
                        <td><span class="tag <?= $q['status'] === 'new' ? 'tag-new' : '' ?>"><?= e(strtoupper($q['status'])) ?></span></td>
                        <td class="actions">
                            <?php if ($q['status'] === 'new'): ?>
                                <form method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="read">
                                    <input type="hidden" name="id" value="<?= (int) $q['id'] ?>">
                                    <button type="submit" class="btn btn-small btn-light">MARK READ</button>
                                </form>
                            <?php endif; ?>
                            <form method="post" data-confirm="Delete this inquiry?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $q['id'] ?>">
                                <button type="submit" class="btn btn-small btn-danger">DELETE</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$inquiries): ?><tr><td colspan="6" class="empty-row">NO INQUIRIES YET</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
