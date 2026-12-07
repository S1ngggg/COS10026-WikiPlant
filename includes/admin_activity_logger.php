<?php

/**
 * Record an administrator activity.
 *
 * The caller is responsible for transaction handling.
 * This function does not commit or roll back transactions.
 *
 * @throws RuntimeException If validation or insertion fails.
 */
function admin_log_activity(
    mysqli $conn,
    int $adminId,
    string $adminUsername,
    string $module,
    string $action,
    ?string $targetType,
    ?int $targetId,
    string $description
): bool {

    $length = static fn (string $value): int => mb_strlen($value, 'UTF-8');

    $adminUsername = trim($adminUsername);
    $module = trim($module);
    $action = trim($action);
    $description = trim($description);

    if (
        $adminId < 1 ||
        $adminUsername === '' ||
        $length($adminUsername) > 50 ||
        $module === '' ||
        $length($module) > 40 ||
        $action === '' ||
        $length($action) > 40 ||
        $description === '' ||
        $length($description) > 255
    ) {
        throw new RuntimeException('Invalid activity log data.');
    }

    if (
        $targetType !== null &&
        (
            trim($targetType) === '' ||
            $length(trim($targetType)) > 40
        )
    ) {
        throw new RuntimeException('Invalid activity target type.');
    }

    if ($targetId !== null && $targetId < 1) {
        throw new RuntimeException('Invalid activity target ID.');
    }

    $sql = '
        INSERT INTO admin_activity_log (
            admin_id,
            admin_username,
            module,
            action,
            target_type,
            target_id,
            description
        )
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ';

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        throw new RuntimeException(
            'Unable to prepare activity log insertion.'
        );
    }

    mysqli_stmt_bind_param(
        $stmt,
        'issssis',
        $adminId,
        $adminUsername,
        $module,
        $action,
        $targetType,
        $targetId,
        $description
    );

    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);

        throw new RuntimeException(
            'Unable to write administrator activity log.'
        );
    }

    mysqli_stmt_close($stmt);

    return true;
}
