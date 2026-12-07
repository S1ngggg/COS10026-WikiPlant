<?php
/** Protected administrator module for creating and managing user accounts. */
require_once __DIR__ . '/includes/session.php';

if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/includes/db_connect.inc';
require_once __DIR__ . '/includes/admin_activity_logger.php';

$adminId = filter_var($_SESSION['admin_id'], FILTER_VALIDATE_INT);

if (!$adminId || $adminId < 1) {
    unset($_SESSION['admin_id'], $_SESSION['username']);
    header('Location: login.php');
    exit;
}

// Verify that the administrator still exists and retrieve the database username.
$adminCheck = mysqli_prepare(
    $conn,
    'SELECT admin_id, username FROM `admin` WHERE admin_id = ? LIMIT 1'
);

mysqli_stmt_bind_param($adminCheck, 'i', $adminId);
mysqli_stmt_execute($adminCheck);
mysqli_stmt_bind_result($adminCheck, $verifiedAdminId, $adminUsername);

if (!mysqli_stmt_fetch($adminCheck)) {
    mysqli_stmt_close($adminCheck);
    unset($_SESSION['admin_id'], $_SESSION['username']);
    header('Location: login.php');
    exit;
}
mysqli_stmt_close($adminCheck);
function user_escape($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function user_profile_picture_path($value): string
{
    return normalizeProfilePicturePath($value);
}

function user_management_url(): string {
    if (defined('WIKIPLANT_VIEW_REGISTER')) {
        return 'view_register.php';
    }

    return defined('WIKIPLANT_EMBEDDED_USER_MANAGEMENT') ? 'admin.php?table=user' : 'manage_users.php';
}

function user_post_string(string $key): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value)) {
        throw new RuntimeException('Invalid form input.');
    }
    return trim($value);
}

function redirect_users(): void
{
    header('Location: ' . user_management_url());
    exit;
}

$message = '';
$error = '';
$editUser = null;

// Process form submissions.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $sessionToken = $_SESSION['csrf_token'] ?? null;
    $submittedToken = $_POST['csrf_token'] ?? null;

    if (
        !is_string($sessionToken) ||
        !is_string($submittedToken) ||
        !hash_equals($sessionToken, $submittedToken)
    ) {
        renderSiteStatusPage(403, 'Security check expired', 'Please refresh the page and try again.', user_management_url(), 'Return to User Management');
    }

    $action = $_POST['action'] ?? '';

    $transactionActive = false;
    $uploadedProfileFile = null;

    try {

        // CREATE USER
        if ($action === 'create') {

            $username = user_post_string('username');
            $email = user_post_string('email');
            $phone = user_post_string('phone');
            $address = user_post_string('address');
            $password = $_POST['password'] ?? '';

            if (
                $username === '' ||
                !preg_match('/\A[A-Za-z ]{1,10}\z/', $username)
            ) {
                throw new RuntimeException('Username must contain only letters and spaces, up to 10 characters.');
            }

            if (strcasecmp($username, 'Admin') === 0) {
                throw new RuntimeException('Admin is reserved and cannot be used as a user username.');
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL) ||
                strlen($email) > 100) {
                throw new RuntimeException('Please enter a valid email address.');
            }

            if (!is_string($password) ||
                !preg_match('/\A(?=.*[0-9])(?=.*[a-z])(?=.*[A-Z]).{8,15}\z/u', $password)) {
                throw new RuntimeException('Password must be 8-15 characters with uppercase, lowercase and a number.');
            }

            if ($phone !== '' && !preg_match('/\A[0-9]{9,15}\z/', $phone)) {
                throw new RuntimeException('Phone number must contain 9-15 digits.');
            }
            if (mb_strlen($address, 'UTF-8') > 2000) {
                throw new RuntimeException('Address must be no more than 2000 characters.');
            }

            $profileUpload = $_FILES['profile_picture'] ?? null;
            if ($profileUpload !== null && !is_array($profileUpload)) {
                throw new RuntimeException('Invalid profile picture upload.');
            }

            $profileUploadProvided = is_array($profileUpload)
                && (($profileUpload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE);
            $allowedProfileImages = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
            ];
            $profileMime = '';

            if ($profileUploadProvided) {
                $uploadError = $profileUpload['error'] ?? UPLOAD_ERR_NO_FILE;
                $uploadSize = $profileUpload['size'] ?? 0;
                $uploadTempPath = $profileUpload['tmp_name'] ?? '';

                if ($uploadError !== UPLOAD_ERR_OK || !is_int($uploadSize) || $uploadSize < 1 || $uploadSize > 2 * 1024 * 1024) {
                    throw new RuntimeException('Profile picture must be a valid image of 2 MB or smaller.');
                }

                if (!is_string($uploadTempPath) || !is_uploaded_file($uploadTempPath)) {
                    throw new RuntimeException('Invalid profile picture upload.');
                }

                $profileMime = (new finfo(FILEINFO_MIME_TYPE))->file($uploadTempPath);
                if (!is_string($profileMime) || !isset($allowedProfileImages[$profileMime]) || getimagesize($uploadTempPath) === false) {
                    throw new RuntimeException('Profile picture must be a valid JPG, PNG or WebP image.');
                }
            }

            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            if (!mysqli_begin_transaction($conn)) {
                throw new RuntimeException('Unable to start transaction.');
            }
            $transactionActive = true;

            $profilePicturePath = 'images/default-avatar.svg';
            if ($profileUploadProvided) {
                $profileDirectory = __DIR__ . '/images/profiles';
                if (!is_dir($profileDirectory) && !mkdir($profileDirectory, 0755, true) && !is_dir($profileDirectory)) {
                    throw new RuntimeException('Unable to prepare profile picture storage.');
                }

                $profileFilename = bin2hex(random_bytes(16)) . '.' . $allowedProfileImages[$profileMime];
                $uploadedProfileFile = $profileDirectory . '/' . $profileFilename;
                if (!move_uploaded_file((string) $profileUpload['tmp_name'], $uploadedProfileFile)) {
                    throw new RuntimeException('Unable to save the profile picture.');
                }
                $profilePicturePath = 'images/profiles/' . $profileFilename;
            }

            $stmt = mysqli_prepare(
                $conn,
                'INSERT INTO `user`
                (username, password, email, phone, address, profile_picture)
                VALUES (?, ?, ?, ?, ?, ?)'
            );

            mysqli_stmt_bind_param(
                $stmt,
                'ssssss',
                $username,
                $passwordHash,
                $email,
                $phone,
                $address,
                $profilePicturePath
            );

            if (!mysqli_stmt_execute($stmt)) {
                if (mysqli_stmt_errno($stmt) === 1062) {
                    throw new RuntimeException('Username or email already exists.');
                }
                throw new RuntimeException('Unable to create user.');
            }

            $newUserId = mysqli_insert_id($conn);

            if (!admin_log_activity(
                $conn,
                $adminId,
                $adminUsername,
                'User Management',
                'CREATE',
                'User',
                $newUserId,
                'Created user: ' . $username
            )) {
                throw new RuntimeException('Unable to record user creation.');
            }

            if (!mysqli_commit($conn)) {
                throw new RuntimeException('Unable to complete user creation.');
            }
            $transactionActive = false;

            mysqli_stmt_close($stmt);
            $_SESSION['user_management_message'] = 'User created successfully.';
            redirect_users();
        }

        // UPDATE USER
        elseif ($action === 'update') {

            $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
            $username = user_post_string('username');
            $email = user_post_string('email');
            $phone = user_post_string('phone');
            $address = user_post_string('address');
            $password = $_POST['password'] ?? '';

            if (!$userId || $userId < 1) {
                throw new RuntimeException('Invalid user ID.');
            }

            if (
                $username === '' ||
                !preg_match('/\A[A-Za-z ]{1,10}\z/', $username)
            ) {
                throw new RuntimeException('Username must contain only letters and spaces, up to 10 characters.');
            }

            if (strcasecmp($username, 'Admin') === 0) {
                throw new RuntimeException('Admin is reserved and cannot be used as a user username.');
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL) ||
                strlen($email) > 100) {
                throw new RuntimeException('Please enter a valid email address.');
            }

            if ($phone !== '' && !preg_match('/\A[0-9]{9,15}\z/', $phone)) {
                throw new RuntimeException('Phone number must contain 9-15 digits.');
            }
            if (mb_strlen($address, 'UTF-8') > 2000) {
                throw new RuntimeException('Address must be no more than 2000 characters.');
            }

            if ($password !== '') {

                if (!is_string($password) ||
                    !preg_match('/\A(?=.*[0-9])(?=.*[a-z])(?=.*[A-Z]).{8,15}\z/u', $password)) {
                    throw new RuntimeException('New password must be 8-15 characters with uppercase, lowercase and a number.');
                }

                $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                $stmt = mysqli_prepare(
                    $conn,
                    'UPDATE `user`
                     SET username = ?, email = ?, phone = ?,
                         address = ?, password = ?
                     WHERE user_id = ?'
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    'sssssi',
                    $username,
                    $email,
                    $phone,
                    $address,
                    $passwordHash,
                    $userId
                );

            } else {

                $stmt = mysqli_prepare(
                    $conn,
                    'UPDATE `user`
                     SET username = ?, email = ?, phone = ?,
                         address = ?
                     WHERE user_id = ?'
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    'ssssi',
                    $username,
                    $email,
                    $phone,
                    $address,
                    $userId
                );
            }

            if (!mysqli_begin_transaction($conn)) {
                throw new RuntimeException('Unable to start transaction.');
            }
            $transactionActive = true;

            if (!mysqli_stmt_execute($stmt)) {
                if (mysqli_stmt_errno($stmt) === 1062) {
                    throw new RuntimeException('Username or email already exists.');
                }
                throw new RuntimeException('Unable to update user.');
            }

            if (mysqli_stmt_affected_rows($stmt) === 0) {
                // Zero can mean unchanged values or a missing record.
                $check = mysqli_prepare(
                    $conn,
                    'SELECT user_id FROM `user` WHERE user_id = ?'
                );
                mysqli_stmt_bind_param($check, 'i', $userId);
                mysqli_stmt_execute($check);
                mysqli_stmt_store_result($check);
                $exists = mysqli_stmt_num_rows($check) === 1;
                mysqli_stmt_close($check);

                if (!$exists) {
                    throw new RuntimeException('User not found.');
                }
            }

            if (!admin_log_activity(
                $conn,
                $adminId,
                $adminUsername,
                'User Management',
                'UPDATE',
                'User',
                $userId,
                'Updated user: ' . $username
            )) {
                throw new RuntimeException('Unable to record user update.');
            }

            if (!mysqli_commit($conn)) {
                throw new RuntimeException('Unable to complete user update.');
            }
            $transactionActive = false;
            mysqli_stmt_close($stmt);
            $_SESSION['user_management_message'] = 'User updated successfully.';
            redirect_users();
        }

                // DELETE USER
        elseif ($action === 'delete') {

            $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);

            if (!$userId || $userId < 1) {
                throw new RuntimeException('Invalid user ID.');
            }

            if (!mysqli_begin_transaction($conn)) {
                throw new RuntimeException('Unable to start transaction.');
            }
            $transactionActive = true;

            // Retrieve username before deleting the user.
            $lookup = mysqli_prepare(
                $conn,
                'SELECT username FROM `user` WHERE user_id = ? LIMIT 1 FOR UPDATE'
            );

            mysqli_stmt_bind_param($lookup, 'i', $userId);
            mysqli_stmt_execute($lookup);
            mysqli_stmt_bind_result($lookup, $deletedUsername);

            $userExists = mysqli_stmt_fetch($lookup);
            mysqli_stmt_close($lookup);

            if (!$userExists) {
                throw new RuntimeException('User not found.');
            }

            // Keep the public Contributor page in sync with account deletion.
            // The contribution rows are retained as admin audit history, but are
            // no longer public once their owner account has been deleted.
            $detachPlants = mysqli_prepare(
                $conn,
                "UPDATE plant p
                 JOIN contribute c
                 ON p.source_contribute_id = c.contribute_id
                 SET p.source_contribute_id = NULL
                 WHERE c.user_id = ? AND c.status = 'approved'"
            );

            if (!$detachPlants) {
                throw new RuntimeException('Unable to prepare plant update.');
            }

            mysqli_stmt_bind_param($detachPlants, 'i', $userId);

            if (!mysqli_stmt_execute($detachPlants)) {
                throw new RuntimeException('Unable to detach plants.');
            }

            mysqli_stmt_close($detachPlants);

            $removeContributions = mysqli_prepare(
                $conn,
                "UPDATE `contribute`
                 SET status = 'removed'
                 WHERE user_id = ? AND status = 'approved'"
            );

            if (!$removeContributions) {
                throw new RuntimeException('Unable to prepare contribution removal.');
            }

            mysqli_stmt_bind_param($removeContributions, 'i', $userId);
            if (!mysqli_stmt_execute($removeContributions)) {
                mysqli_stmt_close($removeContributions);
                throw new RuntimeException('Unable to remove user contributions.');
            }
            mysqli_stmt_close($removeContributions);

            $stmt = mysqli_prepare(
                $conn,
                'DELETE FROM `user` WHERE user_id = ?'
            );

            mysqli_stmt_bind_param($stmt, 'i', $userId);

            if (!mysqli_stmt_execute($stmt)) {
                throw new RuntimeException('Unable to delete user.');
            }

            if (mysqli_stmt_affected_rows($stmt) !== 1) {
                throw new RuntimeException('User not found.');
            }

            mysqli_stmt_close($stmt);

            if (!admin_log_activity(
                $conn,
                $adminId,
                $adminUsername,
                'User Management',
                'DELETE',
                'User',
                $userId,
                'Deleted user: ' . $deletedUsername
            )) {
                throw new RuntimeException('Unable to record user deletion.');
            }

            if (!mysqli_commit($conn)) {
                throw new RuntimeException('Unable to complete user deletion.');
            }
            $transactionActive = false;

            $_SESSION['user_management_message'] = 'User deleted successfully.';
            redirect_users();
        }

        else {
            throw new RuntimeException('Invalid operation.');
        }

    } catch (Throwable $exception) {

        if ($transactionActive) {
            mysqli_rollback($conn);
            $transactionActive = false;
        }
        if (is_string($uploadedProfileFile) && is_file($uploadedProfileFile)) {
            unlink($uploadedProfileFile);
        }
        error_log('User management error: ' . $exception->getMessage());

        if (
            $exception instanceof mysqli_sql_exception &&
            (int)$exception->getCode() === 1062
        ) {
            $error = 'Username or email already exists.';
        } elseif ($exception instanceof RuntimeException) {
            $error = $exception->getMessage();
        } else {
            $error = 'An unexpected error occurred. Please try again.';
        }
    }
}

// Display one-time success message.
if (isset($_SESSION['user_management_message'])) {
    $message = $_SESSION['user_management_message'];
    unset($_SESSION['user_management_message']);
}

// Load user for editing.
if (isset($_GET['edit'])) {

    $editId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);

    if ($editId && $editId > 0) {
        $stmt = mysqli_prepare(
            $conn,
            'SELECT user_id, username, email, phone, address, profile_picture
             FROM `user` WHERE user_id = ?'
        );

        mysqli_stmt_bind_param($stmt, 'i', $editId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result(
            $stmt,
            $editUserId,
            $editUsername,
            $editEmail,
            $editPhone,
            $editAddress,
            $editProfilePicture
        );

        if (mysqli_stmt_fetch($stmt)) {
            $editUser = [
                'user_id' => $editUserId,
                'username' => $editUsername,
                'email' => $editEmail,
                'phone' => $editPhone,
                'address' => $editAddress,
                'profile_picture' => $editProfilePicture
            ];
        }

        mysqli_stmt_close($stmt);
    }

    if (!$editUser) {
        $error = 'User not found.';
    }
}

// Load all users.
$users = [];
$userSearch = trim(is_string($_GET['search'] ?? null) ? $_GET['search'] : '');

if (strlen($userSearch) > 100) {
    $error = 'Search text must not exceed 100 characters.';
} elseif ($userSearch !== '') {
    $keyword = '%' . $userSearch . '%';
    $result = mysqli_prepare(
        $conn,
        'SELECT user_id, username, email, phone, address, profile_picture, created_at
         FROM `user`
         WHERE username LIKE ? OR email LIKE ?
         ORDER BY user_id DESC'
    );
    if ($result) {
        mysqli_stmt_bind_param($result, 'ss', $keyword, $keyword);
        mysqli_stmt_execute($result);
        $queryResult = mysqli_stmt_get_result($result);
        while ($row = mysqli_fetch_assoc($queryResult)) {
            $users[] = $row;
        }
        mysqli_stmt_close($result);
    } else {
        $error = 'Unable to search user records.';
    }
} else {
    $result = mysqli_query(
        $conn,
        'SELECT user_id, username, email, phone, address, profile_picture, created_at
         FROM `user` ORDER BY user_id DESC'
    );

    if (!$result) {
        error_log('Unable to load users: ' . mysqli_error($conn));
        $error = 'Unable to load user records.';
    } else {
        while ($row = mysqli_fetch_assoc($result)) {
            $users[] = $row;
        }
    }
}

$registrationRecords = [];
$registrationResult = mysqli_query(
    $conn,
    'SELECT register_id, first_name, last_name, username, email, phone_number,
            street_address, city_town, state, postcode, registration_date
     FROM `register`
     ORDER BY register_id DESC'
);

if (!$registrationResult) {
    error_log('Unable to load registration records: ' . mysqli_error($conn));
    $error = 'Unable to load registration records.';
} else {
    while ($row = mysqli_fetch_assoc($registrationResult)) {
        $registrationRecords[] = $row;
    }
}

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Create, view, update and manage WikiPlant user accounts.">
    <meta name="author" content="WikiPlant Project Team">
    <title>User Management - WikiPlant</title>
    <link rel="stylesheet" href="css/style.css?v=user-management-20261206">
    <meta name="keywords" content="WikiPlant, plants, biodiversity, manage users">
</head>

<body class="admin-page admin-user-management">
<div class="admin-shell">

    
    <?php
$adminSidebarActive = 'user';
$adminSidebarMode = 'database';
require 'includes/admin_sidebar.inc';
?>


    <main class="admin-workspace">

        <header class="admin-table-header">
            <div>
                <p class="admin-eyebrow">WIKIPLANT ADMINISTRATION</p>
                <h1>User Management</h1>
                <p class="admin-record-count">
                    <?= count($users) ?> registered users
                </p>
            </div>

            <div class="admin-record-actions">
                <form method="get" action="<?= user_escape(user_management_url()) ?>" class="admin-record-search">
                    <label class="sr-only" for="user-search">Search registered users</label>
                    <input id="user-search" name="search" type="search" maxlength="100"
                        value="<?= user_escape($userSearch) ?>" placeholder="Search username or email">
                    <button type="submit">Search</button>
                </form>
                <a class="admin-site-link" href="<?= user_escape(user_management_url()) ?>">Refresh</a>
                <a class="admin-site-link" href="admin.php">Back to Dashboard</a>
            </div>
        </header>

        <?php if ($message !== ''): ?>
            <p class="admin-message" role="status">
                <?= user_escape($message) ?>
            </p>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <p class="admin-message" role="alert">
                <?= user_escape($error) ?>
            </p>
        <?php endif; ?>

        
        <section class="admin-table-card admin-user-form-card">

            <div class="admin-user-section-heading">
                <div>
                    <p class="admin-user-kicker">User Administration</p>
                    <h2><?= $editUser ? 'Edit User' : 'Create User' ?></h2>
                    <p>
                        <?= $editUser
                            ? 'Update the selected user account information.'
                            : 'Register a new user account in WikiPlant.' ?>
                    </p>
                </div>
            </div>

            <form method="post" action="<?= user_escape(user_management_url()) ?>" enctype="multipart/form-data">

                <input type="hidden" name="csrf_token"
                    value="<?= user_escape($_SESSION['csrf_token']) ?>">

                <input type="hidden" name="action"
                    value="<?= $editUser ? 'update' : 'create' ?>">

                <?php if ($editUser): ?>
                    <input type="hidden" name="user_id"
                        value="<?= (int)$editUser['user_id'] ?>">
                <?php endif; ?>

                <div class="admin-user-form-grid">

                    <div class="admin-user-field">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" pattern="[A-Za-z ]+"
                            maxlength="10" title="Letters and spaces only, up to 10 characters" required
                            placeholder="Enter username"
                            value="<?= user_escape($editUser['username'] ?? '') ?>">
                    </div>

                    <div class="admin-user-field">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email"
                            maxlength="100" required
                            placeholder="Enter email address"
                            value="<?= user_escape($editUser['email'] ?? '') ?>">
                    </div>

                    <div class="admin-user-field">
                        <label for="phone">Phone Number</label>
                        <input type="tel" id="phone" name="phone" pattern="[0-9]{9,15}"
                            maxlength="15" title="9-15 digits"
                            placeholder="Enter phone number"
                            value="<?= user_escape($editUser['phone'] ?? '') ?>">
                    </div>

                    <div class="admin-user-field admin-user-address">
                        <label for="address">Address</label>
                        <textarea id="address" name="address" rows="3" maxlength="2000"
                            placeholder="Enter residential address"><?= user_escape($editUser['address'] ?? '') ?></textarea>
                    </div>

                    <div class="admin-user-field admin-user-password">
                        <label for="password">
                            <?= $editUser
                                ? 'New Password (leave blank to keep current password)'
                                : 'Password' ?>
                        </label>

                        <input type="password" id="password" name="password" minlength="8" maxlength="15" pattern="(?=.*[0-9])(?=.*[a-z])(?=.*[A-Z]).{8,15}"
                            <?= $editUser ? '' : 'required' ?>
                            autocomplete="new-password"
                            placeholder="<?= $editUser ? 'Enter new password if changing' : 'Enter password' ?>">

                        <?php if (!$editUser): ?>
                            <small>Password must meet the registration password requirements.</small>
                        <?php endif; ?>
                    </div>

                    <?php if (!$editUser): ?>
                    <div class="admin-user-field">
                        <label for="profile_picture">Profile Picture (optional)</label>
                        <input type="file" id="profile_picture" name="profile_picture"
                            accept="image/jpeg,image/png,image/webp"
                            aria-describedby="profile-picture-help">
                        <small id="profile-picture-help">JPG, PNG or WebP, up to 2 MB. Leave blank to use the default avatar.</small>
                    </div>
                    <?php endif; ?>

                </div>

                <div class="admin-user-form-actions">

                    <button type="submit" class="admin-user-primary-button">
                        <?= $editUser ? 'Update User' : 'Create User' ?>
                    </button>

                    <?php if ($editUser): ?>
                        <a href="<?= user_escape(user_management_url()) ?>"
                            class="admin-user-cancel-button">
                            Cancel
                        </a>
                    <?php endif; ?>

                </div>

            </form>

        </section>


        
        <section class="admin-table-card admin-user-list-card">

            <div class="admin-user-section-heading">
                <div>
                    <p class="admin-user-kicker">Account Directory</p>
                    <h2>Registered User Accounts</h2>
                    <p>View and manage registered WikiPlant user accounts.</p>
                </div>

                <span class="admin-user-count">
                    <?= count($users) ?> Registered
                </span>
            </div>

            <div class="admin-table-scroll">

                <table class="admin-data-table">

                    <caption>Registered User Accounts</caption>

                    <thead>
                        <tr>
                            <th>User ID</th>
                            <th>Profile Picture</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Address</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (!$users): ?>
                            <tr>
                                <td colspan="8">No users found.</td>
                            </tr>
                        <?php endif; ?>

                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?= (int)$user['user_id'] ?></td>
                                <td>
                                    <img class="admin-user-avatar"
                                        src="<?= user_escape(user_profile_picture_path($user['profile_picture'] ?? null)) ?>"
                                        alt="<?= user_escape($user['username']) ?> profile picture">
                                </td>
                                <td><?= user_escape($user['username']) ?></td>
                                <td><?= user_escape($user['email']) ?></td>
                                <td><?= user_escape($user['phone']) ?></td>
                                <td><?= user_escape($user['address']) ?></td>
                                <td><?= user_escape($user['created_at']) ?></td>

                                <td>
                                    <div class="admin-user-form-actions">

                                        <a href="<?= user_escape(user_management_url() . (str_contains(user_management_url(), '?') ? '&' : '?') . 'edit=' . (int)$user['user_id']) ?>"
                                            class="admin-user-cancel-button">
                                            Edit
                                        </a>

                                        <form method="post" action="<?= user_escape(user_management_url()) ?>"
                                            >

                                            <input type="hidden" name="csrf_token"
                                                value="<?= user_escape($_SESSION['csrf_token']) ?>">

                                            <input type="hidden" name="action" value="delete">

                                            <input type="hidden" name="user_id"
                                                value="<?= (int)$user['user_id'] ?>">

                                            <button type="submit"
                                                class="admin-user-delete-button">
                                                Delete
                                            </button>

                                        </form>

                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <section class="admin-table-card admin-user-list-card">
            <div class="admin-user-section-heading">
                <div>
                    <p class="admin-user-kicker">Registration Records</p>
                    <h2>Submitted Registration Details</h2>
                    <p>Original details submitted through the public registration form.</p>
                </div>
                <span class="admin-user-count"><?= count($registrationRecords) ?> Records</span>
            </div>
            <div class="admin-table-scroll">
                <table class="admin-data-table">
                    <caption>Registration Records</caption>
                    <thead>
                        <tr>
                            <th>ID</th><th>Name</th><th>Username</th><th>Email</th><th>Phone</th>
                            <th>Address</th><th>Registration Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$registrationRecords): ?>
                            <tr><td colspan="7">No registration records found.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($registrationRecords as $registration): ?>
                            <tr>
                                <td><?= (int) $registration['register_id'] ?></td>
                                <td><?= user_escape(trim($registration['first_name'] . ' ' . $registration['last_name'])) ?></td>
                                <td><?= user_escape($registration['username']) ?></td>
                                <td><?= user_escape($registration['email']) ?></td>
                                <td><?= user_escape($registration['phone_number']) ?></td>
                                <td><?= user_escape(implode(', ', [
                                    $registration['street_address'], $registration['city_town'],
                                    $registration['state'], $registration['postcode']
                                ])) ?></td>
                                <td><?= user_escape($registration['registration_date']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>





        </main>
    </div>
</body>
</html>
