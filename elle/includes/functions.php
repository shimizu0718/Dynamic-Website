<?php
require_once __DIR__ . '/db.php';

/* ---------- helpers ---------- */

/** Escape output for HTML. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Build a URL relative to the project root. */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

/** URL of a CSS/JS file with a version number, so browsers never show an old cached copy. */
function asset(string $path): string
{
    $file = __DIR__ . '/../' . ltrim($path, '/');
    return url($path) . '?v=' . (is_file($file) ? filemtime($file) : time());
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/** Keep the value the visitor typed after a failed submit. */
function old(string $key, string $default = ''): string
{
    return e($_POST[$key] ?? $default);
}

function money($amount): string
{
    return '₱' . number_format((float) $amount);
}

/** Price with centavos, used for order totals (e.g. ₱2,699.10). */
function money_full($amount): string
{
    return '₱' . number_format((float) $amount, 2);
}

/** Payment methods customers can choose at checkout. */
function payment_methods(): array
{
    return [
        'cod'   => ['Cash on Delivery', 'Pay in cash when your order arrives.'],
        'gcash' => ['GCash',            'Pay with GCash. Instructions are shown after you order.'],
        'maya'  => ['Maya',             'Pay with Maya. Instructions are shown after you order.'],
        'bank'  => ['Bank Transfer',    'Pay by bank transfer. Details are shown after you order.'],
    ];
}

/** Order statuses the admin can set. */
function order_statuses(): array
{
    return ['pending', 'confirmed', 'shipped', 'delivered', 'cancelled'];
}

/* ---------- flash messages ---------- */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $message];
}

function pull_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/* ---------- CSRF protection ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        exit('Your session expired. Please go back, refresh the page and try again.');
    }
}

/* ---------- authentication ---------- */

/** Current logged-in user (fresh from the database) or null. */
function current_user(): ?array
{
    static $user = false;

    if ($user !== false) {
        return $user;
    }

    $user = null;

    if (!empty($_SESSION['user_id'])) {
        $stmt = db()->prepare(
            'SELECT id, full_name, email, phone, address, role, created_at
             FROM users WHERE id = ?'
        );
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch() ?: null;

        if ($user === null) {
            unset($_SESSION['user_id']); // account was removed by an admin
        }
    }

    return $user;
}

function is_admin(): bool
{
    $user = current_user();
    return $user !== null && $user['role'] === 'admin';
}

function require_login(): void
{
    if (current_user() === null) {
        flash('error', 'Please sign in first.');
        redirect('login.php');
    }
}

function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        exit('403 — Admins only.');
    }
}

/* ---------- editable website content ---------- */

/** Get a piece of editable text (table site_content). */
function content(string $key, string $default = ''): string
{
    static $all = null;

    if ($all === null) {
        $all = db()->query('SELECT content_key, content_value FROM site_content')
                   ->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    return $all[$key] ?? $default;
}

/** Same as content() but escaped and with line breaks turned into <br>. */
function content_html(string $key, string $default = ''): string
{
    return nl2br(e(content($key, $default)));
}
