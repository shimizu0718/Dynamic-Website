<?php
require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

csrf_check();

$email = trim($_POST['email'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    flash('error', 'Please enter a valid email address.');
} else {
    $stmt = db()->prepare('INSERT IGNORE INTO subscribers (email) VALUES (?)');
    $stmt->execute([$email]);
    flash('success', 'You are in! Use code ELLE10 for 10% off your first purchase.');
}

redirect('index.php');
