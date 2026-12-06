<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$categories = db()->query('SELECT id, name FROM categories ORDER BY sort_order')->fetchAll();
$id         = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$errors     = [];

// Defaults for a new product
$product = [
    'code' => '', 'name' => '', 'category_id' => $categories[0]['id'] ?? 0, 'price' => '',
    'sizes' => 'XS,S,M,L,XL', 'image_url' => '', 'badge' => '', 'description' => '', 'is_active' => 1,
];

if ($id > 0) {
    $stmt = db()->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$id]);
    $existing = $stmt->fetch();

    if (!$existing) {
        flash('error', 'Product not found.');
        redirect('admin/products.php');
    }
    $product = $existing;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $product = [
        'code'        => strtoupper(trim($_POST['code'] ?? '')),
        'name'        => trim($_POST['name'] ?? ''),
        'category_id' => (int) ($_POST['category_id'] ?? 0),
        'price'       => trim($_POST['price'] ?? ''),
        'sizes'       => trim($_POST['sizes'] ?? ''),
        'image_url'   => trim($_POST['image_url'] ?? ''),
        'badge'       => strtoupper(trim($_POST['badge'] ?? '')),
        'description' => trim($_POST['description'] ?? ''),
        'is_active'   => isset($_POST['is_active']) ? 1 : 0,
    ];

    if (!preg_match('/^[A-Z0-9\-]{3,20}$/', $product['code'])) {
        $errors['code'] = 'Code: 3-20 letters, numbers or dashes (e.g. EL-OUT-011).';
    }
    if ($product['name'] === '' || mb_strlen($product['name']) > 120) {
        $errors['name'] = 'Name is required (max 120 characters).';
    }
    if (!in_array($product['category_id'], array_map('intval', array_column($categories, 'id')), true)) {
        $errors['category_id'] = 'Choose a category.';
    }
    if (!is_numeric($product['price']) || (float) $product['price'] < 0) {
        $errors['price'] = 'Price must be a number, 0 or more.';
    }
    if ($product['sizes'] === '') {
        $errors['sizes'] = 'Enter sizes separated by commas, or ONE SIZE.';
    }
    if (!filter_var($product['image_url'], FILTER_VALIDATE_URL)) {
        $errors['image_url'] = 'Enter a full image URL (https://...).';
    }
    if (mb_strlen($product['badge']) > 20) {
        $errors['badge'] = 'Badge is too long (max 20).';
    }

    if (!$errors) {
        $dup = db()->prepare('SELECT id FROM products WHERE code = ? AND id <> ?');
        $dup->execute([$product['code'], $id]);
        if ($dup->fetch()) {
            $errors['code'] = 'That product code already exists.';
        }
    }

    if (!$errors) {
        $values = [
            $product['code'], $product['name'], $product['category_id'], $product['price'],
            $product['sizes'], $product['image_url'], $product['badge'] ?: null,
            $product['description'], $product['is_active'],
        ];

        if ($id > 0) {
            $sql = 'UPDATE products SET code=?, name=?, category_id=?, price=?, sizes=?, image_url=?,
                    badge=?, description=?, is_active=? WHERE id=?';
            $values[] = $id;
            flash('success', 'Product updated.');
        } else {
            $sql = 'INSERT INTO products (code, name, category_id, price, sizes, image_url, badge, description, is_active)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)';
            flash('success', 'Product added.');
        }

        db()->prepare($sql)->execute($values);
        redirect('admin/products.php');
    }
}

$pageTitle = ($id ? 'Edit' : 'Add') . ' Product | ÉLLE® Admin';
$adminPage = 'products';
include __DIR__ . '/../includes/header.php';

/** Small helper: error text under a field. */
function field_error(array $errors, string $key): void
{
    if (isset($errors[$key])) {
        echo '<p class="error-text">' . e($errors[$key]) . '</p>';
    }
}
?>

    <section class="admin-page">
        <p class="label">ÉLLE / ADMIN PANEL</p>
        <h1><?= $id ? 'EDIT' : 'NEW' ?> <span>PRODUCT.</span></h1>

        <?php include __DIR__ . '/_nav.php'; ?>

        <div class="panel" style="max-width:800px;">
            <form method="post" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= $id ?>">

                <div class="field-row">
                    <div class="field">
                        <label for="code">PRODUCT CODE_</label>
                        <input type="text" id="code" name="code" value="<?= e($product['code']) ?>" required>
                        <?php field_error($errors, 'code'); ?>
                    </div>

                    <div class="field">
                        <label for="category_id">CATEGORY_</label>
                        <select id="category_id" name="category_id">
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= (int) $c['id'] ?>" <?= (int) $product['category_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php field_error($errors, 'category_id'); ?>
                    </div>
                </div>

                <div class="field">
                    <label for="name">PRODUCT NAME_</label>
                    <input type="text" id="name" name="name" value="<?= e($product['name']) ?>" maxlength="120" required>
                    <?php field_error($errors, 'name'); ?>
                </div>

                <div class="field-row">
                    <div class="field">
                        <label for="price">PRICE (₱)_</label>
                        <input type="number" id="price" name="price" value="<?= e($product['price']) ?>" min="0" step="1" required>
                        <?php field_error($errors, 'price'); ?>
                    </div>

                    <div class="field">
                        <label for="badge">BADGE_ (OPTIONAL)</label>
                        <input type="text" id="badge" name="badge" value="<?= e($product['badge']) ?>" maxlength="20" placeholder="NEW, HOT...">
                        <?php field_error($errors, 'badge'); ?>
                    </div>
                </div>

                <div class="field">
                    <label for="sizes">SIZES_</label>
                    <input type="text" id="sizes" name="sizes" value="<?= e($product['sizes']) ?>" required>
                    <p class="hint">Separate with commas: XS,S,M,L,XL — or write ONE SIZE.</p>
                    <?php field_error($errors, 'sizes'); ?>
                </div>

                <div class="field">
                    <label for="image_url">IMAGE URL_</label>
                    <input type="url" id="image_url" name="image_url" value="<?= e($product['image_url']) ?>" required>
                    <?php field_error($errors, 'image_url'); ?>
                </div>

                <div class="field">
                    <label for="description">DESCRIPTION_</label>
                    <textarea id="description" name="description"><?= e($product['description']) ?></textarea>
                </div>

                <div class="field check">
                    <label><input type="checkbox" name="is_active" value="1" <?= $product['is_active'] ? 'checked' : '' ?>> SHOW THIS PRODUCT ON THE SHOP PAGE</label>
                </div>

                <button type="submit" class="btn btn-pink">SAVE PRODUCT →</button>
                <a href="<?= url('admin/products.php') ?>" class="btn btn-light">CANCEL</a>
            </form>
        </div>
    </section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
