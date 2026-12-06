<?php
require_once __DIR__ . '/includes/functions.php';

if (current_user()) {
    redirect('account.php');
}

$error = '';
$next  = ($_GET['next'] ?? '') === 'checkout' ? 'checkout' : '';   // only allow this one value
$query = $next ? '?next=checkout' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $email    = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    $stmt = db()->prepare('SELECT id, password_hash, role FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $found = $stmt->fetch();

    if ($found && password_verify($password, $found['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $found['id'];

        flash('success', 'Signed in. Welcome back!');
        if ($next === 'checkout') {
            redirect('checkout.php');
        }
        redirect($found['role'] === 'admin' ? 'admin/index.php' : 'account.php');
    }

    // same message for wrong email or wrong password (don't reveal which accounts exist)
    $error = 'Incorrect email or password.';
}

$pageTitle = 'Sign In | ÉLLE®';
include __DIR__ . '/includes/header.php';
?>

    <section class="auth-page">
        <div class="auth-box">
            <p class="label">ÉLLE / MEMBERS ONLY</p>
            <h1>WELCOME <span>BACK.</span></h1>
            <p class="intro"><?= $next ? 'Please sign in or sign up to check out. Your bag will be waiting.' : 'Sign in to manage your ÉLLE account.' ?></p>

            <div class="auth-tabs">
                <a href="<?= url('register.php' . $query) ?>">SIGN UP</a>
                <a href="<?= url('login.php' . $query) ?>" class="active">SIGN IN</a>
            </div>

            <form method="post" novalidate>
                <?= csrf_field() ?>

                <?php if ($error): ?><p class="error-text" style="margin-bottom:18px;"><?= e($error) ?></p><?php endif; ?>

                <div class="field">
                    <label for="email">EMAIL ADDRESS_</label>
                    <input type="email" id="email" name="email" value="<?= old('email') ?>" required>
                </div>

                <div class="field">
                    <label for="password">PASSWORD_</label>
                    <input type="password" id="password" name="password" required>
                </div>

                <button type="submit" class="btn btn-pink btn-block">SIGN IN →</button>
            </form>

            <p class="auth-switch">New here? <a href="<?= url('register.php' . $query) ?>">Create an account</a></p>
        </div>
    </section>

<?php include __DIR__ . '/includes/footer.php'; ?>
