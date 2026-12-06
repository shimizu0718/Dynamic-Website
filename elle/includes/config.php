<?php
/**
 * ÉLLE® — configuration
 * Change the DB_* values to match your MySQL / XAMPP setup.
 */

const DB_HOST = 'localhost';
const DB_NAME = 'elle_db';
const DB_USER = 'root';
const DB_PASS = '';

// Inquiries submitted on the Contact page are emailed here (and always saved in the database).
const INQUIRY_EMAIL = 'hello@ellefashion.com';

const SITE_NAME = 'ÉLLE®';

// Base URL of the project folder (auto-detected, e.g. "/elle").
$docRoot = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
$appRoot = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
define('BASE_URL', rtrim(str_replace($docRoot, '', $appRoot), '/'));

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
