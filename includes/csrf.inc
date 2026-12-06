<?php
/** Shared CSRF token helpers for every state-changing WikiPlant form. */

function ensureCsrfToken(): void
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

function csrfTokenMatches(mixed $submittedToken): bool
{
    $sessionToken = $_SESSION['csrf_token'] ?? null;

    return is_string($sessionToken)
        && is_string($submittedToken)
        && hash_equals($sessionToken, $submittedToken);
}
