<?php
/** Handles user and administrator authentication. */
require_once __DIR__ . '/includes/session.php';

$pageTitle = 'Login - WikiPlant';
$bodyClass = 'contribution-page account-page account-login';
$cssVersion = 'account-paper-1';

$loginError = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token before processing login credentials.
    if (!csrfTokenMatches($_POST['csrf_token'] ?? '')) {
        renderSiteStatusPage(403, 'Security check expired', 'Please refresh the page and try again.', 'login.php', 'Return to Login');
    }

    require_once __DIR__ . '/includes/db_connect.inc';

    $usernameInput = $_POST['loginId'] ?? '';
    $passwordInput = $_POST['loginPassword'] ?? '';
    $username = is_string($usernameInput) ? trim($usernameInput) : '';
    $password = is_string($passwordInput) ? $passwordInput : '';

    if ($username === '' || $password === '') {
        $loginError = 'Please enter your username and password.';
    } else {
        $adminSql = 'SELECT admin_id, username, password
                     FROM `admin`
                     WHERE LOWER(username) = LOWER(?)
                     LIMIT 1';
        $adminStmt = mysqli_prepare($conn, $adminSql);

        if ($adminStmt === false) {
            error_log('Unable to prepare admin login query: ' . mysqli_error($conn));
            $loginError = 'Login is unavailable. Please try again.';
        } else {
            mysqli_stmt_bind_param($adminStmt, 's', $username);

            if (!mysqli_stmt_execute($adminStmt)) {
                error_log('Unable to execute admin login query: ' . mysqli_stmt_error($adminStmt));
                $loginError = 'Login is unavailable. Please try again.';
                mysqli_stmt_close($adminStmt);
            } else {
                $adminId = 0;
                $adminUsername = '';
                $adminPassword = '';

                mysqli_stmt_bind_result(
                    $adminStmt,
                    $adminId,
                    $adminUsername,
                    $adminPassword
                );

                $validAdminLogin = false;
                $adminPasswordIsHashed = false;

                if (mysqli_stmt_fetch($adminStmt) && is_string($adminPassword)) {
                    $adminPasswordIsHashed = !empty(password_get_info($adminPassword)['algo']);
                    // The assignment specifies that the default administrator
                    // credentials are not case-sensitive.
                    $normalizedAdminPassword = strtolower($password);

                    $validAdminLogin = $adminPasswordIsHashed
                        ? password_verify($normalizedAdminPassword, $adminPassword)
                        : hash_equals(
                            strtolower($adminPassword),
                            $normalizedAdminPassword
                        );
                }
                mysqli_stmt_close($adminStmt);

                if ($validAdminLogin && !$adminPasswordIsHashed) {
                    $passwordHash = password_hash(
                        $normalizedAdminPassword,
                        PASSWORD_DEFAULT
                    );
                    $upgradeStmt = mysqli_prepare(
                        $conn,
                        'UPDATE `admin` SET password = ? WHERE admin_id = ?'
                    );

                    if ($upgradeStmt === false) {
                        error_log('Unable to prepare admin password upgrade: ' . mysqli_error($conn));
                        $loginError = 'Login is unavailable. Please try again.';
                    } else {
                        mysqli_stmt_bind_param($upgradeStmt, 'si', $passwordHash, $adminId);
                        if (!mysqli_stmt_execute($upgradeStmt)) {
                            error_log('Unable to upgrade admin password: ' . mysqli_stmt_error($upgradeStmt));
                            $loginError = 'Login is unavailable. Please try again.';
                        }
                        mysqli_stmt_close($upgradeStmt);
                    }
                }

                if ($validAdminLogin && $loginError === '') {
                    mysqli_close($conn);

                    session_regenerate_id(true);
                    unset($_SESSION['user_id'], $_SESSION['profile_picture']);
                    $_SESSION['admin_id'] = $adminId;
                    $_SESSION['username'] = $adminUsername;

                    header('Location: admin.php');
                    exit;
                }
            }
        }

        if ($loginError === '') {
            $sql = 'SELECT user_id, username, password, profile_picture
                    FROM `user`
                    WHERE username = ?
                    LIMIT 1';

            $stmt = mysqli_prepare($conn, $sql);

            if ($stmt === false) {
                error_log('Unable to prepare login query: ' . mysqli_error($conn));
                $loginError = 'Login is unavailable. Please try again.';
            } else {
                mysqli_stmt_bind_param($stmt, 's', $username);

                if (!mysqli_stmt_execute($stmt)) {
                    error_log('Unable to execute login query: ' . mysqli_stmt_error($stmt));
                    $loginError = 'Login is unavailable. Please try again.';
                } else {
                    $userId = 0;
                    $dbUsername = '';
                    $passwordHash = '';
                    $dbProfilePicture = '';

                    mysqli_stmt_bind_result(
                        $stmt,
                        $userId,
                        $dbUsername,
                        $passwordHash,
                        $dbProfilePicture
                    );

                    $validLogin = false;

                    if (mysqli_stmt_fetch($stmt) && is_string($passwordHash)) {
                        $validLogin = password_verify($password, $passwordHash);
                    }

                    if ($validLogin) {
                        mysqli_stmt_close($stmt);
                        mysqli_close($conn);

                        session_regenerate_id(true);
                        unset($_SESSION['admin_id']);
                        $_SESSION['user_id'] = $userId;
                        $_SESSION['username'] = $dbUsername;
                        $_SESSION['profile_picture'] = normalizeProfilePicturePath($dbProfilePicture);

                        header('Location: index.php');
                        exit;
                    }

                    $loginError = 'Incorrect username or password.';
                }

                mysqli_stmt_close($stmt);
            }
        }
    }

    mysqli_close($conn);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description" content="Sign in to your WikiPlant account.">
    <meta name="author" content="WikiPlant Project Team">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>

    <link
        rel="stylesheet"
        href="css/style.css?v=<?= urlencode($cssVersion) ?>"
    >
    <meta name="keywords" content="WikiPlant, plants, biodiversity, login">
</head>

<body class="<?= htmlspecialchars($bodyClass, ENT_QUOTES, 'UTF-8') ?>">

<?php include __DIR__ . '/includes/header.inc'; ?>

<main class="page_main contribution-main account-main">
    <div class="page-header account-intro">
        <a class="account-logo" href="index.php" aria-label="WikiPlant home">
            <img src="images/logo.png" alt="WikiPlant logo">
        </a>

        <h1 id="account-title">Welcome Back.</h1>

        <p>Login to continue to your WikiPlant account. Admins can sign in here too.</p>

        <div class="account-divider" aria-hidden="true">
            <span></span>
        </div>
    </div>

    <form action="login.php" method="post" class="record-form account-form">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
        <?php if ($loginError !== ''): ?>
        <p class="member-message member-error" role="alert"><?= htmlspecialchars($loginError, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <fieldset>
            <legend>Your Account</legend>
            <div class="field-group">
                <label for="loginId">Username <span class="req">*</span></label>
                <input type="text" id="loginId" name="loginId" value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>" autocomplete="username" maxlength="25" required>
            </div>
            <div class="field-group">
                <label for="loginPassword">Password <span class="req">*</span></label>
                <input type="password" id="loginPassword" name="loginPassword" autocomplete="current-password" required>
            </div>
        </fieldset>
        <div class="form-actions"><button type="submit" class="btn btn-submit">Login</button></div>
        <p class="form-prompt">New to WikiPlant? <a href="register.php">Create an account</a></p>
    </form>
</main>
<?php include __DIR__ . '/includes/footer.inc'; ?>
</body>
</html>

