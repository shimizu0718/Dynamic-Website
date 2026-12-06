<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

/* ---------- DELETE a product ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    csrf_check();

    db()->prepare('DELETE FROM products WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
    flash('success', 'Product deleted.');
    redirect('admin/products.php');
}

/* ---------- LIST products ---------- */
$products = db()->query(
    'SELECT p.id, p.code, p.name, p.price, p.badge, p.image_url, p.is_active, c.name AS category
     FROM products p JOIN categories c ON c.id = p.category_id
     ORDER BY c.sort_order, p.code'
)->fetchAll();

$pageTitle = 'Products | ÉLLE® Admin';
$adminPage = 'products';
include __DIR__ . '/../includes/header.php';
?>

    <section class="admin-page">
        <p class="label">ÉLLE / ADMIN PANEL</p>
        <h1>PROD<span>UCTS.</span></h1>

        <?php include __DIR__ . '/_nav.php'; ?>

        <div class="toolbar">
            <span class="tag"><?= count($products) ?> PRODUCTS</span>
            <a class="btn btn-pink" href="<?= url('admin/product_form.php') ?>">+ ADD PRODUCT</a>
        </div>

        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr><th>IMAGE</th><th>CODE</th><th>NAME</th><th>CATEGORY</th><th>PRICE</th><th>BADGE</th><th>STATUS</th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($products as $p): ?>
                    <tr>
                        <td><img src="<?= e($p['image_url']) ?>" alt="" loading="lazy"></td>
                        <td><?= e($p['code']) ?></td>
                        <td><?= e($p['name']) ?></td>
                        <td><?= e($p['category']) ?></td>
                        <td><?= money($p['price']) ?></td>
                        <td><?= e($p['badge'] ?: '—') ?></td>
                        <td><span class="tag"><?= $p['is_active'] ? 'VISIBLE' : 'HIDDEN' ?></span></td>
                        <td class="actions">
                            <a class="btn btn-small btn-light" href="<?= url('admin/product_form.php?id=' . (int) $p['id']) ?>">EDIT</a>
                            <form method="post" data-confirm="Delete <?= e($p['name']) ?>?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                <button type="submit" class="btn btn-small btn-danger">DELETE</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$products): ?><tr><td colspan="8" class="empty-row">NO PRODUCTS YET</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
