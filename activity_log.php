<?php
/** Displays recorded administrator activities. */
require_once __DIR__ . '/includes/session.php';

// Admin authentication.
if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/includes/db_connect.inc';

$adminId = filter_var(
    $_SESSION['admin_id'],
    FILTER_VALIDATE_INT
);

if ($adminId === false || $adminId < 1) {
    unset($_SESSION['admin_id'], $_SESSION['username']);
    header('Location: login.php');
    exit;
}

function activity_log_escape($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// Bind a variable number of parameters safely.
function activity_log_bind(
    mysqli_stmt $stmt,
    string $types,
    array &$params
): void {
    $arguments = [$types];

    foreach ($params as $key => &$value) {
        $arguments[] = &$value;
    }

    unset($value);

    if (!call_user_func_array(
        'mysqli_stmt_bind_param',
        array_merge([$stmt], $arguments)
    )) {
        throw new RuntimeException('Unable to bind query parameters.');
    }
}

$adminUsername = 'Administrator';
$records = [];
$totalRecords = 0;
$perPage = 20;
$currentPage = 1;
$totalPages = 1;
$errorMessage = '';

$actionFilter = $_GET['action'] ?? '';
$searchInput = $_GET['search'] ?? '';
$pageInput = $_GET['page'] ?? '1';

if (!is_string($actionFilter)) {
    $actionFilter = '';
}

if (!is_string($searchInput)) {
    $searchInput = '';
}

if (!is_string($pageInput)) {
    $pageInput = '1';
}

$allowedActions = ['CREATE', 'UPDATE', 'DELETE', 'APPROVE', 'REJECT', 'STATUS_UPDATE', 'LOGIN', 'LOGOUT'];

if (
    $actionFilter !== ''
    && !in_array($actionFilter, $allowedActions, true)
) {
    $actionFilter = '';
}

$searchTerm = trim($searchInput);

if (strlen($searchTerm) > 100) {
    $searchTerm = substr($searchTerm, 0, 100);
}

$pageNumber = filter_var($pageInput, FILTER_VALIDATE_INT);

if ($pageNumber !== false && $pageNumber > 0) {
    $currentPage = $pageNumber;
}

try {
    // Verify that the logged-in administrator still exists.
    $adminStmt = mysqli_prepare(
        $conn,
        'SELECT username FROM `admin` WHERE admin_id = ? LIMIT 1'
    );

    if (!$adminStmt) {
        throw new RuntimeException('Unable to prepare administrator verification.');
    }

    mysqli_stmt_bind_param($adminStmt, 'i', $adminId);

    if (!mysqli_stmt_execute($adminStmt)) {
        mysqli_stmt_close($adminStmt);
        throw new RuntimeException('Unable to verify administrator.');
    }

    mysqli_stmt_bind_result($adminStmt, $verifiedUsername);
    $adminExists = mysqli_stmt_fetch($adminStmt);

    mysqli_stmt_close($adminStmt);

    if (!$adminExists) {
        unset($_SESSION['admin_id'], $_SESSION['username']);
        header('Location: login.php');
        exit;
    }

    $adminUsername = (string) $verifiedUsername;
    $_SESSION['username'] = $adminUsername;

    // Build the filter conditions.
    $conditions = [];
    $params = [];
    $types = '';

    if ($actionFilter !== '') {
        $conditions[] = 'l.action = ?';
        $types .= 's';
        $params[] = $actionFilter;
    }

    if ($searchTerm !== '') {
        $conditions[] = '(
            l.description LIKE ?
            OR l.admin_username LIKE ?
            OR l.module LIKE ?
            OR l.target_type LIKE ?
            OR CAST(l.target_id AS CHAR) LIKE ?
        )';

        $types .= 'sssss';

        $searchValue = '%' . $searchTerm . '%';

        for ($i = 0; $i < 5; $i++) {
            $params[] = $searchValue;
        }
    }

    $whereSql = $conditions
        ? ' WHERE ' . implode(' AND ', $conditions)
        : '';

    // Count matching records.
    $countSql = '
        SELECT COUNT(*)
        FROM `admin_activity_log` l
        ' . $whereSql;

    $countStmt = mysqli_prepare($conn, $countSql);

    if (!$countStmt) {
        throw new RuntimeException('Unable to prepare activity count query.');
    }

    if ($types !== '') {
        activity_log_bind($countStmt, $types, $params);
    }

    if (!mysqli_stmt_execute($countStmt)) {
        mysqli_stmt_close($countStmt);
        throw new RuntimeException('Unable to count activity records.');
    }

    mysqli_stmt_bind_result($countStmt, $totalRecords);
    mysqli_stmt_fetch($countStmt);
    mysqli_stmt_close($countStmt);

    $totalRecords = (int) $totalRecords;
    $totalPages = max(1, (int) ceil($totalRecords / $perPage));
    $currentPage = min($currentPage, $totalPages);
    $offset = ($currentPage - 1) * $perPage;

    // Retrieve the current page of activity records.
    $querySql = '
        SELECT
            l.log_id,
            l.admin_id,
            l.admin_username,
            l.module,
            l.action,
            l.target_type,
            l.target_id,
            l.description,
            l.created_at
        FROM `admin_activity_log` l
        ' . $whereSql . '
        ORDER BY l.created_at DESC, l.log_id DESC
        LIMIT ? OFFSET ?
    ';

    $queryStmt = mysqli_prepare($conn, $querySql);

    if (!$queryStmt) {
        throw new RuntimeException('Unable to prepare activity query.');
    }

    $queryTypes = $types . 'ii';
    $queryParams = $params;
    $queryParams[] = $perPage;
    $queryParams[] = $offset;

    activity_log_bind($queryStmt, $queryTypes, $queryParams);

    if (!mysqli_stmt_execute($queryStmt)) {
        mysqli_stmt_close($queryStmt);
        throw new RuntimeException('Unable to retrieve activity records.');
    }

    mysqli_stmt_bind_result(
        $queryStmt,
        $logId,
        $recordAdminId,
        $recordUsername,
        $module,
        $action,
        $targetType,
        $targetId,
        $description,
        $createdAt
    );

    while (mysqli_stmt_fetch($queryStmt)) {
        $records[] = [
            'log_id' => $logId,
            'admin_id' => $recordAdminId,
            'admin_username' => $recordUsername,
            'module' => $module,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'description' => $description,
            'created_at' => $createdAt
        ];
    }

    mysqli_stmt_close($queryStmt);

} catch (Throwable $exception) {
    error_log(
        'Activity log page error: ' . $exception->getMessage()
    );

    http_response_code(500);
    $errorMessage = 'Unable to load activity records. Please try again.';
}

$pageTitle = 'Activity Log - WikiPlant';
$cssVersion = 'activity-log-20261123';

function activity_log_query_url(
    int $page,
    string $action,
    string $search
): string {
    return '?' . http_build_query([
        'page' => $page,
        'action' => $action,
        'search' => $search
    ]);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Review administrative activities recorded by WikiPlant.">
    <meta name="author" content="WikiPlant Project Team">
    <title><?= activity_log_escape($pageTitle) ?></title>
    <link rel="stylesheet" href="css/style.css?v=<?= urlencode($cssVersion) ?>">
    <meta name="keywords" content="WikiPlant, plants, biodiversity, activity log">
</head>

<body class="admin-page admin-activity-log-page">

<div class="admin-shell">

    <?php
    $adminSidebarActive = 'activity-log';
    $adminSidebarMode = 'records';
    require __DIR__ . '/includes/admin_sidebar.inc';
    ?>

    <main class="admin-workspace">

        <header class="admin-table-header">
            <div>
                <p class="admin-eyebrow">WIKIPLANT ADMINISTRATION</p>
                <h1>Activity Log</h1>
                <p class="admin-record-count">
                    <?= $totalRecords ?> activity records
                </p>
            </div>

            <a class="admin-site-link" href="admin.php">
                Back to Dashboard
            </a>
        </header>

        <section class="admin-table-card">

            <div class="admin-records-heading">
                <h2>Admin Activity History</h2>
                <p>
                    Review administrative activities across the WikiPlant system.
                </p>
            </div>

            <form method="get" action="activity_log.php" class="admin-activity-filters">

                <label for="action-filter">Action</label>

                <select name="action" id="action-filter">
                    <option value="">All Actions</option>

                    <?php foreach ($allowedActions as $option): ?>
                        <option
                            value="<?= activity_log_escape($option) ?>"
                            <?= $actionFilter === $option ? 'selected' : '' ?>
                        >
                            <?= activity_log_escape($option) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="activity-search">Activity Details</label>

                <input
                    type="search"
                    id="activity-search"
                    name="search"
                    maxlength="100"
                    value="<?= activity_log_escape($searchTerm) ?>"
                    placeholder="Search admin, module, action or details"
                >

                <button type="submit">Apply Filters</button>

                <a href="activity_log.php">Reset</a>

            </form>

            <?php if ($errorMessage !== ''): ?>

                <p class="admin-message" role="alert">
                    <?= activity_log_escape($errorMessage) ?>
                </p>

            <?php else: ?>

                <div class="admin-table-scroll">

                    <table class="admin-data-table">
                        <thead>
                            <tr>
                                <th>Log ID</th>
                                <th>Admin</th>
                                <th>Module</th>
                                <th>Action</th>
                                <th>Target Type</th>
                                <th>Target ID</th>
                                <th>Description</th>
                                <th>Date &amp; Time</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (!$records): ?>

                                <tr>
                                    <td colspan="8">No activity records found.</td>
                                </tr>

                            <?php else: ?>

                                <?php foreach ($records as $record): ?>
                                    <tr>
                                        <td><?= (int) $record['log_id'] ?></td>

                                        <td>
                                            <?= activity_log_escape(
                                                $record['admin_username'] ?? 'Unknown Admin'
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= activity_log_escape($record['module']) ?>
                                        </td>

                                        <td>
                                            <?= activity_log_escape($record['action']) ?>
                                        </td>

                                        <td>
                                            <?= activity_log_escape(
                                                $record['target_type'] ?? 'N/A'
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= $record['target_id'] === null
                                                ? 'N/A'
                                                : (int) $record['target_id'] ?>
                                        </td>

                                        <td>
                                            <?= activity_log_escape($record['description']) ?>
                                        </td>

                                        <td>
                                            <?= activity_log_escape($record['created_at']) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>
                    </table>

                </div>

                <div class="admin-pagination">

                    <span>
                        Page <?= $currentPage ?> of <?= $totalPages ?>
                    </span>

                    <?php if ($currentPage > 1): ?>
                        <a href="<?= activity_log_escape(
                            activity_log_query_url(
                                $currentPage - 1,
                                $actionFilter,
                                $searchTerm
                            )
                        ) ?>">
                            Previous
                        </a>
                    <?php endif; ?>

                    <?php if ($currentPage < $totalPages): ?>
                        <a href="<?= activity_log_escape(
                            activity_log_query_url(
                                $currentPage + 1,
                                $actionFilter,
                                $searchTerm
                            )
                        ) ?>">
                            Next
                        </a>
                    <?php endif; ?>

                </div>

            <?php endif; ?>

        </section>

    </main>

</div>

</body>
</html>
