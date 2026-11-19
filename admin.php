
<?php
require_once __DIR__ . '/includes/session.php';

if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$pageTitle = 'Database Tables - WikiPlant';
$cssVersion = 'admin-table-3';

$tables = [
    'plant' => 'Plants',
    'user' => 'Users',
    'register' => 'Registrations',
    'contribute' => 'Contributions',
    'enquiry' => 'Enquiries',
    'admin' => 'Admins',
];

$tableInput = $_GET['table'] ?? 'plant';
$selectedTable = is_string($tableInput) ? $tableInput : '';

$pageInput = $_GET['page'] ?? '1';
$requestedPage = is_string($pageInput)
    ? filter_var($pageInput, FILTER_VALIDATE_INT)
    : false;

$perPage = 50;
$currentPage = is_int($requestedPage) && $requestedPage > 0
    ? $requestedPage
    : 1;

$columns = [];
$rows = [];
$totalRows = 0;
$totalPages = 1;
$adminError = '';

if (
    !array_key_exists($selectedTable, $tables)
    || $requestedPage === false
    || $requestedPage < 1
) {
    http_response_code(400);
    $adminError = 'The selected table or page is invalid.';
    $selectedTable = 'plant';
}

try {
    require_once __DIR__ . '/includes/db_connect.inc.php';

    $adminId = filter_var(
        $_SESSION['admin_id'],
        FILTER_VALIDATE_INT
    );

    if ($adminId === false || $adminId < 1) {
        unset($_SESSION['admin_id'], $_SESSION['username']);
        header('Location: login.php');
        exit;
    }

    $adminStmt = mysqli_prepare(
        $conn,
        'SELECT username FROM `admin` WHERE admin_id = ? LIMIT 1'
    );

    if (!$adminStmt) {
        throw new RuntimeException(
            'Unable to prepare admin account check: ' . mysqli_error($conn)
        );
    }

    mysqli_stmt_bind_param($adminStmt, 'i', $adminId);

    if (!mysqli_stmt_execute($adminStmt)) {
        throw new RuntimeException(
            'Unable to check admin account: ' . mysqli_stmt_error($adminStmt)
        );
    }

    mysqli_stmt_bind_result($adminStmt, $adminUsername);
    $adminExists = mysqli_stmt_fetch($adminStmt);
    mysqli_stmt_close($adminStmt);

    if (!$adminExists) {
        unset($_SESSION['admin_id'], $_SESSION['username']);
        header('Location: login.php');
        exit;
    }

    $_SESSION['username'] = $adminUsername;

    if ($adminError === '') {
        $countResult = mysqli_query(
            $conn,
            "SELECT COUNT(*) AS row_count FROM `$selectedTable`"
        );

        if (!$countResult) {
            throw new RuntimeException(
                'Unable to count admin table rows: ' . mysqli_error($conn)
            );
        }

        $count = mysqli_fetch_assoc($countResult);
        $totalRows = (int) $count['row_count'];

        mysqli_free_result($countResult);

        $totalPages = max(
            1,
            (int) ceil($totalRows / $perPage)
        );

        $currentPage = min($currentPage, $totalPages);
        $offset = ($currentPage - 1) * $perPage;

        $columnResult = mysqli_query(
            $conn,
            "SHOW COLUMNS FROM `$selectedTable`"
        );

        if (!$columnResult) {
            throw new RuntimeException(
                'Unable to load admin table columns: ' . mysqli_error($conn)
            );
        }

        $primaryKey = '';

        while ($column = mysqli_fetch_assoc($columnResult)) {
            if (strcasecmp($column['Field'], 'password') === 0) {
                continue;
            }

            $columns[] = $column['Field'];

            if ($column['Key'] === 'PRI') {
                $primaryKey = $column['Field'];
            }
        }

        mysqli_free_result($columnResult);

        if ($columns) {
            $quotedColumns = array_map(
                static function ($columnName) {
                    return '`' . str_replace('`', '``', $columnName) . '`';
                },
                $columns
            );

            $orderBy = $primaryKey !== ''
                ? ' ORDER BY `' . str_replace('`', '``', $primaryKey) . '` ASC'
                : '';

            $query = 'SELECT ' . implode(', ', $quotedColumns)
                . " FROM `$selectedTable`"
                . $orderBy
                . " LIMIT $perPage OFFSET $offset";

            $rowResult = mysqli_query($conn, $query);

            if (!$rowResult) {
                throw new RuntimeException(
                    'Unable to load admin table rows: ' . mysqli_error($conn)
                );
            }

            while ($row = mysqli_fetch_assoc($rowResult)) {
                $rows[] = $row;
            }

            mysqli_free_result($rowResult);
        }
    }

} catch (Throwable $exception) {
    error_log('Admin table view error: ' . $exception->getMessage());
    http_response_code(500);
    $adminError = 'The database table could not be loaded. Please try again.';
}

if (isset($conn) && $conn instanceof mysqli) {
    mysqli_close($conn);
}

function admin_escape($value): string
{
    if ($value === null) {
        return '<span class="admin-null">NULL</span>';
    }

    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

$adminUsername = (string) ($_SESSION['username'] ?? 'Admin');
$adminInitial = strtoupper(substr($adminUsername, 0, 1));
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>

    <link
        rel="stylesheet"
        href="css/style.css?v=<?= urlencode($cssVersion) ?>"
    >
</head>

<body class="admin-page">

<div class="admin-shell">

    <?php
$adminSidebarActive = $selectedTable;
$adminSidebarMode = 'database';
require 'includes/admin_sidebar.inc.php';
?>

    <main class="admin-workspace">

        <header class="admin-table-header">

            <div>
                <p class="admin-eyebrow">WIKIPLANT DATABASE</p>

                <h1 id="table-heading">
                    <?= htmlspecialchars($tables[$selectedTable], ENT_QUOTES, 'UTF-8') ?>
                </h1>

                <p class="admin-record-count">
                    <?= number_format($totalRows) ?> records
                </p>
            </div>

            <a class="admin-site-link" href="index.php">
                Back to WikiPlant
                <span aria-hidden="true">&rarr;</span>
            </a>

        </header>

        <?php if ($adminError !== ''): ?>

            <p class="admin-message" role="alert">
                <?= htmlspecialchars($adminError, ENT_QUOTES, 'UTF-8') ?>
            </p>

        <?php else: ?>

            <section class="admin-table-card" aria-labelledby="table-heading">

                <div class="admin-table-scroll">

                    <table class="admin-data-table">

                        <caption>
                            <?= htmlspecialchars($tables[$selectedTable], ENT_QUOTES, 'UTF-8') ?> records
                        </caption>

                        <thead>
                            <tr>
                                <?php foreach ($columns as $columnName): ?>
                                    <th scope="col">
                                        <?= htmlspecialchars($columnName, ENT_QUOTES, 'UTF-8') ?>
                                    </th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (!$rows): ?>

                                <tr class="admin-empty-row">
                                    <td colspan="<?= max(count($columns), 1) ?>">
                                        No records in this table yet.
                                    </td>
                                </tr>

                            <?php endif; ?>

                            <?php foreach ($rows as $row): ?>

                                <tr>
                                    <?php foreach ($columns as $columnName): ?>

                                        <td>
                                            <?= admin_escape($row[$columnName]) ?>
                                        </td>

                                    <?php endforeach; ?>
                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

                <nav class="admin-pagination" aria-label="Table pages">

                    <span>
                        <?= $totalRows > 0
                            ? 'Showing '
                                . number_format(($currentPage - 1) * $perPage + 1)
                                . '–'
                                . number_format(min($currentPage * $perPage, $totalRows))
                                . ' of '
                                . number_format($totalRows)
                            : '0 records'
                        ?>
                    </span>

                    <div>

                        <?php if ($currentPage > 1): ?>

                            <a href="admin.php?table=<?= urlencode($selectedTable) ?>&amp;page=<?= $currentPage - 1 ?>">
                                Previous
                            </a>

                        <?php endif; ?>

                        <?php if ($currentPage < $totalPages): ?>

                            <a href="admin.php?table=<?= urlencode($selectedTable) ?>&amp;page=<?= $currentPage + 1 ?>">
                                Next
                            </a>

                        <?php endif; ?>

                    </div>

                </nav>

            </section>

        <?php endif; ?>

    </main>

</div>

</body>
</html>
