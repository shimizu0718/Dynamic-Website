<?php
require_once __DIR__ . '/includes/functions.php';

$ownerName = content('about_owner_name', 'ÉLLE Founder');

$pageTitle = 'About Us | ÉLLE®';
$pageCss   = ['about.css'];
include __DIR__ . '/includes/header.php';
?>

    <!-- ABOUT HERO -->
    <section class="about-hero">
        <div class="about-hero-grid"></div>

        <p class="about-small">ÉLLE® / ABOUT THE BRAND</p>

        <h1><?= content_html('about_hero_title') ?><br><span><?= e(content('about_hero_accent')) ?></span></h1>

        <p class="about-hero-text"><?= e(content('about_hero_text')) ?></p>

        <div class="about-hero-number">EST. 2026 / ÉLLE®</div>
    </section>


    <!-- OUR STORY -->
    <section class="story-section">
        <div>
            <p class="story-label">01 / OUR STORY</p>
            <h2 class="story-title">NOT<br>MADE<br>TO FIT IN.</h2>
        </div>

        <div class="story-content">
            <h2>HOW ÉLLE STARTED</h2>

            <?php foreach (['about_story_1', 'about_story_2', 'about_story_3', 'about_story_4'] as $key): ?>
                <p><?= e(content($key)) ?></p>
            <?php endforeach; ?>

            <div class="story-highlight"><?= e(content('about_highlight')) ?></div>
        </div>
    </section>


    <!-- OWNER / FOUNDER -->
    <section class="owner-section">
        <div class="owner-badge"><?= e(mb_strtoupper(mb_substr($ownerName, 0, 1))) ?></div>

        <div>
            <p class="label">02 / THE PERSON BEHIND ÉLLE</p>
            <h2><?= e(mb_strtoupper($ownerName)) ?></h2>
            <h3><?= e(mb_strtoupper(content('about_owner_role', 'FOUNDER & OWNER'))) ?></h3>
            <p class="bio"><?= e(content('about_owner_bio')) ?></p>
        </div>
    </section>


    <!-- TIMELINE -->
    <section class="started-section">
        <div class="started-top">
            <div>
                <p class="started-label">03 / THE ÉLLE STORY</p>
                <h2 class="started-title">FROM<br>IDEA<br>TO ICON.</h2>
            </div>

            <p class="started-description"><?= e(content('about_started_desc')) ?></p>
        </div>

        <div class="timeline">
            <?php
            $labels = [1 => 'THE IDEA', 2 => 'THE VISION', 3 => 'THE BRAND'];
            foreach ($labels as $n => $label): ?>
                <div class="timeline-item">
                    <p class="timeline-number">0<?= $n ?> / <?= $label ?></p>
                    <h3><?= e(content("about_timeline_{$n}_title")) ?></h3>
                    <p><?= e(content("about_timeline_{$n}_text")) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </section>


    <!-- BRAND STATEMENT -->
    <section class="statement-section">
        <h2>YOUR STYLE.<br>YOUR RULES.<br><span>YOUR ERA.</span></h2>
    </section>


    <!-- WHAT WE BELIEVE -->
    <section class="belief-section">
        <div class="belief-heading">
            <h2>WHAT<br>WE BELIEVE.</h2>
            <p>ÉLLE is more than clothes. It's about the energy you carry when you walk into a room.</p>
        </div>

        <div class="belief-grid">
            <?php
            $beliefs = [1 => 'CONFIDENCE', 2 => 'INDIVIDUALITY', 3 => 'EXPRESSION'];
            foreach ($beliefs as $n => $label): ?>
                <div class="belief-card">
                    <span class="belief-number">0<?= $n ?> / <?= $label ?></span>
                    <h3><?= content_html("about_belief_{$n}_title") ?></h3>
                    <p><?= e(content("about_belief_{$n}_text")) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </section>


    <!-- FINAL CTA -->
    <section class="about-cta">
        <p>READY TO FIND YOUR ERA?</p>
        <h2>SHOP<br>ÉLLE®.</h2>
        <a href="<?= url('products.php') ?>">SHOP THE COLLECTION</a>
    </section>

<?php include __DIR__ . '/includes/footer.php'; ?>
