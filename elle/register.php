<?php
require_once __DIR__ . '/includes/functions.php';

if (current_user()) {
    redirect('account.php');
}

$errors = [];
$next   = ($_GET['next'] ?? '') === 'checkout' ? 'checkout' : '';
$query  = $next ? '?next=checkout' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $name     = trim($_POST['full_name'] ?? '');
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $phone    = trim($_POST['phone'] ?? '');
    $address  = trim($_POST['address'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if ($name === '' || mb_strlen($name) > 100) {
        $errors['full_name'] = 'Please enter your full name.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }
    if (!preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) {
        $errors['phone'] = 'Please enter a valid phone number (digits, spaces, + - ( ) only).';
    }
    if ($address === '' || mb_strlen($address) > 255) {
        $errors['address'] = 'Please enter your address (max 255 characters).';
    }
    if (strlen($password) < 8) {
        $errors['password'] = 'Password must be at least 8 characters.';
    }
    if ($password !== $confirm) {
        $errors['confirm'] = 'Passwords do not match.';
    }

    if (!$errors) {
        $check = db()->prepare('SELECT id FROM users WHERE email = ?');
        $check->execute([$email]);

        if ($check->fetch()) {
            $errors['email'] = 'That email is already registered. Try signing in instead.';
        }
    }

    if (!$errors) {
        $insert = db()->prepare(
            "INSERT INTO users (full_name, email, password_hash, phone, address, role) VALUES (?, ?, ?, ?, ?, 'user')"
        );
        $insert->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $phone, $address]);

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) db()->lastInsertId();

        flash('success', 'Welcome to ÉLLE! Use code ELLE10 for 10% off your first purchase.');
        redirect($next === 'checkout' ? 'checkout.php' : 'index.php');
    }
}

$pageTitle = 'Sign Up | ÉLLE®';
include __DIR__ . '/includes/header.php';
?>

    <section class="auth-page">
        <div class="auth-box">
            <p class="label">ÉLLE / MEMBERS ONLY</p>
            <h1>JOIN THE <span>ÉLLE GIRLS.</span></h1>
            <p class="intro">Create an account and get <strong>10% OFF</strong> your first purchase. Code: <strong>ELLE10</strong></p>

            <div class="auth-tabs">
                <a href="<?= url('register.php' . $query) ?>" class="active">SIGN UP</a>
                <a href="<?= url('login.php' . $query) ?>">SIGN IN</a>
            </div>

            <form method="post" novalidate>
                <?= csrf_field() ?>

                <div class="field">
                    <label for="full_name">FULL NAME_</label>
                    <input type="text" id="full_name" name="full_name" value="<?= old('full_name') ?>" maxlength="100" required>
                    <?php if (isset($errors['full_name'])): ?><p class="error-text"><?= e($errors['full_name']) ?></p><?php endif; ?>
                </div>

                <div class="field">
                    <label for="email">EMAIL ADDRESS_</label>
                    <input type="email" id="email" name="email" value="<?= old('email') ?>" required>
                    <?php if (isset($errors['email'])): ?><p class="error-text"><?= e($errors['email']) ?></p><?php endif; ?>
                </div>

                <div class="field">
                    <label for="phone">PHONE NUMBER_</label>
                    <input type="text" id="phone" name="phone" value="<?= old('phone') ?>" maxlength="20" placeholder="e.g. 0917 123 4567" required>
                    <?php if (isset($errors['phone'])): ?><p class="error-text"><?= e($errors['phone']) ?></p><?php endif; ?>
                </div>

                <div class="field">
                    <label for="address">ADDRESS_</label>
                    <textarea id="address" name="address" maxlength="255" placeholder="HOUSE NO., STREET, CITY" required><?= old('address') ?></textarea>
                    <?php if (isset($errors['address'])): ?><p class="error-text"><?= e($errors['address']) ?></p><?php endif; ?>
                </div>

                <div class="field">
                    <label for="password">PASSWORD_</label>
                    <input type="password" id="password" name="password" minlength="8" required>
                    <p class="hint">At least 8 characters.</p>
                    <?php if (isset($errors['password'])): ?><p class="error-text"><?= e($errors['password']) ?></p><?php endif; ?>
                </div>

                <div class="field">
                    <label for="confirm">CONFIRM PASSWORD_</label>
                    <input type="password" id="confirm" name="confirm" required>
                    <?php if (isset($errors['confirm'])): ?><p class="error-text"><?= e($errors['confirm']) ?></p><?php endif; ?>
                </div>

                <button type="submit" class="btn btn-pink btn-block">CREATE ACCOUNT →</button>
            </form>

            <p class="auth-switch">Already have an account? <a href="<?= url('login.php' . $query) ?>">Sign in</a></p>
        </div>
    </section>

<?php include __DIR__ . '/includes/footer.php'; ?>
