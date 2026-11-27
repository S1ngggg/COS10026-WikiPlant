
<?php
require_once __DIR__ . '/includes/session.php';

if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/includes/db_connect.inc.php';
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

function user_management_url(): string {
    return defined('WIKIPLANT_EMBEDDED_USER_MANAGEMENT') ? 'admin.php?table=user' : 'manage_users.php';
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
        http_response_code(403);
        exit('Invalid security token. Please refresh the page.');
    }

    $action = $_POST['action'] ?? '';

    $transactionActive = false;

    try {

        // CREATE USER
        if ($action === 'create') {

            $username = trim((string)($_POST['username'] ?? ''));
            $email = trim((string)($_POST['email'] ?? ''));
            $phone = trim((string)($_POST['phone'] ?? ''));
            $address = trim((string)($_POST['address'] ?? ''));
            $password = $_POST['password'] ?? '';

            if (
                $username === '' ||
                strlen($username) > 25 ||
                !preg_match('/\A[a-zA-Z0-9_]+\z/', $username)
            ) {
                throw new RuntimeException('Username must contain 1-25 letters, numbers or underscores.');
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL) ||
                strlen($email) > 100) {
                throw new RuntimeException('Please enter a valid email address.');
            }

            if (!is_string($password) ||
                !preg_match('/\A(?=.*[0-9])(?=.*[a-z])(?=.*[A-Z]).{8,15}\z/u', $password)) {
                throw new RuntimeException('Password must be 8-15 characters with uppercase, lowercase and a number.');
            }

            if (strlen($phone) > 15) {
                throw new RuntimeException('Phone number must not exceed 15 characters.');
            }

            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = mysqli_prepare(
                $conn,
                'INSERT INTO `user`
                (username, password, email, phone, address)
                VALUES (?, ?, ?, ?, ?)'
            );

            mysqli_stmt_bind_param(
                $stmt,
                'sssss',
                $username,
                $passwordHash,
                $email,
                $phone,
                $address
            );

            if (!mysqli_begin_transaction($conn)) {
                throw new RuntimeException('Unable to start transaction.');
            }
            $transactionActive = true;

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
            $username = trim((string)($_POST['username'] ?? ''));
            $email = trim((string)($_POST['email'] ?? ''));
            $phone = trim((string)($_POST['phone'] ?? ''));
            $address = trim((string)($_POST['address'] ?? ''));
            $password = $_POST['password'] ?? '';

            if (!$userId || $userId < 1) {
                throw new RuntimeException('Invalid user ID.');
            }

            if (
                $username === '' ||
                strlen($username) > 25 ||
                !preg_match('/\A[a-zA-Z0-9_]+\z/', $username)
            ) {
                throw new RuntimeException('Invalid username.');
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL) ||
                strlen($email) > 100) {
                throw new RuntimeException('Please enter a valid email address.');
            }

            if (strlen($phone) > 15) {
                throw new RuntimeException('Phone number must not exceed 15 characters.');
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
            'SELECT user_id, username, email, phone, address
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
            $editAddress
        );

        if (mysqli_stmt_fetch($stmt)) {
            $editUser = [
                'user_id' => $editUserId,
                'username' => $editUsername,
                'email' => $editEmail,
                'phone' => $editPhone,
                'address' => $editAddress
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

$result = mysqli_query(
    $conn,
    'SELECT user_id, username, email, phone, address, created_at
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

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - WikiPlant</title>
    <link rel="stylesheet" href="css/style.css?v=user-management-20261120">
</head>

<body class="admin-page admin-user-management">
<div class="admin-shell">

    
    <?php
$adminSidebarActive = defined('WIKIPLANT_EMBEDDED_USER_MANAGEMENT') ? 'user' : 'manage-users';
$adminSidebarMode = 'database';
require 'includes/admin_sidebar.inc.php';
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

            <a class="admin-site-link" href="admin.php">
                Back to Database Tables
            </a>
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

            <form method="post" action="<?= user_escape(user_management_url()) ?>">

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
                        <input type="text" id="username" name="username"
                            maxlength="25" required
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
                        <input type="text" id="phone" name="phone"
                            maxlength="15"
                            placeholder="Enter phone number"
                            value="<?= user_escape($editUser['phone'] ?? '') ?>">
                    </div>

                    <div class="admin-user-field admin-user-address">
                        <label for="address">Address</label>
                        <textarea id="address" name="address" rows="3"
                            placeholder="Enter residential address"><?= user_escape($editUser['address'] ?? '') ?></textarea>
                    </div>

                    <div class="admin-user-field admin-user-password">
                        <label for="password">
                            <?= $editUser
                                ? 'New Password (leave blank to keep current password)'
                                : 'Password' ?>
                        </label>

                        <input type="password" id="password" name="password"
                            <?= $editUser ? '' : 'required' ?>
                            autocomplete="new-password"
                            placeholder="<?= $editUser ? 'Enter new password if changing' : 'Enter password' ?>">

                        <?php if (!$editUser): ?>
                            <small>Password must meet the registration password requirements.</small>
                        <?php endif; ?>
                    </div>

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
                                <td colspan="7">No users found.</td>
                            </tr>
                        <?php endif; ?>

                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?= (int)$user['user_id'] ?></td>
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





        </main>
    </div>
</body>
</html>
