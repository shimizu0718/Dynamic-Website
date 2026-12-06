<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

/* ---------- UPDATE all edited fields ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $update = db()->prepare('UPDATE site_content SET content_value = ? WHERE content_key = ?');

    foreach (($_POST['content'] ?? []) as $key => $value) {
        // Only keys that already exist are updated (unknown keys match no row)
        $update->execute([trim((string) $value), (string) $key]);
    }

    flash('success', 'Website content saved.');
    redirect('admin/content.php');
}

/* ---------- READ content grouped by page ---------- */
$rows = db()->query(
    'SELECT content_key, label, content_value, field_type, page_name
     FROM site_content ORDER BY page_name, sort_order'
)->fetchAll();

$groups = [];
foreach ($rows as $row) {
    $groups[$row['page_name']][] = $row;
}

$pageNames = ['home' => 'HOME PAGE', 'about' => 'ABOUT US PAGE', 'contact' => 'CONTACT PAGE', 'checkout' => 'PAYMENT INSTRUCTIONS'];

$pageTitle = 'Website Content | ÉLLE® Admin';
$adminPage = 'content';
include __DIR__ . '/../includes/header.php';
?>

    <section class="admin-page">
        <p class="label">ÉLLE / ADMIN PANEL</p>
        <h1>WEB<span>CONTENT.</span></h1>

        <?php include __DIR__ . '/_nav.php'; ?>

        <form method="post">
            <?= csrf_field() ?>

            <?php foreach ($groups as $page => $fields): ?>
                <div class="content-group panel">
                    <h2><?= e($pageNames[$page] ?? strtoupper($page)) ?></h2>

                    <?php foreach ($fields as $f): ?>
                        <div class="field">
                            <label for="c_<?= e($f['content_key']) ?>"><?= e(strtoupper($f['label'])) ?>_</label>

                            <?php if ($f['field_type'] === 'textarea'): ?>
                                <textarea id="c_<?= e($f['content_key']) ?>" name="content[<?= e($f['content_key']) ?>]"><?= e($f['content_value']) ?></textarea>
                            <?php else: ?>
                                <input type="<?= $f['field_type'] === 'url' ? 'url' : 'text' ?>"
                                       id="c_<?= e($f['content_key']) ?>"
                                       name="content[<?= e($f['content_key']) ?>]"
                                       value="<?= e($f['content_value']) ?>">
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>

            <div class="save-bar">
                <button type="submit" class="btn btn-pink">SAVE ALL CONTENT →</button>
            </div>
        </form>
    </section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
