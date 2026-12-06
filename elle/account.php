<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$user          = current_user();
$profileErrors = [];
$passwordErrors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    /* ---------- update profile ---------- */
    if (($_POST['action'] ?? '') === 'profile') {
        $name    = trim($_POST['full_name'] ?? '');
        $email   = strtolower(trim($_POST['email'] ?? ''));
        $phone   = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');

        if ($name === '' || mb_strlen($name) > 100) {
            $profileErrors['full_name'] = 'Please enter your full name.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $profileErrors['email'] = 'Please enter a valid email address.';
        }
        if ($phone !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) {
            $profileErrors['phone'] = 'Phone may only contain digits, spaces, + - ( ).';
        }
        if (mb_strlen($address) > 255) {
            $profileErrors['address'] = 'Address is too long (max 255 characters).';
        }

        if (!$profileErrors) {
            $dup = db()->prepare('SELECT id FROM users WHERE email = ? AND id <> ?');
            $dup->execute([$email, $user['id']]);
            if ($dup->fetch()) {
                $profileErrors['email'] = 'That email belongs to another account.';
            }
        }

        if (!$profileErrors) {
            $update = db()->prepare(
                'UPDATE users SET full_name = ?, email = ?, phone = ?, address = ? WHERE id = ?'
            );
            $update->execute([$name, $email, $phone ?: null, $address ?: null, $user['id']]);

            flash('success', 'Your information has been updated.');
            redirect('account.php');
        }
    }

    /* ---------- change password ---------- */
    if (($_POST['action'] ?? '') === 'password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        $stmt = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->execute([$user['id']]);
        $hash = (string) $stmt->fetchColumn();

        if (!password_verify($current, $hash)) {
            $passwordErrors['current_password'] = 'Current password is incorrect.';
        }
        if (strlen($new) < 8) {
            $passwordErrors['new_password'] = 'New password must be at least 8 characters.';
        }
        if ($new !== $confirm) {
            $passwordErrors['confirm_password'] = 'Passwords do not match.';
        }

        if (!$passwordErrors) {
            $update = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $update->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);

            session_regenerate_id(true);
            flash('success', 'Password changed.');
            redirect('account.php');
        }
    }
}

// Show what was typed if the profile form failed, otherwise the saved values
$form = [
    'full_name' => $_POST['full_name'] ?? $user['full_name'],
    'email'     => $_POST['email'] ?? $user['email'],
    'phone'     => $_POST['phone'] ?? ($user['phone'] ?? ''),
    'address'   => $_POST['address'] ?? ($user['address'] ?? ''),
];

$pageTitle = 'My Account | ÉLLE®';
include __DIR__ . '/includes/header.php';
?>

    <section class="account-page">
        <p class="label">ÉLLE / MY ACCOUNT</p>
        <h1>HELLO, <span><?= e(strtoupper(explode(' ', $user['full_name'])[0])) ?>.</span></h1>

        <div class="account-grid">

            <!-- PROFILE -->
            <div class="panel">
                <h2>MY INFORMATION</h2>

                <form method="post" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="profile">

                    <div class="field">
                        <label for="full_name">FULL NAME_</label>
                        <input type="text" id="full_name" name="full_name" value="<?= e($form['full_name']) ?>" maxlength="100" required>
                        <?php if (isset($profileErrors['full_name'])): ?><p class="error-text"><?= e($profileErrors['full_name']) ?></p><?php endif; ?>
                    </div>

                    <div class="field">
                        <label for="email">EMAIL ADDRESS_</label>
                        <input type="email" id="email" name="email" value="<?= e($form['email']) ?>" required>
                        <?php if (isset($profileErrors['email'])): ?><p class="error-text"><?= e($profileErrors['email']) ?></p><?php endif; ?>
                    </div>

                    <div class="field">
                        <label for="phone">PHONE_</label>
                        <input type="text" id="phone" name="phone" value="<?= e($form['phone']) ?>" maxlength="20">
                        <?php if (isset($profileErrors['phone'])): ?><p class="error-text"><?= e($profileErrors['phone']) ?></p><?php endif; ?>
                    </div>

                    <div class="field">
                        <label for="address">ADDRESS_</label>
                        <textarea id="address" name="address" maxlength="255"><?= e($form['address']) ?></textarea>
                        <?php if (isset($profileErrors['address'])): ?><p class="error-text"><?= e($profileErrors['address']) ?></p><?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-pink">SAVE CHANGES →</button>
                </form>

                <p style="margin-top:20px;"><a class="btn btn-small btn-light" href="<?= url('orders.php') ?>">MY ORDERS →</a></p>

                <p class="meta">
                    ROLE: <?= e(strtoupper($user['role'])) ?> / MEMBER SINCE <?= e(date('M d, Y', strtotime($user['created_at']))) ?>
                </p>
            </div>

            <!-- PASSWORD -->
            <div class="panel">
                <h2>CHANGE PASSWORD</h2>

                <form method="post" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="password">

                    <div class="field">
                        <label for="current_password">CURRENT PASSWORD_</label>
                        <input type="password" id="current_password" name="current_password" required>
                        <?php if (isset($passwordErrors['current_password'])): ?><p class="error-text"><?= e($passwordErrors['current_password']) ?></p><?php endif; ?>
                    </div>

                    <div class="field">
                        <label for="new_password">NEW PASSWORD_</label>
                        <input type="password" id="new_password" name="new_password" minlength="8" required>
                        <?php if (isset($passwordErrors['new_password'])): ?><p class="error-text"><?= e($passwordErrors['new_password']) ?></p><?php endif; ?>
                    </div>

                    <div class="field">
                        <label for="confirm_password">CONFIRM NEW PASSWORD_</label>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                        <?php if (isset($passwordErrors['confirm_password'])): ?><p class="error-text"><?= e($passwordErrors['confirm_password']) ?></p><?php endif; ?>
                    </div>

                    <button type="submit" class="btn">UPDATE PASSWORD →</button>
                </form>
            </div>

        </div>
    </section>

<?php include __DIR__ . '/includes/footer.php'; ?>
