<?php
/**
 * Shared header. Each page sets (before including this file):
 *   $pageTitle   - <title> text
 *   $pageCss     - extra stylesheets, e.g. ['products.css']
 *   $showMarquee - true to show the scrolling banner
 */
require_once __DIR__ . '/functions.php';

$pageTitle   = $pageTitle ?? 'ÉLLE® — Y2K Fashion';
$pageCss     = $pageCss ?? [];
$showMarquee = $showMarquee ?? false;
$user        = current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>

    <link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
<?php foreach ($pageCss as $css): ?>
    <link rel="stylesheet" href="<?= asset('assets/css/' . $css) ?>">
<?php endforeach; ?>
    <link rel="stylesheet" href="<?= asset('assets/css/app.css') ?>">
</head>
<body>

    <!-- HEADER -->
    <header class="main-header">

        <button class="menu-button" id="menuButton" aria-label="Open menu">
            <span></span>
            <span></span>
            <span></span>
        </button>

        <a href="<?= url('index.php') ?>" class="logo">ÉLLE<span>®</span></a>

        <div class="header-right">
            <?php if ($user): ?>
                <a href="<?= url('account.php') ?>" class="account-link">
                    HI, <?= e(strtoupper(explode(' ', $user['full_name'])[0])) ?>
                </a>
                <?php if ($user['role'] === 'admin'): ?>
                    <a href="<?= url('admin/index.php') ?>" class="account-link">ADMIN</a>
                <?php endif; ?>
                <a href="<?= url('logout.php') ?>" class="account-link">LOG OUT</a>
            <?php else: ?>
                <a href="<?= url('login.php') ?>" class="account-link">SIGN IN / SIGN UP</a>
            <?php endif; ?>

            <button class="bag-button" id="bagButton">BAG <span id="bagCount">[0]</span></button>
        </div>

    </header>


    <!-- SIDE NAVIGATION -->
    <div class="side-menu" id="sideMenu">

        <button class="side-menu-close" id="sideMenuClose" aria-label="Close menu">×</button>

        <p class="side-menu-label">ÉLLE / NAVIGATION</p>

        <nav>
            <a href="<?= url('index.php') ?>">HOME <span>01</span></a>
            <a href="<?= url('products.php') ?>">PRODUCTS <span>02</span></a>
            <a href="<?= url('about.php') ?>">ABOUT US <span>03</span></a>
            <a href="<?= url('contact.php') ?>">CONTACT US <span>04</span></a>
            <?php if ($user): ?>
                <a href="<?= url('account.php') ?>">MY ACCOUNT <span>05</span></a>
                <a href="<?= url('orders.php') ?>">MY ORDERS <span>06</span></a>
            <?php endif; ?>
            <?php if ($user && $user['role'] === 'admin'): ?>
                <a href="<?= url('admin/index.php') ?>">ADMIN <span>07</span></a>
            <?php endif; ?>
        </nav>

        <div class="side-menu-bottom">ÉLLE® Y2K FASHION</div>

    </div>

    <div class="menu-overlay" id="menuOverlay"></div>

<?php if ($showMarquee): ?>
    <!-- MARQUEE -->
    <div class="marquee">
        <div class="marquee-track">
            <?php for ($i = 0; $i < 2; $i++): ?>
                <span>ÉLLE® Y2K FASHION</span><span>✦</span>
                <span>NEW DROP</span><span>✦</span>
                <span>BE ICONIC</span><span>✦</span>
                <span>SHOP ÉLLE</span><span>✦</span>
            <?php endfor; ?>
        </div>
    </div>
<?php endif; ?>

<?php $flashes = pull_flashes(); if ($flashes): ?>
    <div class="flash-wrap" id="flashWrap">
        <?php foreach ($flashes as $f): ?>
            <div class="flash flash-<?= e($f['type']) ?>"><?= e($f['msg']) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
