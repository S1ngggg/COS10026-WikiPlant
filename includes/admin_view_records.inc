<?php
/** Reusable protected table view for administrator database records. */
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/admin_reply.inc';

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

    'comments' => [
        'title' => 'Comment Records',
        'description' => 'View comments submitted by visitors on community observations.',
        'table' => 'comment',
        'id' => 'comment_id',
        'date' => 'created_at',
        'columns' => [
            'comment_id', 'contribute_id', 'observation_name', 'commenter_name', 'comment_text', 'created_at'
        ],
        'headers' => [
            'Comment ID', 'Contribution ID', 'Observation', 'Commenter', 'Comment', 'Date Submitted'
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
    renderSiteStatusPage(404, 'Record page not found', 'The requested administration page is unavailable.', 'admin.php', 'Return to Dashboard');
}

$config = $recordPages[$recordType];

$recordPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
$allowedRecordPages = [
    'enquiry' => ['view_enquiry.php', 'manage_enquiries.php'],
    'comments' => ['view_comments.php', 'manage_comments.php'],
];

if (
    !isset($allowedRecordPages[$recordType])
    || !in_array($recordPage, $allowedRecordPages[$recordType], true)
) {
    $recordPage = $recordType === 'comments'
        ? 'manage_comments.php'
        : 'manage_enquiries.php';
}

// Keep enquiry updates on the current, permitted entry point.
$enquiryPage = basename($_SERVER['SCRIPT_NAME'] ?? '') === 'manage_enquiries.php'
    ? 'manage_enquiries.php'
    : 'view_enquiry.php';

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
$replySaved = false;

try {
    require_once __DIR__ . '/db_connect.inc';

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

    // Minimal administrator reply system for enquiries and public comments.
    if (
        in_array($recordType, ['enquiry', 'comments'], true)
        && $_SERVER['REQUEST_METHOD'] === 'POST'
        && ($_POST['action'] ?? '') === 'reply'
    ) {
        $sessionToken = $_SESSION['csrf_token'] ?? null;
        $submittedToken = $_POST['csrf_token'] ?? null;
        $rawRecordId = $_POST['record_id'] ?? null;
        $replyText = is_string($_POST['reply_text'] ?? null)
            ? trim($_POST['reply_text'])
            : '';
        $recordId = is_string($rawRecordId)
            ? filter_var($rawRecordId, FILTER_VALIDATE_INT)
            : false;

        if (
            !is_string($sessionToken)
            || !is_string($submittedToken)
            || !hash_equals($sessionToken, $submittedToken)
        ) {
            renderSiteStatusPage(403, 'Security check expired', 'Please refresh the page and try again.', $recordPage, 'Return to Records');
        }

        if ($recordId === false || $recordId < 1 || !admin_reply_text_valid($replyText)) {
            renderSiteStatusPage(400, 'Invalid reply', 'A reply must contain between 1 and 1000 characters.', $recordPage, 'Return to Records');
        }

        if (!admin_save_reply($conn, $recordType, $recordId, $adminId, $replyText)) {
            renderSiteStatusPage(404, 'Record not found', 'The selected record is no longer available.', $recordPage, 'Return to Records');
        }

        // Show success only after the transaction has committed.
        $_SESSION['admin_reply_flash'] = ['page' => $recordPage, 'admin_id' => $adminId];
        mysqli_close($conn);
        header('Location: ' . $recordPage . '?page=' . $currentPage . '&reply=1');
        exit;
    }

    // Handle enquiry status updates.
    if (
        $recordType === 'enquiry'
        && $_SERVER['REQUEST_METHOD'] === 'POST'
    ) {
        $sessionToken = $_SESSION['csrf_token'] ?? null;
        $submittedToken = $_POST['csrf_token'] ?? null;

        if (
            !is_string($sessionToken) ||
            !is_string($submittedToken) ||
            !hash_equals($sessionToken, $submittedToken)
        ) {
            renderSiteStatusPage(403, 'Security check expired', 'Please refresh the page and try again.', $enquiryPage, 'Return to Enquiries');
        }

        $rawEnquiryId = $_POST['enquiry_id'] ?? null;

        $enquiryId = is_string($rawEnquiryId)
            ? filter_var($rawEnquiryId, FILTER_VALIDATE_INT)
            : false;

        $newStatus = $_POST['status'] ?? '';

        if (
            $enquiryId === false
            || $enquiryId < 1
            || !is_string($newStatus)
            || !in_array(
                $newStatus,
                ['pending', 'responded', 'closed'],
                true
            )
        ) {
            renderSiteStatusPage(400, 'Invalid enquiry update', 'Please return to the enquiry list and try again.', $enquiryPage, 'Return to Enquiries');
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

        $updated = mysqli_stmt_affected_rows($updateStmt) === 1 ? 1 : 0;

        mysqli_stmt_close($updateStmt);

        // Verify the enquiry exists if no row was changed.
        if ($updated === 0) {
            $checkStmt = mysqli_prepare(
                $conn,
                "SELECT `enquiry_id` FROM `enquiry` WHERE `enquiry_id` = ? LIMIT 1"
            );

            if (!$checkStmt) {
                throw new RuntimeException(
                    'Unable to verify enquiry record.'
                );
            }

            mysqli_stmt_bind_param(
                $checkStmt,
                'i',
                $enquiryId
            );

            if (!mysqli_stmt_execute($checkStmt)) {
                throw new RuntimeException(
                    'Unable to verify enquiry record.'
                );
            }

            mysqli_stmt_bind_result($checkStmt, $existingEnquiryId);
            $enquiryExists = mysqli_stmt_fetch($checkStmt) === true;

            mysqli_stmt_close($checkStmt);

            if (!$enquiryExists) {
                mysqli_close($conn);
                renderSiteStatusPage(404, 'Enquiry not found', 'The selected enquiry is no longer available.', $enquiryPage, 'Return to Enquiries');
            }
        }

        mysqli_close($conn);

        header(
            'Location: ' . $enquiryPage . '?page='
            . $currentPage
            . '&updated='
            . $updated
        );
        exit;
    }

    // Handle contribution approval or rejection.
    if (
        $recordType === 'contribute'
        && $_SERVER['REQUEST_METHOD'] === 'POST'
    ) {
        $sessionToken = $_SESSION['csrf_token'] ?? null;
        $submittedToken = $_POST['csrf_token'] ?? null;

        if (
            !is_string($sessionToken) ||
            !is_string($submittedToken) ||
            !hash_equals($sessionToken, $submittedToken)
        ) {
            renderSiteStatusPage(403, 'Security check expired', 'Please refresh the page and try again.', 'view_contribute.php', 'Return to Contributions');
        }

        $rawContributionId = $_POST['contribute_id'] ?? null;

        $contributionId = is_string($rawContributionId)
            ? filter_var($rawContributionId, FILTER_VALIDATE_INT)
            : false;

        $newStatus = $_POST['status'] ?? '';

        if (
            $contributionId === false
            || $contributionId < 1
            || !is_string($newStatus)
            || !in_array(
                $newStatus,
                ['approved', 'rejected'],
                true
            )
        ) {
            renderSiteStatusPage(400, 'Invalid contribution update', 'Please return to the contribution list and try again.', 'view_contribute.php', 'Return to Contributions');
        }

        $updateStmt = mysqli_prepare(
            $conn,
            "UPDATE `contribute` SET `status` = ? WHERE `contribute_id` = ? AND `status` = 'pending'"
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

        $updated = mysqli_stmt_affected_rows($updateStmt) === 1 ? 1 : 0;

        mysqli_stmt_close($updateStmt);
        mysqli_close($conn);

        header(
            'Location: view_contribute.php?page='
            . $currentPage
            . '&updated='
            . $updated
        );
        exit;
    }

    // Retrieve total record count.
    $table = $config['table'];

    $whereClause = isset($config['where']) ? ' WHERE ' . $config['where'] : '';

    $countResult = mysqli_query(
        $conn,
        "SELECT COUNT(*) AS total FROM `$table`" . $whereClause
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
        . $whereClause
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

    $repliesByRecord = [];

    if (in_array($recordType, ['enquiry', 'comments'], true) && $records) {
        $idColumn = $recordType === 'enquiry' ? 'enquiry_id' : 'comment_id';
        $replyTable = $recordType === 'enquiry' ? 'enquiry_reply' : 'comment_reply';
        $recordIds = array_map(static fn(array $record): int => (int) $record[$idColumn], $records);
        $idList = implode(',', array_filter($recordIds, static fn(int $id): bool => $id > 0));

        if ($idList !== '') {
            $replyResult = mysqli_query(
                $conn,
                "SELECT r.`{$idColumn}` AS record_id, r.`reply_text`, r.`created_at`, a.`username`
                 FROM `{$replyTable}` r
                 INNER JOIN `admin` a ON a.`admin_id` = r.`admin_id`
                 WHERE r.`{$idColumn}` IN ({$idList})
                 ORDER BY r.`created_at` ASC, r.`{$replyTable}_id` ASC"
            );

            if (!$replyResult) {
                throw new RuntimeException('Unable to load reply history.');
            }

            while ($reply = mysqli_fetch_assoc($replyResult)) {
                $repliesByRecord[(int) $reply['record_id']][] = $reply;
            }

            mysqli_free_result($replyResult);
        }
    }

    if (($_GET['reply'] ?? '') === '1'
        && ($_SESSION['admin_reply_flash']['page'] ?? null) === $recordPage
        && ($_SESSION['admin_reply_flash']['admin_id'] ?? null) === $adminId) {
        $replySaved = true;
        unset($_SESSION['admin_reply_flash']);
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

// Validate contribution image path and actual file location.
function record_contribution_image_exists(string $photoPath): bool
{
    if (!preg_match(
        '~\Aimages/contributions/[a-f0-9]{32}\.(?:jpg|png|gif|webp)\z~i',
        $photoPath
    )) {
        return false;
    }

    $projectRoot = dirname(__DIR__);

    $imageRoot = realpath(
        $projectRoot . DIRECTORY_SEPARATOR
        . 'images' . DIRECTORY_SEPARATOR
        . 'contributions'
    );

    $imageFile = realpath(
        $projectRoot . DIRECTORY_SEPARATOR
        . str_replace('/', DIRECTORY_SEPARATOR, $photoPath)
    );

    if (
        $imageRoot === false
        || $imageFile === false
        || !is_file($imageFile)
    ) {
        return false;
    }

    $allowedPrefix = $imageRoot . DIRECTORY_SEPARATOR;

    return strpos($imageFile, $allowedPrefix) === 0;
}

$adminUsername = (string) ($_SESSION['username'] ?? 'Admin');
$adminInitial = strtoupper(substr($adminUsername, 0, 1));

$totalPages = max(
    1,
    (int) ceil($totalRecords / $perPage)
);

$pageTitle = $config['title'] . ' - WikiPlant';
$cssVersion = 'admin-records-20261120';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta name="description" content="View submitted records in the WikiPlant administration system.">
    <meta name="author" content="WikiPlant Project Team">
    <title><?= record_escape($pageTitle) ?></title>

    <link
        rel="stylesheet"
        href="css/style.css?v=<?= urlencode($cssVersion) ?>"
    >
    <meta name="keywords" content="WikiPlant, plants, biodiversity, admin view records">
</head>

<body class="admin-page admin-records-page">
    
<div class="admin-shell">

    <!-- Admin Sidebar -->
    <?php
$adminSidebarActive = ($recordType === 'contribute') ? 'plant-contribution' : $recordType;
$adminSidebarMode = 'records';
require __DIR__ . '/admin_sidebar.inc';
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

            <div class="admin-record-actions">
                <a class="admin-site-link" href="<?= record_escape(basename($_SERVER['PHP_SELF'])) ?>">Refresh</a>
                <a class="admin-site-link" href="admin.php">Back to Dashboard</a>
            </div>

        </header>

        <!-- Update Feedback Message -->
        <?php if (
            in_array($recordType, ['contribute', 'enquiry', 'comments'], true)
            && (
                (isset($_GET['updated']) && in_array($_GET['updated'], ['0', '1'], true))
                || $replySaved
            )
        ): ?>

            <p class="admin-message" role="<?= ($replySaved || ($_GET['updated'] ?? '') === '1') ? 'status' : 'alert' ?>">

                <?php if ($replySaved): ?>

                    Administrator reply saved successfully.

                <?php elseif (($_GET['updated'] ?? '') === '1'): ?>

                    <?= $recordType === 'contribute'
                        ? 'Contribution status updated successfully.'
                        : 'Enquiry status updated successfully.' ?>

                <?php elseif ($recordType === 'contribute'): ?>

                    Contribution was not updated. It may already have been reviewed or no longer exist.

                <?php else: ?>

                    Enquiry already has the selected status. No changes were made.

                <?php endif; ?>

            </p>

        <?php endif; ?>

        <!-- Records Table -->
        <section class="admin-table-card">

            <div class="admin-records-heading">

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

                                    <th>Reply History</th>

                                <?php elseif ($recordType === 'comments'): ?>

                                    <th>Reply History</th>

                                <?php endif; ?>

                            </tr>

                        </thead>

                        <tbody>

                            <?php if (!$records): ?>

                                <tr>

                                    <td colspan="<?= count($config['headers']) + (in_array($recordType, ['enquiry', 'comments'], true) ? 2 : ($recordType === 'register' ? 0 : 1)) ?>">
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
                                                    && record_contribution_image_exists($photoPath)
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
                                                            class="admin-record-photo"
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

                                                <?php if ($record['status'] === 'pending'): ?>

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

                                                <?php else: ?>

                                                    <span>
                                                        <?= record_escape(ucfirst($record['status'])) ?>
                                                    </span>

                                                <?php endif; ?>

                                            </td>

                                        <!-- Enquiry Status Management -->
                                        <?php elseif ($recordType === 'enquiry'): ?>

                                            <td>

                                                <form
                                                    method="post"
                                                    action="<?= record_escape($enquiryPage) ?>?page=<?= (int) $currentPage ?>"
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

                                                    <select name="status" aria-label="Enquiry status" required>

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

                                        <?php if (in_array($recordType, ['enquiry', 'comments'], true)): ?>

                                            <?php $replyRecordId = (int) $record[$recordType === 'enquiry' ? 'enquiry_id' : 'comment_id']; ?>

                                            <td class="admin-reply-cell">

                                                <?php foreach ($repliesByRecord[$replyRecordId] ?? [] as $reply): ?>
                                                    <div class="admin-reply-history">
                                                        <strong><?= record_escape($reply['username']) ?></strong>
                                                        <span><?= record_escape($reply['created_at']) ?></span>
                                                        <p><?= nl2br(record_escape($reply['reply_text'])) ?></p>
                                                    </div>
                                                <?php endforeach; ?>

                                                <form method="post" action="<?= record_escape($recordPage) ?>?page=<?= (int) $currentPage ?>" class="admin-reply-form">
                                                    <input type="hidden" name="csrf_token" value="<?= record_escape($_SESSION['csrf_token']) ?>">
                                                    <input type="hidden" name="action" value="reply">
                                                    <input type="hidden" name="record_id" value="<?= $replyRecordId ?>">
                                                    <label>
                                                        <span class="sr-only">Reply to this <?= $recordType === 'enquiry' ? 'enquiry' : 'comment' ?></span>
                                                        <textarea name="reply_text" rows="3" maxlength="1000" required placeholder="Write an administrator reply..."></textarea>
                                                    </label>
                                                    <button type="submit">Send Reply</button>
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


