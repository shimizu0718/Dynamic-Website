<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

/* ---------- UPDATE status / DELETE ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $id     = (int) ($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($action === 'status') {
        $status = $_POST['status'] ?? '';

        if (in_array($status, order_statuses(), true)) {
            db()->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$status, $id]);
            flash('success', 'Order status updated.');
        }
    } elseif ($action === 'delete') {
        db()->prepare('DELETE FROM orders WHERE id = ?')->execute([$id]); // its items are removed too
        flash('success', 'Order deleted.');
    }

    redirect('admin/orders.php');
}

/* ---------- READ ---------- */
$methods = payment_methods();

$orders = db()->query(
    'SELECT o.*, u.email AS user_email
     FROM orders o LEFT JOIN users u ON u.id = o.user_id
     ORDER BY o.created_at DESC'
)->fetchAll();

$itemsByOrder = [];
if ($orders) {
    $ids   = array_column($orders, 'id');
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $stmt  = db()->prepare("SELECT order_id, product_name, size, qty FROM order_items WHERE order_id IN ($marks)");
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $row) {
        $itemsByOrder[$row['order_id']][] = $row;
    }
}

$pageTitle = 'Orders | ÉLLE® Admin';
$adminPage = 'orders';
include __DIR__ . '/../includes/header.php';
?>

    <section class="admin-page">
        <p class="label">ÉLLE / ADMIN PANEL</p>
        <h1>ORD<span>ERS.</span></h1>

        <?php include __DIR__ . '/_nav.php'; ?>

        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr><th>ORDER</th><th>CUSTOMER</th><th>ITEMS</th><th>PAYMENT</th><th>TOTAL</th><th>STATUS</th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($orders as $o): ?>
                    <tr>
                        <td>
                            <strong><?= e($o['order_number']) ?></strong><br>
                            <small><?= e(date('M d, Y H:i', strtotime($o['created_at']))) ?></small>
                        </td>
                        <td class="message-cell">
                            <?= e($o['ship_name']) ?><br>
                            <?= e($o['ship_phone']) ?><br>
                            <small><?= e($o['ship_address']) ?></small>
                            <?php if ($o['notes']): ?><br><small>NOTE: <?= e($o['notes']) ?></small><?php endif; ?>
                        </td>
                        <td class="message-cell">
                            <?php foreach ($itemsByOrder[$o['id']] ?? [] as $item): ?>
                                <?= e($item['product_name']) ?> (<?= e($item['size']) ?> × <?= (int) $item['qty'] ?>)<br>
                            <?php endforeach; ?>
                        </td>
                        <td><?= e($methods[$o['payment_method']][0] ?? $o['payment_method']) ?></td>
                        <td><?= money_full($o['total']) ?></td>
                        <td>
                            <form method="post" style="display:flex; gap:6px;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="status">
                                <input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
                                <select name="status" style="padding:8px; border:2px solid #080808; font-size:11px;">
                                    <?php foreach (order_statuses() as $st): ?>
                                        <option value="<?= e($st) ?>" <?= $o['status'] === $st ? 'selected' : '' ?>><?= e(strtoupper($st)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-small">SAVE</button>
                            </form>
                        </td>
                        <td class="actions">
                            <form method="post" data-confirm="Delete order <?= e($o['order_number']) ?>?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
                                <button type="submit" class="btn btn-small btn-danger">DELETE</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$orders): ?><tr><td colspan="7" class="empty-row">NO ORDERS YET</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
