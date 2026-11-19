
<?php
require_once __DIR__ . '/session.php';

if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$recordPages = [
    'register' => [
        'title' => 'Registrations',
        'description' => 'View submitted user registration records.',
        'table' => 'register',
        'id' => 'register_id',
        'date' => 'registration_date',
        'columns' => [
            'register_id', 'first_name', 'last_name', 'username',
            'email', 'phone_number', 'street_address', 'city_town',
            'state', 'postcode', 'registration_date'
        ],
        'headers' => [
            'ID', 'First Name', 'Last Name', 'Username', 'Email',
            'Phone', 'Street Address', 'City / Town', 'State',
            'Postcode', 'Registration Date'
        ]
    ],

    'contribute' => [
        'title' => 'Contributions',
        'description' => 'View plant information submitted by contributors.',
        'table' => 'contribute',
        'id' => 'contribute_id',
        'date' => 'submitted_at',
        'columns' => [
            'contribute_id', 'contributor_name', 'plant_name',
            'plant_category', 'other_category', 'photo_path',
            'comments', 'accuracy', 'status', 'submitted_at'
        ],
        'headers' => [
            'ID', 'Contributor', 'Plant Name', 'Category',
            'Other Category', 'Photo', 'Comments',
            'Accuracy', 'Status', 'Submitted At'
        ]
    ],

    'enquiry' => [
        'title' => 'Enquiries',
        'description' => 'View enquiries and messages submitted by visitors.',
        'table' => 'enquiry',
        'id' => 'enquiry_id',
        'date' => 'submitted_at',
        'columns' => [
            'enquiry_id', 'first_name', 'last_name', 'email',
            'phone_number', 'category', 'comments', 'status',
            'submitted_at'
        ],
        'headers' => [
            'ID', 'First Name', 'Last Name', 'Email', 'Phone',
            'Category', 'Comments', 'Status', 'Submitted At'
        ]
    ]
];

if (!isset($recordType) || !isset($recordPages[$recordType])) {
    http_response_code(404);
    exit('Record page not found.');
}

$config = $recordPages[$recordType];

$records = [];
$totalRecords = 0;
$perPage = 20;

$pageInput = $_GET['page'] ?? '1';

$pageNumber = is_string($pageInput)
    ? filter_var($pageInput, FILTER_VALIDATE_INT)
    : false;

$currentPage = ($pageNumber !== false && $pageNumber > 0)
    ? $pageNumber
    : 1;

$errorMessage = '';

try {
    require_once __DIR__ . '/db_connect.inc.php';

    $adminId = filter_var(
        $_SESSION['admin_id'],
        FILTER_VALIDATE_INT
    );

    if ($adminId === false || $adminId < 1) {
        unset($_SESSION['admin_id'], $_SESSION['username']);
        header('Location: login.php');
        exit;
    }

    // Verify admin account.
    $adminStmt = mysqli_prepare(
        $conn,
        'SELECT username FROM `admin` WHERE admin_id = ? LIMIT 1'
    );

    if (!$adminStmt) {
        throw new RuntimeException(
            'Unable to prepare admin verification.'
        );
    }

    mysqli_stmt_bind_param($adminStmt, 'i', $adminId);
    mysqli_stmt_execute($adminStmt);
    mysqli_stmt_bind_result($adminStmt, $adminUsername);

    $adminExists = mysqli_stmt_fetch($adminStmt);
    mysqli_stmt_close($adminStmt);

    if (!$adminExists) {
        unset($_SESSION['admin_id'], $_SESSION['username']);
        header('Location: login.php');
        exit;
    }

    $_SESSION['username'] = $adminUsername;

    // Handle enquiry status updates.
    if (
        $recordType === 'enquiry'
        && $_SERVER['REQUEST_METHOD'] === 'POST'
    ) {
        $csrfToken = $_POST['csrf_token'] ?? '';

        if (
            !is_string($csrfToken)
            || !hash_equals($_SESSION['csrf_token'], $csrfToken)
        ) {
            http_response_code(403);
            exit('Invalid security token.');
        }

        $enquiryId = filter_var(
            $_POST['enquiry_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $newStatus = $_POST['status'] ?? '';

        if (
            $enquiryId === false
            || $enquiryId < 1
            || !in_array(
                $newStatus,
                ['pending', 'responded', 'closed'],
                true
            )
        ) {
            http_response_code(400);
            exit('Invalid enquiry update request.');
        }

        $updateStmt = mysqli_prepare(
            $conn,
            "UPDATE `enquiry` SET `status` = ? WHERE `enquiry_id` = ?"
        );

        if (!$updateStmt) {
            throw new RuntimeException(
                'Unable to prepare enquiry update.'
            );
        }

        mysqli_stmt_bind_param(
            $updateStmt,
            'si',
            $newStatus,
            $enquiryId
        );

        if (!mysqli_stmt_execute($updateStmt)) {
            throw new RuntimeException(
                'Unable to update enquiry status.'
            );
        }

        mysqli_stmt_close($updateStmt);
        mysqli_close($conn);

        header(
            'Location: view_enquiry.php?page='
            . $currentPage
            . '&updated=1'
        );
        exit;
    }

    // Handle contribution approval or rejection.
    if (
        $recordType === 'contribute'
        && $_SERVER['REQUEST_METHOD'] === 'POST'
    ) {
        $csrfToken = $_POST['csrf_token'] ?? '';

        if (
            !is_string($csrfToken)
            || !hash_equals($_SESSION['csrf_token'], $csrfToken)
        ) {
            http_response_code(403);
            exit('Invalid security token.');
        }

        $contributionId = filter_var(
            $_POST['contribute_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $newStatus = $_POST['status'] ?? '';

        if (
            $contributionId === false
            || $contributionId < 1
            || !in_array(
                $newStatus,
                ['approved', 'rejected'],
                true
            )
        ) {
            http_response_code(400);
            exit('Invalid contribution review request.');
        }

        $updateStmt = mysqli_prepare(
            $conn,
            "UPDATE `contribute` SET `status` = ? WHERE `contribute_id` = ?"
        );

        if (!$updateStmt) {
            throw new RuntimeException(
                'Unable to prepare contribution update.'
            );
        }

        mysqli_stmt_bind_param(
            $updateStmt,
            'si',
            $newStatus,
            $contributionId
        );

        if (!mysqli_stmt_execute($updateStmt)) {
            throw new RuntimeException(
                'Unable to update contribution status.'
            );
        }

        mysqli_stmt_close($updateStmt);
        mysqli_close($conn);

        header(
            'Location: view_contribute.php?page='
            . $currentPage
            . '&updated=1'
        );
        exit;
    }

    // Retrieve total record count.
    $table = $config['table'];

    $countResult = mysqli_query(
        $conn,
        "SELECT COUNT(*) AS total FROM `$table`"
    );

    if (!$countResult) {
        throw new RuntimeException(
            'Unable to count records.'
        );
    }

    $countRow = mysqli_fetch_assoc($countResult);
    $totalRecords = (int) $countRow['total'];

    $totalPages = max(
        1,
        (int) ceil($totalRecords / $perPage)
    );

    $currentPage = min($currentPage, $totalPages);
    $offset = ($currentPage - 1) * $perPage;

    // Retrieve selected table columns.
    $columnSql = implode(
        ', ',
        array_map(
            static fn($column) => '`' . $column . '`',
            $config['columns']
        )
    );

    $query = "SELECT $columnSql FROM `$table`"
        . " ORDER BY `{$config['id']}` DESC"
        . " LIMIT $perPage OFFSET $offset";

    $result = mysqli_query($conn, $query);

    if (!$result) {
        throw new RuntimeException(
            'Unable to retrieve records.'
        );
    }

    while ($row = mysqli_fetch_assoc($result)) {
        $records[] = $row;
    }

    mysqli_close($conn);

} catch (Throwable $exception) {

    error_log(
        'Admin record page error: '
        . $exception->getMessage()
    );

    http_response_code(500);

    $errorMessage = 'Unable to load records. Please try again.';
}

// Escape output.
function record_escape($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

$adminUsername = (string) ($_SESSION['username'] ?? 'Admin');
$adminInitial = strtoupper(substr($adminUsername, 0, 1));

$totalPages = max(
    1,
    (int) ceil($totalRecords / $perPage)
);

$pageTitle = $config['title'] . ' - WikiPlant';
$cssVersion = 'admin-records-2';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title><?= record_escape($pageTitle) ?></title>

    <link
        rel="stylesheet"
        href="css/style.css?v=<?= urlencode($cssVersion) ?>"
    >
</head>

<body class="admin-page admin-records-page">
    
<div class="admin-shell">

    <!-- Admin Sidebar -->
    <?php
$adminSidebarActive = $recordType;
$adminSidebarMode = 'records';
require __DIR__ . '/admin_sidebar.inc.php';
?>

    <!-- Main Workspace -->
    <main class="admin-workspace">

        <header class="admin-table-header">

            <div>

                <p class="admin-eyebrow">
                    WIKIPLANT ADMINISTRATION
                </p>

                <h1>
                    <?= record_escape($config['title']) ?>
                </h1>

                <p class="admin-record-count">
                    <?= $totalRecords ?> records
                </p>

            </div>

            <a class="admin-site-link" href="admin.php">
                Back to Database Tables
            </a>

        </header>

        <!-- Success Message -->
        <?php if (
            in_array($recordType, ['contribute', 'enquiry'], true)
            && isset($_GET['updated'])
            && $_GET['updated'] === '1'
        ): ?>

            <p class="admin-message" role="status">

                <?= $recordType === 'contribute'
                    ? 'Contribution status updated successfully.'
                    : 'Enquiry status updated successfully.' ?>

            </p>

        <?php endif; ?>

        <!-- Records Table -->
        <section class="admin-table-card">

            <div style="padding: 22px;">

                <h2>
                    <?= record_escape($config['title']) ?> Records
                </h2>

                <p>
                    <?= record_escape($config['description']) ?>
                </p>

            </div>

            <?php if ($errorMessage !== ''): ?>

                <p class="admin-message" role="alert">
                    <?= record_escape($errorMessage) ?>
                </p>

            <?php else: ?>

                <div class="admin-table-scroll">

                    <table class="admin-data-table">

                        <thead>

                            <tr>

                                <?php foreach ($config['headers'] as $heading): ?>

                                    <th>
                                        <?= record_escape($heading) ?>
                                    </th>

                                <?php endforeach; ?>

                                <?php if ($recordType === 'contribute'): ?>

                                    <th>Review</th>

                                <?php elseif ($recordType === 'enquiry'): ?>

                                    <th>Update Status</th>

                                <?php endif; ?>

                            </tr>

                        </thead>

                        <tbody>

                            <?php if (!$records): ?>

                                <tr>

                                    <td colspan="<?= count($config['headers']) + ($recordType === 'register' ? 0 : 1) ?>">
                                        No records found.
                                    </td>

                                </tr>

                            <?php else: ?>

                                <?php foreach ($records as $record): ?>

                                    <tr>

                                        <!-- Display Record Fields -->
                                        <?php foreach ($config['columns'] as $column): ?>

                                            <td>

                                                <?php
                                                $cellValue = $record[$column] ?? '';
                                                $photoPath = (string) $cellValue;
                                                ?>

                                                <?php if (
                                                    $recordType === 'contribute'
                                                    && $column === 'photo_path'
                                                    && preg_match(
                                                        '~\Aimages/contributions/[A-Za-z0-9._-]+\z~',
                                                        $photoPath
                                                    )
                                                ): ?>

                                                    <!-- Contribution Image Preview -->
                                                    <a
                                                        href="<?= record_escape($photoPath) ?>"
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                    >

                                                        <img
                                                            src="<?= record_escape($photoPath) ?>"
                                                            alt="Plant photo for <?= record_escape($record['plant_name'] ?? 'contribution') ?>"
                                                            loading="lazy"
                                                            style="width: 75px; height: 75px; object-fit: cover; border-radius: 8px;"
                                                        >

                                                    </a>

                                                <?php elseif (
                                                    $recordType === 'contribute'
                                                    && $column === 'photo_path'
                                                ): ?>

                                                    <span>
                                                        No image uploaded
                                                    </span>

                                                <?php else: ?>

                                                    <?= record_escape($cellValue) ?>

                                                <?php endif; ?>

                                            </td>

                                        <?php endforeach; ?>

                                        <!-- Contribution Review -->
                                        <?php if ($recordType === 'contribute'): ?>

                                            <td>

                                                <form
                                                    method="post"
                                                    action="view_contribute.php"
                                                >

                                                    <input
                                                        type="hidden"
                                                        name="csrf_token"
                                                        value="<?= record_escape($_SESSION['csrf_token']) ?>"
                                                    >

                                                    <input
                                                        type="hidden"
                                                        name="contribute_id"
                                                        value="<?= (int) $record['contribute_id'] ?>"
                                                    >

                                                    <button
                                                        type="submit"
                                                        name="status"
                                                        value="approved"
                                                    >
                                                        Approve
                                                    </button>

                                                    <button
                                                        type="submit"
                                                        name="status"
                                                        value="rejected"
                                                    >
                                                        Reject
                                                    </button>

                                                </form>

                                            </td>

                                        <!-- Enquiry Status Management -->
                                        <?php elseif ($recordType === 'enquiry'): ?>

                                            <td>

                                                <form
                                                    method="post"
                                                    action="view_enquiry.php"
                                                >

                                                    <input
                                                        type="hidden"
                                                        name="csrf_token"
                                                        value="<?= record_escape($_SESSION['csrf_token']) ?>"
                                                    >

                                                    <input
                                                        type="hidden"
                                                        name="enquiry_id"
                                                        value="<?= (int) $record['enquiry_id'] ?>"
                                                    >

                                                    <select name="status" required>

                                                        <option
                                                            value="pending"
                                                            <?= $record['status'] === 'pending' ? 'selected' : '' ?>
                                                        >
                                                            Pending
                                                        </option>

                                                        <option
                                                            value="responded"
                                                            <?= $record['status'] === 'responded' ? 'selected' : '' ?>
                                                        >
                                                            Responded
                                                        </option>

                                                        <option
                                                            value="closed"
                                                            <?= $record['status'] === 'closed' ? 'selected' : '' ?>
                                                        >
                                                            Closed
                                                        </option>

                                                    </select>

                                                    <button type="submit">
                                                        Save
                                                    </button>

                                                </form>

                                            </td>

                                        <?php endif; ?>

                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

                <!-- Pagination -->
                <div class="admin-pagination">

                    <span>
                        Page <?= $currentPage ?> of <?= $totalPages ?>
                    </span>

                    <?php if ($currentPage > 1): ?>

                        <a href="?page=<?= $currentPage - 1 ?>">
                            Previous
                        </a>

                    <?php endif; ?>

                    <?php if ($currentPage < $totalPages): ?>

                        <a href="?page=<?= $currentPage + 1 ?>">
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
