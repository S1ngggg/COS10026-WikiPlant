<?php
// Load before any page output so the account menu works throughout the site.
require_once __DIR__ . '/csrf.inc.php';
require_once __DIR__ . '/status_page.inc.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
}
ensureCsrfToken();
