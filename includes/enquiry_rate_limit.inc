<?php
/**
 * File: includes\enquiry_rate_limit.inc
 * Description: Manages enquiry rate limiting and visitor access restrictions.
 */

// Generate a consistent hash for the visitor IP.
// Only the hash is stored in the database.
function getEnquiryIpHash(): string
{
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    return hash('sha256', $ipAddress);
}

// Check whether this visitor is currently blocked.
function isEnquiryBlocked(mysqli $conn, string $ipHash): bool
{
    $sql = "SELECT
                blocked_until IS NOT NULL
                AND blocked_until > NOW()
            FROM enquiry_rate_limit
            WHERE ip_hash = ?";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        throw new RuntimeException('Unable to check enquiry rate limit.');
    }

    mysqli_stmt_bind_param($stmt, 's', $ipHash);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $isBlocked);

    $found = mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);

    return $found && (bool)$isBlocked;
}

// Record one valid enquiry submission.
// Maximum: 5 submissions per 10 minutes.
// The 6th submission triggers a 10-minute block.
function recordEnquirySubmission(mysqli $conn, string $ipHash): bool
{
    mysqli_begin_transaction($conn);

    try {
        // Ensure that a rate-limit record exists.
        $insertSql = "INSERT INTO enquiry_rate_limit
            (ip_hash, window_started_at, attempt_count)
            VALUES (?, NOW(), 0)
            ON DUPLICATE KEY UPDATE ip_hash = VALUES(ip_hash)";

        $insertStmt = mysqli_prepare($conn, $insertSql);

        if (!$insertStmt) {
            throw new RuntimeException('Unable to initialise rate limit.');
        }

        mysqli_stmt_bind_param($insertStmt, 's', $ipHash);
        mysqli_stmt_execute($insertStmt);
        mysqli_stmt_close($insertStmt);

        // Lock this visitor's record during the update.
        $selectSql = "SELECT
                attempt_count,
                blocked_until IS NOT NULL
                    AND blocked_until > NOW() AS is_blocked,
                window_started_at <=
                    DATE_SUB(NOW(), INTERVAL 10 MINUTE) AS window_expired
            FROM enquiry_rate_limit
            WHERE ip_hash = ?
            FOR UPDATE";

        $selectStmt = mysqli_prepare($conn, $selectSql);

        if (!$selectStmt) {
            throw new RuntimeException('Unable to read rate limit.');
        }

        mysqli_stmt_bind_param($selectStmt, 's', $ipHash);
        mysqli_stmt_execute($selectStmt);
        mysqli_stmt_bind_result(
            $selectStmt,
            $attemptCount,
            $isBlocked,
            $windowExpired
        );

        if (!mysqli_stmt_fetch($selectStmt)) {
            mysqli_stmt_close($selectStmt);
            throw new RuntimeException('Rate-limit record not found.');
        }

        mysqli_stmt_close($selectStmt);

        if ($isBlocked) {
            mysqli_commit($conn);
            return false;
        }

        if ($windowExpired) {
            $updateSql = "UPDATE enquiry_rate_limit
                SET window_started_at = NOW(),
                    attempt_count = 1,
                    blocked_until = NULL
                WHERE ip_hash = ?";
        } elseif ($attemptCount >= 5) {
            $updateSql = "UPDATE enquiry_rate_limit
                SET blocked_until = DATE_ADD(NOW(), INTERVAL 10 MINUTE)
                WHERE ip_hash = ?";

            $updateStmt = mysqli_prepare($conn, $updateSql);

            if (!$updateStmt) {
                throw new RuntimeException('Unable to apply enquiry block.');
            }

            mysqli_stmt_bind_param($updateStmt, 's', $ipHash);
            mysqli_stmt_execute($updateStmt);
            mysqli_stmt_close($updateStmt);

            mysqli_commit($conn);
            return false;
        } else {
            $updateSql = "UPDATE enquiry_rate_limit
                SET attempt_count = attempt_count + 1
                WHERE ip_hash = ?";
        }

        $updateStmt = mysqli_prepare($conn, $updateSql);

        if (!$updateStmt) {
            throw new RuntimeException('Unable to update enquiry rate limit.');
        }

        mysqli_stmt_bind_param($updateStmt, 's', $ipHash);
        mysqli_stmt_execute($updateStmt);
        mysqli_stmt_close($updateStmt);

        mysqli_commit($conn);
        return true;

    } catch (Throwable $e) {
        mysqli_rollback($conn);
        throw $e;
    }
}
function renderEnquiryBlockedPage(): void
{
    http_response_code(429);
    header('Cache-Control: no-store');

    $pageTitle = 'Temporary Website Restriction - WikiPlant';
    $bodyClass = 'contribution-page account-page account-enquiry';
    $cssVersion = 'account-paper-1';

    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="description" content="Information about temporary enquiry submission restrictions.">
        <meta name="author" content="WikiPlant Project Team">
        <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
        <link rel="stylesheet" href="css/style.css?v=<?= urlencode($cssVersion) ?>">
        <meta name="keywords" content="WikiPlant, plants, biodiversity, enquiry rate limit">
</head>

    <body class="<?= htmlspecialchars($bodyClass, ENT_QUOTES, 'UTF-8') ?> rate-limit-page">

        <?php include __DIR__ . '/header.inc'; ?>

        <main class="page_main contribution-main account-main rate-limit-main" id="main-content">
            <section class="rate-limit-card" aria-labelledby="rate-limit-title">
                <div class="rate-limit-icon" aria-hidden="true">
                    <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.25">
                        <circle cx="24" cy="24" r="18"></circle>
                        <path d="M24 14v11l7 4"></path>
                    </svg>
                </div>

                <p class="rate-limit-eyebrow">Temporary website restriction</p>
                <h1 id="rate-limit-title">Website access is temporarily restricted.</h1>

                <p class="rate-limit-message">
                    To protect WikiPlant from repeated valid enquiry submissions, access from this network is temporarily restricted.
                </p>

                <div class="rate-limit-wait" role="status">
                    <strong>Please try again in 10 minutes.</strong>
                    <span>Your previous valid enquiries have not been lost.</span>
                </div>

                <p class="rate-limit-help">
                    Normal website access will resume automatically when the restriction expires.
                </p>

                <div class="rate-limit-actions">
                    <a href="index.php" class="btn btn-reset">Try Again</a>
                </div>
            </section>
        </main>

        <?php include __DIR__ . '/footer.inc'; ?>

    </body>
    </html>
    <?php
}
