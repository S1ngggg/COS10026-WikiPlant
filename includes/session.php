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
