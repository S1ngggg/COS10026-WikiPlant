<?php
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
        'key' => 'plant',
        'label' => 'Plants',
        'url' => 'admin.php?table=plant',
        'icon' => '<path d="M12 21v-9m0 4c-5 0-8-3-8-8 5 0 8 3 8 8Zm0-3c0-5 3-8 8-8 0 5-3 8-8 8Z"/>'
    ],
    [
        'key' => 'user',
        'label' => 'Users',
        'url' => 'admin.php?table=user',
        'icon' => '<circle cx="9" cy="8" r="3"/><path d="M3 20v-2a6 6 0 0 1 12 0v2H3Zm13-9a3 3 0 1 0 0-6m1 9a5 5 0 0 1 4 5"/>'
    ],
    [
        'key' => 'manage-users',
        'label' => 'User Management',
        'url' => 'manage_users.php',
        'icon' => '<circle cx="9" cy="8" r="3"/><path d="M3 20v-2a6 6 0 0 1 12 0v2H3"/><path d="M19 14v6m-3-3h6"/>'
    ],
    [
        'key' => 'manage-plants',
        'label' => 'Plants Management',
        'url' => 'manage_plants.php',
        'icon' => '<path d="M12 21v-9m0 4c-5 0-8-3-8-8 5 0 8 3 8 8Zm0-3c0-5 3-8 8-8 0 5-3 8-8 8Z"/>'
    ],
    [
        'key' => 'register',
        'label' => 'Registrations',
        'url' => $adminSidebarMode === 'records'
            ? 'view_register.php'
            : 'admin.php?table=register',
        'icon' => '<rect x="4" y="5" width="16" height="15" rx="1"/><path d="M8 3v4m8-4v4M4 10h16m-11 4h2m3 0h2m-7 3h2"/>'
    ],
    [
        'key' => 'contribute',
        'label' => 'Contributions',
        'url' => $adminSidebarMode === 'records'
            ? 'view_contribute.php'
            : 'admin.php?table=contribute',
        'icon' => '<path d="M4 20h16M6 17l1-9 5-4 5 4 1 9H6Zm3-7h6m-6 4h6"/>'
    ],
    [
        'key' => 'enquiry',
        'label' => 'Enquiries',
        'url' => $adminSidebarMode === 'records'
            ? 'view_enquiry.php'
            : 'admin.php?table=enquiry',
        'icon' => '<path d="M4 5h16v12H9l-5 4V5Zm4 4h8m-8 4h5"/>'
    ],
    [
        'key' => 'admin',
        'label' => 'Admins',
        'url' => 'admin.php?table=admin',
        'icon' => '<circle cx="12" cy="8" r="3"/><path d="M5 20v-2a7 7 0 0 1 14 0v2H5Z"/>'
    ]
];
?>

<aside class="admin-sidebar">

    <a class="admin-sidebar-account"
       href="index.php"
       aria-label="WikiPlant home">

        <span class="admin-avatar">
            <?= $sidebarEscape($sidebarInitial) ?>
        </span>

        <span>
            <?= $sidebarEscape($sidebarUsername) ?>
        </span>

    </a>

    <nav class="admin-side-nav" aria-label="Administration navigation">

        <?php foreach ($sidebarLinks as $link): ?>

            <?php
            $active = $adminSidebarActive === $link['key'];
            ?>

            <a
                class="admin-side-link <?= $active ? 'is-active' : '' ?>"
                href="<?= $sidebarEscape($link['url']) ?>"
                <?= $active ? 'aria-current="page"' : '' ?>
            >

                <svg viewBox="0 0 24 24"
                     aria-hidden="true">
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
