<?php
require_once __DIR__ . '/includes/functions.php';

/* Checkout is only for signed-in customers. */
if (!current_user()) {
    flash('error', 'Please sign in or sign up to check out.');
    redirect('login.php?next=checkout');
}

const FIRST_ORDER_CODE = 'ELLE10';

$user    = current_user();
$methods = payment_methods();
$errors  = [];

// Has this customer ordered before? (ELLE10 is for the first purchase only)
$stmt = db()->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ? AND status <> 'cancelled'");
$stmt->execute([$user['id']]);
$isFirstOrder = (int) $stmt->fetchColumn() === 0;

// Form values (prefilled from the customer's profile)
$form = [
    'name'    => $user['full_name'],
    'phone'   => $user['phone'] ?? '',
    'address' => $user['address'] ?? '',
    'payment' => 'cod',
    'code'    => '',
    'notes'   => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $form = [
        'name'    => trim($_POST['name'] ?? ''),
        'phone'   => trim($_POST['phone'] ?? ''),
        'address' => trim($_POST['address'] ?? ''),
        'payment' => $_POST['payment'] ?? '',
        'code'    => strtoupper(trim($_POST['code'] ?? '')),
        'notes'   => trim($_POST['notes'] ?? ''),
    ];

    /* ---- 1. Rebuild the bag from the database (never trust prices sent by the browser) ---- */
    $cart  = json_decode($_POST['cart'] ?? '[]', true);
    $items = [];

    if (!is_array($cart) || count($cart) === 0 || count($cart) > 50) {
        $errors['cart'] = 'Your bag is empty. Add something from the shop first.';
    } else {
        $find = db()->prepare('SELECT id, name, price, sizes FROM products WHERE id = ? AND is_active = 1');

        foreach ($cart as $line) {
            $productId = (int) ($line['id'] ?? 0);
            $size      = trim((string) ($line['size'] ?? ''));
            $qty       = (int) ($line['qty'] ?? 0);

            $find->execute([$productId]);
            $product = $find->fetch();

            $validSize = $product && in_array($size, array_map('trim', explode(',', $product['sizes'])), true);

            if (!$product || !$validSize || $qty < 1 || $qty > 20) {
                $errors['cart'] = 'Some items in your bag are no longer available. Remove them from the bag and add them again.';
                break;
            }

            $key = $productId . '|' . $size;
            if (isset($items[$key])) {
                $items[$key]['qty'] += $qty;
            } else {
                $items[$key] = [
                    'product_id' => (int) $product['id'],
                    'name'       => $product['name'],
                    'size'       => $size,
                    'price'      => (float) $product['price'],
                    'qty'        => $qty,
                ];
            }
        }
    }

    $subtotal = 0.0;
    foreach ($items as $item) {
        $subtotal += $item['price'] * $item['qty'];
    }

    /* ---- 2. Validate the form ---- */
    if ($form['name'] === '' || mb_strlen($form['name']) > 100) {
        $errors['name'] = 'Please enter the receiver\'s name.';
    }
    if (!preg_match('/^[0-9+\-\s()]{7,20}$/', $form['phone'])) {
        $errors['phone'] = 'Please enter a valid phone number.';
    }
    if ($form['address'] === '' || mb_strlen($form['address']) > 255) {
        $errors['address'] = 'Please enter the delivery address.';
    }
    if (!isset($methods[$form['payment']])) {
        $errors['payment'] = 'Please choose a payment method.';
    }
    if (mb_strlen($form['notes']) > 255) {
        $errors['notes'] = 'Notes are too long (max 255 characters).';
    }

    $discount = 0.0;
    if ($form['code'] !== '') {
        if ($form['code'] !== FIRST_ORDER_CODE) {
            $errors['code'] = 'That discount code is not valid.';
        } elseif (!$isFirstOrder) {
            $errors['code'] = FIRST_ORDER_CODE . ' only works on your first purchase.';
        } else {
            $discount = round($subtotal * 0.10, 2);
        }
    }

    /* ---- 3. Save the order (order + its items together, or nothing) ---- */
    if (!$errors) {
        $pdo   = db();
        $total = $subtotal - $discount;

        try {
            $pdo->beginTransaction();

            $insert = $pdo->prepare(
                'INSERT INTO orders
                    (order_number, user_id, ship_name, ship_phone, ship_address, payment_method, subtotal, discount, total, notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $insert->execute([
                'TMP' . bin2hex(random_bytes(6)), // replaced just below, once we know the id
                $user['id'], $form['name'], $form['phone'], $form['address'], $form['payment'],
                $subtotal, $discount, $total, $form['notes'] ?: null,
            ]);

            $orderId = (int) $pdo->lastInsertId();
            $number  = 'EL-' . date('ymd') . '-' . str_pad((string) $orderId, 5, '0', STR_PAD_LEFT);

            $pdo->prepare('UPDATE orders SET order_number = ? WHERE id = ?')->execute([$number, $orderId]);

            $itemInsert = $pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, product_name, size, unit_price, qty)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            foreach ($items as $item) {
                $itemInsert->execute([$orderId, $item['product_id'], $item['name'], $item['size'], $item['price'], $item['qty']]);
            }

            $pdo->commit();

            flash('success', 'Order placed! Thank you for shopping with ÉLLE.');
            redirect('order_success.php?id=' . $orderId);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors['general'] = 'Sorry, we could not place your order. Please try again.';
        }
    }
}

$pageTitle = 'Checkout | ÉLLE®';
$pageCss   = [];
$extraJs   = ['checkout.js'];
include __DIR__ . '/includes/header.php';

function checkout_error(array $errors, string $key): void
{
    if (isset($errors[$key])) {
        echo '<p class="error-text">' . e($errors[$key]) . '</p>';
    }
}
?>

    <section class="account-page checkout-page">
        <p class="label">ÉLLE / CHECKOUT</p>
        <h1>CHECK<span>OUT.</span></h1>

        <!-- shown by checkout.js when the bag is empty -->
        <div class="panel" id="emptyBag" style="display:none; max-width:600px;">
            <h2>YOUR BAG IS EMPTY</h2>
            <p class="intro" style="margin-bottom:20px;">Add something from the shop first.</p>
            <a class="btn btn-pink" href="<?= url('products.php') ?>">GO TO THE SHOP →</a>
        </div>

        <form method="post" id="checkoutForm" data-first-order="<?= $isFirstOrder ? '1' : '0' ?>" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="cart" id="cartField" value="[]">

            <?php checkout_error($errors, 'general'); ?>
            <?php checkout_error($errors, 'cart'); ?>

            <div class="checkout-grid">

                <!-- LEFT: delivery + payment -->
                <div>
                    <div class="panel">
                        <h2>1. DELIVERY DETAILS</h2>

                        <div class="field">
                            <label for="name">RECEIVER'S NAME_</label>
                            <input type="text" id="name" name="name" value="<?= e($form['name']) ?>" maxlength="100" required>
                            <?php checkout_error($errors, 'name'); ?>
                        </div>

                        <div class="field">
                            <label for="phone">PHONE NUMBER_</label>
                            <input type="text" id="phone" name="phone" value="<?= e($form['phone']) ?>" maxlength="20" required>
                            <?php checkout_error($errors, 'phone'); ?>
                        </div>

                        <div class="field">
                            <label for="address">DELIVERY ADDRESS_</label>
                            <textarea id="address" name="address" maxlength="255" required><?= e($form['address']) ?></textarea>
                            <?php checkout_error($errors, 'address'); ?>
                        </div>

                        <div class="field">
                            <label for="notes">NOTES FOR ÉLLE_ (OPTIONAL)</label>
                            <input type="text" id="notes" name="notes" value="<?= e($form['notes']) ?>" maxlength="255" placeholder="e.g. leave at the guard house">
                            <?php checkout_error($errors, 'notes'); ?>
                        </div>
                    </div>

                    <div class="panel" style="margin-top:30px;">
                        <h2>2. PAYMENT METHOD</h2>

                        <div class="pay-options">
                            <?php foreach ($methods as $value => [$label, $hint]): ?>
                                <label class="pay-option">
                                    <input type="radio" name="payment" value="<?= e($value) ?>" <?= $form['payment'] === $value ? 'checked' : '' ?>>
                                    <span>
                                        <strong><?= e(strtoupper($label)) ?></strong>
                                        <small><?= e($hint) ?></small>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <?php checkout_error($errors, 'payment'); ?>
                    </div>
                </div>

                <!-- RIGHT: order summary -->
                <div>
                    <div class="panel summary-panel">
                        <h2>YOUR ORDER</h2>

                        <div id="summaryItems"></div>

                        <div class="field" style="margin-top:20px;">
                            <label for="code">DISCOUNT CODE_ (OPTIONAL)</label>
                            <input type="text" id="code" name="code" value="<?= e($form['code']) ?>" placeholder="<?= $isFirstOrder ? 'TRY ELLE10' : 'DISCOUNT CODE' ?>">
                            <?php checkout_error($errors, 'code'); ?>
                        </div>

                        <div class="summary-row"><span>SUBTOTAL</span><span id="summarySubtotal">₱0</span></div>
                        <div class="summary-row" id="discountRow" style="display:none;"><span>DISCOUNT (ELLE10)</span><span id="summaryDiscount">-₱0</span></div>
                        <div class="summary-row"><span>SHIPPING</span><span>FREE</span></div>
                        <div class="summary-row summary-total"><span>TOTAL</span><span id="summaryTotal">₱0</span></div>

                        <button type="submit" class="btn btn-pink btn-block" style="margin-top:20px;">PLACE ORDER →</button>
                        <p class="hint" style="margin-top:12px;">Final prices are confirmed by the shop when you place the order.</p>
                    </div>
                </div>

            </div>
        </form>
    </section>

<?php include __DIR__ . '/includes/footer.php'; ?>
