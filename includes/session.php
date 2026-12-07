<?php
/**
 * File: includes\session.php
 * Description: Initialises sessions and shared website security controls.
 */
// Load before any page output so the account menu works throughout the site.
require_once __DIR__ . '/csrf.inc';
require_once __DIR__ . '/status_page.inc';

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
}
ensureCsrfToken();

/** Invalidates a member session immediately when an administrator has removed that account. */
function requireActiveMemberSession(): void
{
    $userId = $_SESSION['user_id'] ?? null;
    if (!is_int($userId) && !ctype_digit((string) $userId)) {
        return;
    }

    $check = null;
    $stmt = null;
    try {
        require __DIR__ . '/db_config.inc';
        $check = mysqli_connect($db_host, $db_user, $db_pass, $db_name);
        if (!$check) throw new RuntimeException('Member-session database check failed.');
        $stmt = mysqli_prepare($check, 'SELECT 1 FROM `user` WHERE user_id = ? LIMIT 1');
        if (!$stmt) throw new RuntimeException('Member-session query could not be prepared.');
        $id = (int) $userId;
        if (!mysqli_stmt_bind_param($stmt, 'i', $id)) throw new RuntimeException('Member-session parameter binding failed.');
        if (!mysqli_stmt_execute($stmt)) throw new RuntimeException('Member-session query failed.');
        $result = mysqli_stmt_get_result($stmt);
        if ($result === false) throw new RuntimeException('Member-session result retrieval failed.');
        $exists = mysqli_num_rows($result) === 1;
        mysqli_free_result($result);
    } catch (Throwable $exception) {
        error_log('Member session validation failed: ' . $exception->getMessage());
        renderSiteStatusPage(503, 'Account verification unavailable', 'Please try again later.', 'index.php', 'Back to Home');
    } finally {
        if ($stmt instanceof mysqli_stmt) mysqli_stmt_close($stmt);
        if ($check instanceof mysqli) mysqli_close($check);
    }
    if (!$exists) {
        unset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['profile_picture']);
        session_regenerate_id(true);
        header('Location: login.php');
        exit;
    }
}

/** Returns a validated local profile picture path or the default avatar. */
function normalizeProfilePicturePath(mixed $value): string
{
    if (
        is_string($value)
        && preg_match('#\Aimages/(?:profiles/[a-f0-9]{32}\.(?:jpg|png|webp)|default-avatar\.svg)\z#', $value) === 1
    ) {
        return $value;
    }

    return 'images/default-avatar.svg';
}

/** Checks whether the given path points to an existing uploaded custom avatar. */
function isCustomProfilePicturePath(mixed $value): bool
{
    return is_string($value)
        && preg_match('#\Aimages/profiles/[a-f0-9]{32}\.(?:jpg|png|webp)\z#', $value) === 1
        && is_file(__DIR__ . '/../' . $value);
}

// Enforce temporary access restrictions before page processing.
require_once __DIR__ . '/site_access_guard.inc';
enforceSiteAccessLimit();
