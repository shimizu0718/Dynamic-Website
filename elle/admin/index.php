<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$count = function (string $sql): int {
    return (int) db()->query($sql)->fetchColumn();
};

$stats = [
    ['Registered users',  $count("SELECT COUNT(*) FROM users WHERE role = 'user'")],
    ['Products',          $count('SELECT COUNT(*) FROM products')],
    ['Pending orders',    $count("SELECT COUNT(*) FROM orders WHERE status = 'pending'")],
    ['New inquiries',     $count("SELECT COUNT(*) FROM inquiries WHERE status = 'new'")],
    ['Newsletter signups', $count('SELECT COUNT(*) FROM subscribers')],
];

$recent = db()->query(
    "SELECT full_name, email, created_at FROM users WHERE role = 'user' ORDER BY created_at DESC LIMIT 5"
)->fetchAll();

$pageTitle = 'Admin | ÉLLE®';
$adminPage = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>

    <section class="admin-page">
        <p class="label">ÉLLE / ADMIN PANEL</p>
        <h1>DASH<span>BOARD.</span></h1>

        <?php include __DIR__ . '/_nav.php'; ?>

        <div class="stat-grid">
            <?php foreach ($stats as [$label, $value]): ?>
                <div class="stat-card"><strong><?= $value ?></strong><span><?= e(strtoupper($label)) ?></span></div>
            <?php endforeach; ?>
        </div>

        <div class="toolbar"><h2>NEWEST MEMBERS</h2></div>

        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>NAME</th><th>EMAIL</th><th>JOINED</th></tr></thead>
                <tbody>
                <?php foreach ($recent as $r): ?>
                    <tr>
                        <td><?= e($r['full_name']) ?></td>
                        <td><?= e($r['email']) ?></td>
                        <td><?= e(date('M d, Y', strtotime($r['created_at']))) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$recent): ?><tr><td colspan="3" class="empty-row">NO MEMBERS YET</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
