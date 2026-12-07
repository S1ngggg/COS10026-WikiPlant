<?php
/** Shared navigation sidebar for protected administrator pages. */

// Only render this sidebar inside an authenticated administrator page.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Forbidden');
}

if (empty($_SESSION['admin_id'])) {
    return;
}

if (!isset($adminSidebarActive)) {
    $adminSidebarActive = '';
}

if (!isset($adminSidebarMode)) {
    $adminSidebarMode = 'database';
}

$sidebarUsername = $adminUsername
    ?? ($_SESSION['username'] ?? 'Administrator');

$sidebarUsername = (string)$sidebarUsername;

$sidebarInitial = strtoupper(substr($sidebarUsername, 0, 1));

$sidebarEscape = static function ($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
};

$sidebarLinks = [
    [
        'key' => 'dashboard',
        'label' => 'Dashboard',
        'url' => 'admin.php',
        'icon' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>'
    ],
    [
        'key' => 'user',
        'label' => 'User Management',
        'url' => 'manage_users.php',
        'icon' => '<circle cx="9" cy="8" r="3"/><path d="M3 20v-2a6 6 0 0 1 12 0v2H3Zm13-9a3 3 0 1 0 0-6m1 9a5 5 0 0 1 4 5"/>'
    ],
    [
        'key' => 'plant-contribution',
        'label' => 'Plant & Contribution Management',
        'url' => 'plant_contribution_management.php',
        'icon' => '<path d="M12 21v-9m0 4c-5 0-8-3-8-8 5 0 8 3 8 8Zm0-3c0-5 3-8 8-8 0 5-3 8-8 8Z"/>'
    ],
    [
        'key' => 'enquiry',
        'label' => 'Enquiry Management',
        'url' => 'manage_enquiries.php',
        'icon' => '<path d="M4 5h16v11H7l-3 3V5Z"/><path d="M8 9h8m-8 3h5"/>'
    ],
    [
        'key' => 'comments',
        'label' => 'Comment Records',
        'url' => 'manage_comments.php',
        'icon' => '<path d="M4 5h16v11H7l-3 3V5Z"/><path d="M8 9h8m-8 3h5"/>'
    ],
    [
        'key' => 'activity-log',
        'label' => 'Activity Log',
        'url' => 'activity_log.php',
        'icon' => '<path d="M3 12h4l3-8 4 16 3-8h4"/><path d="M3 4v16h18"/>'
    ],
    [
        'key' => 'admin',
        'label' => 'Admin Management',
        'url' => 'admin.php?table=admin',
        'icon' => '<circle cx="12" cy="8" r="3"/><path d="M5 20v-2a7 7 0 0 1 14 0v2H5Z"/>'
    ]
];
?>

<input
    type="checkbox"
    class="admin-nav-state"
    id="admin-navigation-toggle"
    aria-label="Toggle administration navigation"
>

<label
    class="admin-nav-toggle"
    for="admin-navigation-toggle"
>
    <span aria-hidden="true">&#9776;</span>
    <span>Menu</span>
</label>

<aside class="admin-sidebar">

    <a class="admin-sidebar-account"
       href="admin.php"
       aria-label="WikiPlant home">

        <span class="admin-avatar">
            <?= $sidebarEscape($sidebarInitial) ?>
        </span>

        <span><?= $sidebarEscape($sidebarUsername) ?></span>

    </a>

    <nav class="admin-side-nav" aria-label="Administration navigation">

        <?php foreach ($sidebarLinks as $link): ?>
            <?php $active = $adminSidebarActive === $link['key']; ?>

            <a
                class="admin-side-link <?= $active ? 'is-active' : '' ?>"
                href="<?= $sidebarEscape($link['url']) ?>"
                <?= $active ? 'aria-current="page"' : '' ?>
            >
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <?= $link['icon'] ?>
                </svg>

                <span><?= $sidebarEscape($link['label']) ?></span>
            </a>

        <?php endforeach; ?>

    </nav>

    <div class="admin-sidebar-bottom">

        <a class="admin-side-link" href="index.php">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M14 5h5v14h-5M4 12h14m-8-6-6 6 6 6"/>
            </svg>
            <span>View website</span>
        </a>

        <form action="logout.php" method="post">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= $sidebarEscape($_SESSION['csrf_token'] ?? '') ?>"
            >

            <button class="admin-side-link" type="submit">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M10 5H5v14h5m-2-7h12m-5-6 6 6-6 6"/>
                </svg>
                <span>Log out</span>
            </button>

        </form>

    </div>

</aside>

<label
    class="admin-nav-backdrop"
    for="admin-navigation-toggle"
    aria-label="Close administration navigation"
></label>






