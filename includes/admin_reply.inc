<?php
/** Validates administrator replies and saves them as one database transaction. */

function admin_reply_text_valid(string $text): bool
{
    // Count Unicode code points and reject invalid or invisible-only text.
    return preg_match('/\A.{1,1000}\z/us', $text) === 1
        && preg_match('/[^\s\p{Z}\p{Cc}\p{Cf}]/u', $text) === 1
        && preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $text) === 0;
}

/** Returns false for a missing parent; other failures trigger rollback. */
function admin_save_reply(mysqli $conn, string $recordType, int $recordId, int $adminId, string $replyText): bool
{
    $tables = [
        'enquiry' => ['enquiry', 'enquiry_id', 'enquiry_reply'],
        'comments' => ['comment', 'comment_id', 'comment_reply'],
    ];

    if (!isset($tables[$recordType])
        || $recordId < 1
        || $adminId < 1
        || !admin_reply_text_valid($replyText)) {
        throw new InvalidArgumentException('Invalid reply data.');
    }

    [$parentTable, $parentIdColumn, $replyTable] = $tables[$recordType];

    if (!mysqli_begin_transaction($conn)) {
        throw new RuntimeException('Unable to start reply transaction.');
    }

    try {
        // Lock the parent record until all changes have been saved.
        $parentStmt = mysqli_prepare(
            $conn,
            "SELECT `{$parentIdColumn}` FROM `{$parentTable}` WHERE `{$parentIdColumn}` = ? LIMIT 1 FOR UPDATE"
        );

        if (!$parentStmt) {
            throw new RuntimeException('Unable to prepare reply record check.');
        }

        try {
            if (!mysqli_stmt_bind_param($parentStmt, 'i', $recordId)
                || !mysqli_stmt_execute($parentStmt)
                || !mysqli_stmt_store_result($parentStmt)) {
                throw new RuntimeException('Unable to check reply record.');
            }

            $recordExists = mysqli_stmt_num_rows($parentStmt) === 1;
        } finally {
            mysqli_stmt_close($parentStmt);
        }

        if (!$recordExists) {
            if (!mysqli_rollback($conn)) {
                throw new RuntimeException('Unable to end reply transaction.');
            }
            return false;
        }

        $replyStmt = mysqli_prepare(
            $conn,
            "INSERT INTO `{$replyTable}` (`{$parentIdColumn}`, `admin_id`, `reply_text`) VALUES (?, ?, ?)"
        );

        if (!$replyStmt) {
            throw new RuntimeException('Unable to prepare reply storage.');
        }

        try {
            if (!mysqli_stmt_bind_param($replyStmt, 'iis', $recordId, $adminId, $replyText)
                || !mysqli_stmt_execute($replyStmt)
                || mysqli_stmt_affected_rows($replyStmt) !== 1) {
                throw new RuntimeException('Unable to save reply.');
            }
        } finally {
            mysqli_stmt_close($replyStmt);
        }

        if ($recordType === 'enquiry') {
            $statusStmt = mysqli_prepare(
                $conn,
                "UPDATE `enquiry` SET `status` = 'responded' WHERE `enquiry_id` = ?"
            );

            if (!$statusStmt) {
                throw new RuntimeException('Unable to prepare enquiry status update.');
            }

            try {
                if (!mysqli_stmt_bind_param($statusStmt, 'i', $recordId)
                    || !mysqli_stmt_execute($statusStmt)) {
                    throw new RuntimeException('Unable to update enquiry status.');
                }
            } finally {
                mysqli_stmt_close($statusStmt);
            }
        }

        if (!mysqli_commit($conn)) {
            throw new RuntimeException('Unable to commit reply transaction.');
        }

        return true;

    } catch (Throwable $exception) {
        try {
            if (!mysqli_rollback($conn)) {
                error_log('Reply transaction rollback failed.');
            }
        } catch (Throwable $rollbackError) {
            error_log('Reply rollback failed: ' . $rollbackError->getMessage());
        }

        throw $exception;
    }
}
