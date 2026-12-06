<?php
require_once __DIR__ . '/includes/functions.php';

$categories = db()->query('SELECT slug, name, tagline, image_url FROM categories ORDER BY sort_order')->fetchAll();

$pageTitle   = 'ÉLLE® — Y2K Fashion';
$showMarquee = true;
include __DIR__ . '/includes/header.php';
?>

    <!-- HERO -->
    <section class="hero">
        <div class="hero-overlay"></div>

        <div class="hero-content">
            <p class="hero-small"><?= e(content('home_hero_small')) ?></p>

            <h1><?= e(content('home_hero_title')) ?> <span><?= e(content('home_hero_accent')) ?></span></h1>

            <p class="hero-description"><?= content_html('home_hero_desc') ?></p>

            <a href="<?= url('products.php') ?>" class="hero-button">SHOP THE DROP →</a>
        </div>

        <div class="hero-bottom">
            <span>SCROLL TO EXPLORE ↓</span>
            <span>ÉLLE_COLLECTION_001</span>
            <span>2026</span>
        </div>
    </section>


    <!-- INTRO -->
    <section class="intro-section">
        <div class="intro-number">01 / 05</div>

        <div class="intro-content">
            <p class="section-label">WHO IS ÉLLE?</p>

            <h2><?= content_html('home_intro_title') ?> <span><?= e(content('home_intro_accent')) ?></span></h2>

            <p><?= e(content('home_intro_text')) ?></p>
        </div>
    </section>


    <!-- NEW DROP -->
    <section class="drop-section">
        <div class="drop-image">
            <img src="<?= e(content('home_drop_image')) ?>" alt="ÉLLE new fashion drop">
            <div class="drop-image-label">ÉLLE / NEW DROP</div>
        </div>

        <div class="drop-content">
            <p class="section-label">COLLECTION 001</p>

            <h2><?= e(content('home_drop_title')) ?><br><span><?= e(content('home_drop_accent')) ?></span></h2>

            <p><?= e(content('home_drop_text')) ?></p>

            <a href="<?= url('products.php') ?>" class="text-link">EXPLORE COLLECTION →</a>
        </div>
    </section>


    <!-- STATEMENT -->
    <section class="statement-section">
        <p class="statement-small">ÉLLE / ATTITUDE</p>

        <h2><?= e(content('home_statement_line1')) ?><br><span><?= e(content('home_statement_line2')) ?></span></h2>

        <p class="statement-bottom"><?= e(content('home_statement_bottom')) ?></p>
    </section>


    <!-- CATEGORIES (from the database) -->
    <section class="categories-section">
        <div class="categories-heading">
            <div>
                <p class="section-label">SHOP ÉLLE</p>
                <h2>FIND<br>YOUR <span>LOOK.</span></h2>
            </div>

            <p>Three moods.<br>One attitude.</p>
        </div>

        <div class="category-grid">
            <?php foreach ($categories as $i => $cat): ?>
                <a href="<?= url('products.php?cat=' . urlencode($cat['slug'])) ?>" class="category-card">
                    <img src="<?= e($cat['image_url']) ?>" alt="ÉLLE <?= e(strtolower($cat['name'])) ?>">

                    <div class="category-overlay">
                        <span><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
                        <h3><?= e($cat['name']) ?></h3>
                        <p><?= e($cat['tagline']) ?> →</p>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </section>


    <!-- NEWSLETTER -->
    <section class="newsletter-section">
        <div>
            <p class="section-label">ÉLLE / MEMBERS ONLY</p>

            <h2>GET THE<br><span>GIRL CODE.</span></h2>

            <p>Sign up for first access to new drops, exclusive pieces, and 10% OFF your first purchase.</p>
        </div>

        <form action="<?= url('subscribe.php') ?>" method="post">
            <?= csrf_field() ?>
            <input type="email" name="email" placeholder="YOUR EMAIL_" required>
            <button type="submit">JOIN ÉLLE →</button>
        </form>
    </section>

<?php include __DIR__ . '/includes/footer.php'; ?>
