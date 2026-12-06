<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$user    = current_user();
$methods = payment_methods();

$stmt = db()->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC');
$stmt->execute([$user['id']]);
$orders = $stmt->fetchAll();

// load every item of these orders in one query, then group by order
$itemsByOrder = [];
if ($orders) {
    $ids   = array_column($orders, 'id');
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $stmt  = db()->prepare("SELECT order_id, product_name, size, qty, unit_price FROM order_items WHERE order_id IN ($marks)");
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $row) {
        $itemsByOrder[$row['order_id']][] = $row;
    }
}

$pageTitle = 'My Orders | ÉLLE®';
include __DIR__ . '/includes/header.php';
?>

    <section class="account-page">
        <p class="label">ÉLLE / MY ORDERS</p>
        <h1>MY <span>ORDERS.</span></h1>

        <?php if (!$orders): ?>
            <div class="panel" style="max-width:600px;">
                <h2>NO ORDERS YET</h2>
                <p class="intro" style="margin-bottom:20px;">When you check out, your orders will show up here.</p>
                <a class="btn btn-pink" href="<?= url('products.php') ?>">GO TO THE SHOP →</a>
            </div>
        <?php endif; ?>

        <?php foreach ($orders as $o): ?>
            <div class="panel order-card">
                <div class="order-head">
                    <div>
                        <h2><?= e($o['order_number']) ?></h2>
                        <p class="meta" style="margin-top:0;"><?= e(date('M d, Y H:i', strtotime($o['created_at']))) ?> / <?= e(strtoupper($methods[$o['payment_method']][0] ?? $o['payment_method'])) ?></p>
                    </div>
                    <span class="tag <?= $o['status'] === 'pending' ? 'tag-new' : '' ?>"><?= e(strtoupper($o['status'])) ?></span>
                </div>

                <ul class="order-items">
                    <?php foreach ($itemsByOrder[$o['id']] ?? [] as $item): ?>
                        <li>
                            <span><?= e($item['product_name']) ?> <small>(<?= e($item['size']) ?> × <?= (int) $item['qty'] ?>)</small></span>
                            <span><?= money_full($item['unit_price'] * $item['qty']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <div class="summary-row summary-total"><span>TOTAL</span><span><?= money_full($o['total']) ?></span></div>

                <p style="margin-top:15px;"><a class="btn btn-small btn-light" href="<?= url('order_success.php?id=' . (int) $o['id']) ?>">VIEW DETAILS / PAYMENT INFO</a></p>
            </div>
        <?php endforeach; ?>
    </section>

<?php include __DIR__ . '/includes/footer.php'; ?>
