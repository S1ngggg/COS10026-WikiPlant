<?php
/** Securely ends an authenticated user or administrator session. */
require_once __DIR__ . '/includes/session.php';

if (
    $_SERVER['REQUEST_METHOD'] !== 'POST' ||
    !csrfTokenMatches($_POST['csrf_token'] ?? null)
) {
    renderSiteStatusPage(403, 'Logout request unavailable', 'Please use the Logout button in your account menu.');
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 42000,
        'path' => $params['path'],
        'domain' => $params['domain'],
        'secure' => $params['secure'],
        'httponly' => $params['httponly'],
        'samesite' => 'Lax',
    ]);
}
session_destroy();
header('Location: index.php');
exit;
