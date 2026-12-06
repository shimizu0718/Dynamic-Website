<?php
require_once __DIR__ . '/includes/functions.php';

// All categories with how many active products each has
$categories = db()->query(
    'SELECT c.id, c.slug, c.name,
            (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.is_active = 1) AS total
     FROM categories c
     ORDER BY c.sort_order'
)->fetchAll();

$selected = $_GET['cat'] ?? 'all';
$valid    = array_column($categories, 'slug');
if ($selected !== 'all' && !in_array($selected, $valid, true)) {
    $selected = 'all';
}

// Load products (optionally for one category) and group them by category
$sql = 'SELECT p.*, c.slug AS cat_slug
        FROM products p
        JOIN categories c ON c.id = p.category_id
        WHERE p.is_active = 1';
$params = [];

if ($selected !== 'all') {
    $sql .= ' AND c.slug = ?';
    $params[] = $selected;
}

$stmt = db()->prepare($sql . ' ORDER BY c.sort_order, p.code');
$stmt->execute($params);

$byCategory = [];
foreach ($stmt->fetchAll() as $product) {
    $byCategory[$product['cat_slug']][] = $product;
}

$totalProducts = array_sum(array_column($categories, 'total'));

$pageTitle   = 'ÉLLE® — Shop';
$pageCss     = ['products.css'];
$showMarquee = true;
include __DIR__ . '/includes/header.php';
?>

    <!-- PRODUCTS HERO -->
    <section class="products-hero">
        <div class="products-hero-left">
            <p class="products-code">[ÉLLE_STORE.EXE]</p>
            <p class="products-small">ONLINE STORE / <?= date('Y') ?></p>

            <h1>SHOP <span>ÉLLE.</span></h1>

            <p class="products-description">
                Y2K PIECES FOR GIRLS WHO<br>
                WERE NEVER MEANT TO BLEND IN.
            </p>
        </div>

        <div class="products-hero-right">
            <div class="chrome-circle">E</div>
            <p>
                <?= str_pad((string) $totalProducts, 2, '0', STR_PAD_LEFT) ?> PIECES<br>
                <?= str_pad((string) count($categories), 2, '0', STR_PAD_LEFT) ?> CATEGORIES<br>
                01 ATTITUDE
            </p>
        </div>

        <div class="products-hero-bottom">
            <span>SCROLL TO SHOP ↓</span>
            <span>ÉLLE_COLLECTION_001</span>
            <span><?= (int) $totalProducts ?> ITEMS</span>
        </div>
    </section>


    <!-- CATEGORY NAVIGATION -->
    <section class="shop-navigation" id="shop">
        <div class="shop-nav-title">
            <h2>SHOP BY CATEGORY</h2>
            <span>SELECT / FILTER</span>
        </div>

        <div class="category-buttons">
            <?php foreach ($categories as $cat): ?>
                <a href="<?= url('products.php?cat=' . urlencode($cat['slug']) . '#shop') ?>"
                   class="category-btn <?= $selected === $cat['slug'] ? 'active' : '' ?>">
                    <?= e($cat['name']) ?> <small>[<?= (int) $cat['total'] ?>]</small>
                </a>
            <?php endforeach; ?>

            <a href="<?= url('products.php#shop') ?>" class="category-btn <?= $selected === 'all' ? 'active' : '' ?>">
                ALL <small>[<?= (int) $totalProducts ?>]</small>
            </a>
        </div>
    </section>


    <!-- PRODUCT SECTIONS -->
<?php if (!$byCategory): ?>
    <p class="no-products">NO PRODUCTS YET. CHECK BACK SOON ✦</p>
<?php endif; ?>

<?php foreach ($categories as $index => $cat): ?>
    <?php if (empty($byCategory[$cat['slug']])) continue; ?>
    <?php $items = $byCategory[$cat['slug']]; ?>

    <section class="product-section" id="<?= e($cat['slug']) ?>Section">
        <div class="product-section-heading">
            <div>
                <p>CATEGORY <?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?> / <?= str_pad((string) count($categories), 2, '0', STR_PAD_LEFT) ?></p>
                <h2><?= e($cat['name']) ?></h2>
            </div>

            <span><?= count($items) ?> PIECES</span>
        </div>

        <div class="product-grid">
            <?php foreach ($items as $n => $p): ?>
                <?php
                $data = 'data-id="' . (int) $p['id'] . '"'
                      . ' data-code="' . e($p['code']) . '"'
                      . ' data-name="' . e($p['name']) . '"'
                      . ' data-price="' . e((int) $p['price']) . '"'
                      . ' data-image="' . e($p['image_url']) . '"'
                      . ' data-description="' . e($p['description']) . '"'
                      . ' data-sizes="' . e($p['sizes']) . '"';
                ?>
                <article class="product-card">
                    <div class="product-image">
                        <img src="<?= e($p['image_url']) ?>" alt="<?= e($p['name']) ?>" loading="lazy">

                        <div class="product-number"><?= str_pad((string) ($n + 1), 2, '0', STR_PAD_LEFT) ?></div>

                        <?php if ($p['badge']): ?>
                            <div class="product-badge"><?= e($p['badge']) ?></div>
                        <?php endif; ?>

                        <button type="button" class="zoom-button" aria-label="View <?= e($p['name']) ?>" <?= $data ?>>+</button>
                    </div>

                    <div class="product-info">
                        <p class="product-id"><?= e($p['code']) ?></p>
                        <h3><?= e($p['name']) ?></h3>
                        <p class="product-description"><?= e($p['description']) ?></p>
                        <p class="product-sizes">SIZE: <?= e($p['sizes']) ?></p>

                        <div class="product-bottom">
                            <span><?= money($p['price']) ?></span>
                            <button type="button" class="add-button" <?= $data ?>>ADD +</button>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php endforeach; ?>


    <!-- PRODUCT POPUP -->
    <div class="product-popup" id="productPopup">
        <div class="product-popup-background" id="productPopupBackground"></div>

        <div class="product-popup-content">
            <button type="button" class="product-popup-close" id="productPopupClose" aria-label="Close">×</button>

            <img id="popupImage" src="" alt="Product preview">

            <div class="popup-details">
                <p id="popupCode">ÉLLE PRODUCT</p>
                <h2 id="popupName">PRODUCT NAME</h2>
                <strong id="popupPrice">₱0</strong>
                <p class="popup-description" id="popupDescription"></p>

                <label class="popup-size-label" for="popupSize">SELECT SIZE</label>
                <select class="popup-size-select" id="popupSize"></select>

                <button type="button" class="popup-add" id="popupAdd">ADD TO BAG →</button>
            </div>
        </div>
    </div>

<?php include __DIR__ . '/includes/footer.php'; ?>
