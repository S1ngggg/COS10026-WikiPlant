<?php
/** Provides the protected administrator dashboard. */
require_once __DIR__ . '/includes/session.php';

if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

/* ================= ADMIN DASHBOARD HOME ================= */
if (!isset($_GET['table'])) {
    require_once __DIR__ . '/includes/db_connect.inc';

    $adminId = filter_var(
        $_SESSION['admin_id'] ?? null,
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
        error_log('Dashboard admin check prepare failed: ' . mysqli_error($conn));
        renderSiteStatusPage(500, 'Dashboard temporarily unavailable', 'Please try again later.', 'index.php', 'Back to Home');
    }

    mysqli_stmt_bind_param($adminStmt, 'i', $adminId);
    mysqli_stmt_execute($adminStmt);
    mysqli_stmt_bind_result($adminStmt, $dashboardUsername);
    $adminExists = mysqli_stmt_fetch($adminStmt);
    mysqli_stmt_close($adminStmt);

    if (!$adminExists) {
        unset($_SESSION['admin_id'], $_SESSION['username']);
        header('Location: login.php');
        exit;
    }

    $_SESSION['username'] = $dashboardUsername;

    $dashboardCounts = [
        'plants' => 0,
        'users' => 0,
        'contributions' => 0,
        'pending_contributions' => 0,
        'approved_contributions' => 0,
        'rejected_contributions' => 0,
        'registrations' => 0,
        'total_enquiries' => 0,
        'pending_enquiries' => 0,
        'responded_enquiries' => 0,
        'closed_enquiries' => 0
    ];

    $countQueries = [
        'plants' => 'SELECT COUNT(*) FROM `plant`',
        'users' => 'SELECT COUNT(*) FROM `user`',
        'contributions' => 'SELECT COUNT(*) FROM `contribute`',
        'pending_contributions' => "SELECT COUNT(*) FROM `contribute` WHERE status = 'pending'",
        'approved_contributions' => "SELECT COUNT(*) FROM `contribute` WHERE status = 'approved'",
        'rejected_contributions' => "SELECT COUNT(*) FROM `contribute` WHERE status = 'rejected'",
        'registrations' => 'SELECT COUNT(*) FROM `register`',
        'total_enquiries' => 'SELECT COUNT(*) FROM `enquiry`',
        'pending_enquiries' => "SELECT COUNT(*) FROM `enquiry` WHERE status = 'pending'",
        'responded_enquiries' => "SELECT COUNT(*) FROM `enquiry` WHERE status = 'responded'",
        'closed_enquiries' => "SELECT COUNT(*) FROM `enquiry` WHERE status = 'closed'"
    ];

    // Additional synchronized management statistics.
    $countQueries += [
        'removed_contributions' =>
            "SELECT COUNT(*) FROM contribute WHERE status = 'removed'",

        'total_comments' =>
            "SELECT COUNT(*) FROM `comment`",

        'pending_comments' =>
            "SELECT COUNT(*) FROM `comment`
             WHERE moderation_status = 'pending'",

        'approved_comments' =>
            "SELECT COUNT(*) FROM `comment`
             WHERE moderation_status = 'approved'",

        'rejected_comments' =>
            "SELECT COUNT(*) FROM `comment`
             WHERE moderation_status = 'rejected'",

        'removed_comments' =>
            "SELECT COUNT(*) FROM `comment`
             WHERE moderation_status = 'removed'",

        'private_comments' =>
            "SELECT COUNT(*) FROM `comment`
             WHERE moderation_status = 'private'",

        'public_comments' =>
            "SELECT COUNT(*) FROM `comment` m
             INNER JOIN contribute c
             ON c.contribute_id = m.contribute_id
             WHERE m.moderation_status = 'approved'
             AND c.status = 'approved'",

        'comment_replies' =>
            "SELECT COUNT(*) FROM comment_reply",

        'public_comment_replies' =>
            "SELECT COUNT(*) FROM comment_reply r
             INNER JOIN `comment` m
             ON m.comment_id = r.comment_id
             INNER JOIN contribute c
             ON c.contribute_id = m.contribute_id
             WHERE r.is_public = 1
             AND m.moderation_status = 'approved'
             AND c.status = 'approved'",

        'enquiry_replies' =>
            "SELECT COUNT(*) FROM enquiry_reply",

        'admins' =>
            "SELECT COUNT(*) FROM `admin`",

        'activity_logs' =>
            "SELECT COUNT(*) FROM admin_activity_log"
    ];

    foreach ($countQueries as $key => $sql) {
        $result = mysqli_query($conn, $sql);

        if ($result) {
            $row = mysqli_fetch_row($result);
            $dashboardCounts[$key] = (int) ($row[0] ?? 0);
            mysqli_free_result($result);
        } else {
            error_log(
                'Dashboard count query failed [' . $key . ']: '
                . mysqli_error($conn)
            );

            mysqli_close($conn);
            renderSiteStatusPage(500, 'Dashboard temporarily unavailable', 'Please try again later.', 'index.php', 'Back to Home');
        }
    }

    $recentContributions = [];
    $contributionResult = mysqli_query(
        $conn,
        'SELECT contribute_id, contributor_name, plant_name, status, submitted_at
         FROM `contribute`
         ORDER BY submitted_at DESC, contribute_id DESC LIMIT 5'
    );

    if ($contributionResult) {
        while ($row = mysqli_fetch_assoc($contributionResult)) {
            $recentContributions[] = $row;
        }
        mysqli_free_result($contributionResult);
    } else {
        error_log('Dashboard recent contributions query failed: ' . mysqli_error($conn));
    }

    $recentEnquiries = [];
    $enquiryResult = mysqli_query(
        $conn,
        'SELECT enquiry_id, first_name, last_name, email, phone_number, category, comments, status, submitted_at
         FROM `enquiry`
         ORDER BY submitted_at DESC, enquiry_id DESC LIMIT 5'
    );

    if ($enquiryResult) {
        while ($row = mysqli_fetch_assoc($enquiryResult)) {
            $recentEnquiries[] = $row;
        }
        mysqli_free_result($enquiryResult);
    } else {
        error_log('Dashboard recent enquiries query failed: ' . mysqli_error($conn));
    }

    $dashboardLists = [
        'comments' => [],
        'activities' => []
    ];

    $dashboardListQueries = [
        'comments' =>
            "SELECT m.comment_id,
                    COALESCE(c.plant_name, m.observation_name) AS observation,
                    m.commenter_name,
                    m.moderation_status,
                    m.created_at
             FROM `comment` m
             LEFT JOIN contribute c
                 ON c.contribute_id = m.contribute_id
             ORDER BY m.created_at DESC, m.comment_id DESC
             LIMIT 5",

        'activities' =>
            "SELECT log_id, admin_username, module,
                    action, created_at
             FROM admin_activity_log
             ORDER BY log_id DESC
             LIMIT 5"
    ];

    try {
        foreach ($dashboardListQueries as $key => $sql) {
            $result = mysqli_query($conn, $sql);

            if (!$result) {
                throw new RuntimeException('Dashboard query failed: ' . $key);
            }

            while ($row = mysqli_fetch_assoc($result)) {
                $dashboardLists[$key][] = $row;
            }

            mysqli_free_result($result);
        }
    } catch (Throwable $exception) {
        error_log('Dashboard synchronization: ' . $exception->getMessage());

        renderSiteStatusPage(
            500,
            'Dashboard temporarily unavailable',
            'Please try again later.',
            'index.php',
            'Back to Home'
        );
        exit;
    }

    mysqli_close($conn);

    $dashboardEscape = static function ($value): string {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
    };

    $adminUsername = (string) $dashboardUsername;
    $adminSidebarActive = 'dashboard';
    $adminSidebarMode = 'dashboard';
    $pageTitle = 'Admin Dashboard - WikiPlant';
    $cssVersion = 'admin-dashboard-compact-20261208';
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="description" content="WikiPlant administration dashboard.">
        <meta name="author" content="WikiPlant Project Team">
        <title><?= $dashboardEscape($pageTitle) ?></title>
        <link rel="stylesheet" href="css/style.css?v=<?= urlencode($cssVersion) ?>">
        <meta name="keywords" content="WikiPlant, plants, biodiversity, admin">
</head>
    <body class="admin-page admin-dashboard-page">
    <div class="admin-shell">
        <?php require __DIR__ . '/includes/admin_sidebar.inc'; ?>

        <main class="admin-workspace admin-dashboard-workspace">
            <header class="admin-table-header admin-dashboard-header">
                <div>
                    <p class="admin-eyebrow">WIKIPLANT ADMINISTRATION</p>
                    <h1>Admin Dashboard</h1>
                    <p class="admin-record-count">
                        Welcome back, <?= $dashboardEscape($adminUsername) ?>.
                        Here's your website overview.
                    </p>
                </div>
                <a class="admin-site-link" href="index.php">
                    View website <span aria-hidden="true">&rarr;</span>
                </a>
            </header>

            <section class="dashboard-stat-grid" aria-label="Website statistics">
                <article class="dashboard-stat-card">
                    <p>Total Plants</p>
                    <strong><?= number_format($dashboardCounts['plants']) ?></strong>
                    <span>Plant records</span>
                </article>

                <article class="dashboard-stat-card">
                    <p>Total Users</p>
                    <strong><?= number_format($dashboardCounts['users']) ?></strong>
                    <span>Registered accounts</span>
                </article>

                <article class="dashboard-stat-card">
                    <p>Contributions</p>
                    <strong><?= number_format($dashboardCounts['contributions']) ?></strong>
                    <span>All submissions</span>
                </article>

                <article class="dashboard-stat-card dashboard-stat-pending">
                    <p>Pending Contributions</p>
                    <strong><?= number_format($dashboardCounts['pending_contributions']) ?></strong>
                    <span>Awaiting review</span>
                </article>
            </section>

            <section class="dashboard-quick-grid" aria-label="Additional statistics">
                <div class="dashboard-mini-card">
                    <span>Registration Records</span>
                    <strong><?= number_format($dashboardCounts['registrations']) ?></strong>
                </div>
                <div class="dashboard-mini-card">
                    <span>Total Enquiries</span>
                    <strong><?= number_format($dashboardCounts['total_enquiries']) ?></strong>
                </div>
                <div class="dashboard-mini-card">
                    <span>Pending Enquiries</span>
                    <strong><?= number_format($dashboardCounts['pending_enquiries']) ?></strong>
                </div>
                <div class="dashboard-mini-card">
                    <span>Responded Enquiries</span>
                    <strong><?= number_format($dashboardCounts['responded_enquiries']) ?></strong>
                </div>
                <div class="dashboard-mini-card">
                    <span>Closed Enquiries</span>
                    <strong><?= number_format($dashboardCounts['closed_enquiries']) ?></strong>
                </div>
            </section>

            <?php
                $dashboardSyncGroups = [
                    [
                        'title' => 'Contribution Overview',
                        'url' => 'plant_contribution_management.php',
                        'items' => [
                            'Approved' => 'approved_contributions',
                            'Pending' => 'pending_contributions',
                            'Rejected' => 'rejected_contributions',
                            'Removed' => 'removed_contributions'
                        ]
                    ],
                    [
                        'title' => 'Comment Overview',
                        'url' => 'manage_comments.php',
                        'items' => [
                            'Total Comments' => 'total_comments',
                            'Pending' => 'pending_comments',
                            'Approved' => 'approved_comments',
                            'Rejected' => 'rejected_comments',
                            'Removed' => 'removed_comments',
                            'Private' => 'private_comments',
                            'Public Comments' => 'public_comments',
                            'Total Replies' => 'comment_replies',
                            'Public Replies' => 'public_comment_replies'
                        ]
                    ],
                    [
                        'title' => 'Administration Overview',
                        'url' => 'activity_log.php',
                        'items' => [
                            'Administrators' => 'admins',
                            'Activity Records' => 'activity_logs',
                            'Enquiry Replies' => 'enquiry_replies'
                        ]
                    ]
                ];
            ?>

            <?php foreach ($dashboardSyncGroups as $group): ?>
                <section class="dashboard-panel dashboard-compact-panel">

    <div class="dashboard-section-heading">
                        <div>
                            <h2><?= $dashboardEscape($group['title']) ?></h2>
                            <p>Current database statistics</p>
                        </div>
                        <a href="<?= $dashboardEscape($group['url']) ?>">
                            View records &rarr;
                        </a>
                    </div>

    <details class="dashboard-fold">

        <summary>
            <span class="dashboard-fold-summary">
                <?php if ($group['title'] === 'Contribution Overview'): ?>
    <?= number_format($dashboardCounts['approved_contributions']) ?> approved
    &middot;
    <?= number_format($dashboardCounts['pending_contributions']) ?> pending
    &middot;
    <?= number_format($dashboardCounts['removed_contributions']) ?> removed
<?php elseif ($group['title'] === 'Comment Overview'): ?>
    <?= number_format($dashboardCounts['total_comments']) ?> comments
    &middot;
    <?= number_format($dashboardCounts['pending_comments']) ?> pending
<?php else: ?>
    <?= number_format($dashboardCounts['admins']) ?> administrators
    &middot;
    <?= number_format($dashboardCounts['activity_logs']) ?> activity records
<?php endif; ?>
            </span>
            <span class="dashboard-fold-toggle"></span>
        </summary>

        <div class="dashboard-fold-content">


                    <div class="dashboard-quick-grid">
                        <?php foreach ($group['items'] as $label => $key): ?>
                            <div class="dashboard-mini-card">
                                <span><?= $dashboardEscape($label) ?></span>
                                <strong><?= number_format($dashboardCounts[$key]) ?></strong>
                            </div>
                        <?php endforeach; ?>
                    </div>

        </div>

    </details>

</section>
            <?php endforeach; ?>

            <section class="dashboard-panel dashboard-compact-panel">

    <div class="dashboard-section-heading">
                    <div>
                        <h2>Enquiry Records</h2>
                        <p>Latest five enquiries</p>
                    </div>
                <a href="manage_enquiries.php">View all &rarr;</a>
</div>

    <details class="dashboard-fold">

        <summary>
            <span class="dashboard-fold-summary">
                <?= number_format($dashboardCounts['total_enquiries']) ?> total
&middot;
<?= number_format($dashboardCounts['pending_enquiries']) ?> pending
&middot;
<?= number_format($dashboardCounts['responded_enquiries']) ?> responded
            </span>
            <span class="dashboard-fold-toggle"></span>
        </summary>

        <div class="dashboard-fold-content">


                <?php if (!$recentEnquiries): ?>
                    <p class="dashboard-empty">No enquiries found.</p>
                <?php else: ?>
                    <div class="dashboard-recent-list">
                        <?php foreach ($recentEnquiries as $item): ?>
                            <div class="dashboard-recent-item">
                                <div>
                                    <strong>
                                        #<?= (int) $item['enquiry_id'] ?>
                                        - <?= $dashboardEscape(trim($item['first_name'] . ' ' . $item['last_name'])) ?>
                                    </strong>

                                    <p>Email: <?= $dashboardEscape($item['email']) ?></p>
                                    <p>Phone: <?= $dashboardEscape($item['phone_number']) ?></p>
                                    <p>Category: <?= $dashboardEscape($item['category']) ?></p>
                                    <p>Message: <?= $dashboardEscape($item['comments']) ?></p>
                                    <p>Submitted: <?= $dashboardEscape($item['submitted_at']) ?></p>
                                </div>

                                <span class="dashboard-status-label status-<?= $dashboardEscape($item['status']) ?>">
                                    <?= $dashboardEscape(ucfirst($item['status'])) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

        </div>

    </details>

</section>



            <div class="dashboard-recent-grid">
                <section class="dashboard-panel dashboard-compact-panel">

    <div class="dashboard-section-heading">
                        <div>
                            <h2>Recent Contributions</h2>
                            <p>Latest five submissions</p>
                        </div>
                        <a href="plant_contribution_management.php">View all &rarr;</a>
                    </div>

    <details class="dashboard-fold">

        <summary>
            <span class="dashboard-fold-summary">
                <?= number_format($dashboardCounts['contributions']) ?> contribution records
            </span>
            <span class="dashboard-fold-toggle"></span>
        </summary>

        <div class="dashboard-fold-content">


                    <?php if (!$recentContributions): ?>
                        <p class="dashboard-empty">No contributions found.</p>
                    <?php else: ?>
                        <div class="dashboard-recent-list">
                            <?php foreach ($recentContributions as $item): ?>
                                <div class="dashboard-recent-item">
                                    <div>
                                        <strong><?= $dashboardEscape($item['plant_name']) ?></strong>
                                        <span>
                                            <?= $dashboardEscape($item['contributor_name']) ?>
                                            &middot;
                                            <?= $dashboardEscape($item['submitted_at']) ?>
                                        </span>
                                    </div>
                                    <span class="dashboard-status-label status-<?= $dashboardEscape($item['status']) ?>">
                                        <?= $dashboardEscape(ucfirst($item['status'])) ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

        </div>

    </details>

</section>
            </div>
            <section class="dashboard-panel dashboard-compact-panel">

    <div class="dashboard-section-heading">
                    <div>
                        <h2>Recent Comments</h2>
                        <p>Latest five comment records</p>
                    </div>
                    <a href="manage_comments.php">View all &rarr;</a>
                </div>

    <details class="dashboard-fold">

        <summary>
            <span class="dashboard-fold-summary">
                <?= number_format($dashboardCounts['total_comments']) ?> comment records
            </span>
            <span class="dashboard-fold-toggle"></span>
        </summary>

        <div class="dashboard-fold-content">


                <?php if (!$dashboardLists['comments']): ?>
                    <p class="dashboard-empty">No comments found.</p>
                <?php else: ?>
                    <div class="dashboard-recent-list">
                        <?php foreach ($dashboardLists['comments'] as $item): ?>
                            <div class="dashboard-recent-item">
                                <div>
                                    <strong>
                                        #<?= (int) $item['comment_id'] ?>
                                        - <?= $dashboardEscape($item['observation']) ?>
                                    </strong>
                                    <p><?= $dashboardEscape($item['commenter_name']) ?></p>
                                    <span><?= $dashboardEscape($item['created_at']) ?></span>
                                </div>

                                <span class="dashboard-status-label status-<?= $dashboardEscape($item['moderation_status']) ?>">
                                    <?= $dashboardEscape(ucfirst($item['moderation_status'])) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

        </div>

    </details>

</section>

            <section class="dashboard-panel dashboard-compact-panel">

    <div class="dashboard-section-heading">
                    <div>
                        <h2>Recent Administrator Activity</h2>
                        <p>Latest five administration activities</p>
                    </div>
                    <a href="activity_log.php">View all &rarr;</a>
                </div>

    <details class="dashboard-fold">

        <summary>
            <span class="dashboard-fold-summary">
                <?= number_format($dashboardCounts['activity_logs']) ?> activity records
            </span>
            <span class="dashboard-fold-toggle"></span>
        </summary>

        <div class="dashboard-fold-content">


                <?php if (!$dashboardLists['activities']): ?>
                    <p class="dashboard-empty">No activities found.</p>
                <?php else: ?>
                    <div class="dashboard-recent-list">
                        <?php foreach ($dashboardLists['activities'] as $item): ?>
                            <div class="dashboard-recent-item">
                                <div>
                                    <strong><?= $dashboardEscape($item['module']) ?></strong>
                                    <p><?= $dashboardEscape($item['admin_username']) ?></p>
                                    <span><?= $dashboardEscape($item['created_at']) ?></span>
                                </div>

                                <span class="dashboard-status-label">
                                    <?= $dashboardEscape($item['action']) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

        </div>

    </details>

</section>

        </main>
    </div>
    </body>
    </html>
    <?php
    exit;
}
/* =============== END ADMIN DASHBOARD HOME =============== */

$pageTitle = 'Database Tables - WikiPlant';
$cssVersion = 'admin-table-4';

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

if ($selectedTable === 'user') {
    header('Location: manage_users.php');
    exit;
}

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
    <meta name="description" content="View and manage WikiPlant database records.">
    <meta name="author" content="WikiPlant Project Team">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>

    <link
        rel="stylesheet"
        href="css/style.css?v=<?= urlencode($cssVersion) ?>"
    >
    <meta name="keywords" content="WikiPlant, plants, biodiversity, admin">
</head>

<body class="admin-page admin-database-page<?= $selectedTable === 'enquiry' ? ' admin-database-enquiry-page' : '' ?>">

<div class="admin-shell">

    <?php
$adminSidebarActive = $selectedTable;
$adminSidebarMode = 'database';
require 'includes/admin_sidebar.inc';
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
                                . ' to '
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






