<?php
/** Shared admin sub-navigation. Set $adminPage before including. */
$tabs = [
    'dashboard' => ['index.php', 'DASHBOARD'],
    'orders'    => ['orders.php', 'ORDERS'],
    'users'     => ['users.php', 'USERS'],
    'products'  => ['products.php', 'PRODUCTS'],
    'content'   => ['content.php', 'WEBSITE CONTENT'],
    'inquiries' => ['inquiries.php', 'INQUIRIES'],
    'subs'      => ['subscribers.php', 'SUBSCRIBERS'],
];
?>
<nav class="admin-nav">
    <?php foreach ($tabs as $key => [$file, $label]): ?>
        <a href="<?= url('admin/' . $file) ?>" class="<?= ($adminPage ?? '') === $key ? 'active' : '' ?>"><?= $label ?></a>
    <?php endforeach; ?>
</nav>
