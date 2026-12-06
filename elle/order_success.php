<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$user = current_user();
$id   = (int) ($_GET['id'] ?? 0);

$stmt = db()->prepare('SELECT * FROM orders WHERE id = ?');
$stmt->execute([$id]);
$order = $stmt->fetch();

// customers can only see their own orders (admins can see all)
if (!$order || ((int) $order['user_id'] !== (int) $user['id'] && $user['role'] !== 'admin')) {
    flash('error', 'Order not found.');
    redirect('orders.php');
}

$stmt = db()->prepare('SELECT product_name, size, unit_price, qty FROM order_items WHERE order_id = ?');
$stmt->execute([$id]);
$items = $stmt->fetchAll();

$methods = payment_methods();
$method  = $order['payment_method'];

$pageTitle = 'Order Placed | ÉLLE®';
// Empty the browser bag BEFORE app.js loads, so the BAG counter shows [0]
$beforeScripts = "<script>try { localStorage.removeItem('elleBag'); } catch (e) {}</script>";
include __DIR__ . '/includes/header.php';
?>

    <section class="account-page checkout-page">
        <p class="label">ÉLLE / ORDER PLACED ✦</p>
        <h1>THANK <span>YOU.</span></h1>

        <div class="account-grid">

            <div class="panel">
                <h2>ORDER <?= e($order['order_number']) ?></h2>

                <div class="table-wrap" style="border:none;">
                    <table class="data">
                        <thead><tr><th>ITEM</th><th>SIZE</th><th>QTY</th><th>PRICE</th></tr></thead>
                        <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td><?= e($item['product_name']) ?></td>
                                <td><?= e($item['size']) ?></td>
                                <td><?= (int) $item['qty'] ?></td>
                                <td><?= money_full($item['unit_price'] * $item['qty']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="summary-row" style="margin-top:20px;"><span>SUBTOTAL</span><span><?= money_full($order['subtotal']) ?></span></div>
                <?php if ((float) $order['discount'] > 0): ?>
                    <div class="summary-row"><span>DISCOUNT</span><span>-<?= money_full($order['discount']) ?></span></div>
                <?php endif; ?>
                <div class="summary-row summary-total"><span>TOTAL</span><span><?= money_full($order['total']) ?></span></div>

                <p class="meta">STATUS: <?= e(strtoupper($order['status'])) ?> / PLACED <?= e(date('M d, Y H:i', strtotime($order['created_at']))) ?></p>
            </div>

            <div>
                <div class="panel">
                    <h2>PAYMENT: <?= e(strtoupper($methods[$method][0] ?? $method)) ?></h2>
                    <p class="intro" style="line-height:1.8; font-size:14px; color:#555;">
                        <?= nl2br(e(content('payment_' . $method . '_info', 'Payment instructions will be sent to you.'))) ?>
                    </p>
                    <?php if ($method !== 'cod'): ?>
                        <p class="hint" style="margin-top:10px;">Use <strong><?= e($order['order_number']) ?></strong> as your payment reference.</p>
                    <?php endif; ?>
                </div>

                <div class="panel" style="margin-top:30px;">
                    <h2>DELIVER TO</h2>
                    <p style="line-height:1.8; font-size:14px;">
                        <strong><?= e($order['ship_name']) ?></strong><br>
                        <?= e($order['ship_phone']) ?><br>
                        <?= nl2br(e($order['ship_address'])) ?>
                    </p>
                </div>

                <p style="margin-top:25px;">
                    <a class="btn btn-pink" href="<?= url('orders.php') ?>">MY ORDERS →</a>
                    <a class="btn btn-light" href="<?= url('products.php') ?>">KEEP SHOPPING</a>
                </p>
            </div>

        </div>
    </section>

<?php include __DIR__ . '/includes/footer.php'; ?>
