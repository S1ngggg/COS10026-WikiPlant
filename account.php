<?php
/** Authenticated user account profile, password and contribution functions. */
require_once __DIR__ . '/includes/session.php';
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

function account_text(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$section = $_GET['section'] ?? 'profile';
if (!in_array($section, ['profile', 'password', 'contributions'], true)) {
    $section = 'profile';
}
$sections = [
    'profile' => ['Edit Profile', 'Update your information'],
    'password' => ['Change Password', 'Account security'],
    'contributions' => ['My Contributions', 'Your plant records'],
];
$error = '';
$success = '';
$user = null;
$contributions = [];
$profilePicture = 'images/default-avatar.svg';

try {
    require __DIR__ . '/includes/db_connect.inc';
    $userId = (int) $_SESSION['user_id'];
    $stmt = mysqli_prepare($conn, 'SELECT username, email, phone, address, password, profile_picture FROM `user` WHERE user_id = ?');
    if (!$stmt) throw new RuntimeException('Unable to prepare account query.');
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    if (!mysqli_stmt_execute($stmt)) throw new RuntimeException('Unable to load account.');
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$user) {
        unset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['profile_picture']);
        header('Location: login.php');
        exit;
    }

    $profilePicture = normalizeProfilePicturePath($user['profile_picture'] ?? null);
    $_SESSION['profile_picture'] = $profilePicture;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $sessionToken = $_SESSION['csrf_token'] ?? null;
        $submittedToken = $_POST['csrf_token'] ?? null;

        if (
            !is_string($sessionToken) ||
            !is_string($submittedToken) ||
            !hash_equals($sessionToken, $submittedToken)
        ) {
            http_response_code(403);
            $error = 'Your form has expired. Please refresh this page and try again.';
        } elseif ($section === 'profile') {
            $input = [];
            foreach (['username', 'email', 'phone', 'address'] as $field) {
                $input[$field] = is_string($_POST[$field] ?? null) ? trim($_POST[$field]) : '';
            }
            if (!preg_match('/\A[A-Za-z0-9_]{1,25}\z/', $input['username'])) {
                $error = 'Username must be 1-25 letters, numbers or underscores.';
            } elseif (strlen($input['email']) > 100 || !filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
                $error = 'Please enter a valid email address (up to 100 characters).';
            } elseif (strlen($input['phone']) > 15 || ($input['phone'] !== '' && !preg_match('/\A[0-9+() -]+\z/', $input['phone']))) {
                $error = 'Please enter a valid phone number (up to 15 characters).';
            } elseif (strlen($input['address']) > 2000) {
                $error = 'Address must be no more than 2000 bytes.';
            } else {
                $stmt = mysqli_prepare($conn, 'SELECT user_id FROM `user` WHERE (username = ? OR email = ?) AND user_id <> ? LIMIT 1');
                if (!$stmt) throw new RuntimeException('Unable to prepare duplicate check.');
                mysqli_stmt_bind_param($stmt, 'ssi', $input['username'], $input['email'], $userId);
                if (!mysqli_stmt_execute($stmt)) throw new RuntimeException('Unable to check account details.');
                mysqli_stmt_store_result($stmt);
                $duplicate = mysqli_stmt_num_rows($stmt) > 0;
                mysqli_stmt_close($stmt);
                if ($duplicate) {
                    $error = 'This username or email address is already in use.';
                } else {
                    $newProfilePicture = $profilePicture;
                    $uploadedProfilePath = '';
                    $oldProfilePath = $profilePicture;

                    if (isset($_FILES['profile_picture']) && ($_FILES['profile_picture']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                        $profileUpload = $_FILES['profile_picture'];
                        if (!is_array($profileUpload) || ($profileUpload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                            $error = 'Please choose a valid profile picture.';
                        } elseif (($profileUpload['size'] ?? 0) > 2 * 1024 * 1024) {
                            $error = 'Profile picture must be 2 MB or smaller.';
                        } elseif (!is_uploaded_file((string) ($profileUpload['tmp_name'] ?? ''))) {
                            $error = 'Please choose a valid profile picture.';
                        } else {
                            $imageInfo = @getimagesize((string) $profileUpload['tmp_name']);
                            $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file((string) $profileUpload['tmp_name']);
                            $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                            if ($imageInfo === false || !isset($extensions[$mimeType])) {
                                $error = 'Profile picture must be a JPG, PNG or WebP image.';
                            } else {
                                $profileDirectory = __DIR__ . '/images/profiles';
                                if (!is_dir($profileDirectory) && !mkdir($profileDirectory, 0755, true) && !is_dir($profileDirectory)) {
                                    $error = 'Unable to prepare profile picture storage.';
                                } else {
                                    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mimeType];
                                    $uploadedProfilePath = $profileDirectory . '/' . $filename;
                                    if (!move_uploaded_file((string) $profileUpload['tmp_name'], $uploadedProfilePath)) {
                                        $error = 'Unable to save your profile picture. Please try again.';
                                    } else {
                                        $newProfilePicture = 'images/profiles/' . $filename;
                                    }
                                }
                            }
                        }
                    }

                    if ($error === '') {
                    $stmt = mysqli_prepare($conn, 'UPDATE `user` SET username = ?, email = ?, phone = ?, address = ?, profile_picture = ? WHERE user_id = ?');
                    if (!$stmt) throw new RuntimeException('Unable to prepare profile update.');
                    mysqli_stmt_bind_param($stmt, 'sssssi', $input['username'], $input['email'], $input['phone'], $input['address'], $newProfilePicture, $userId);
                    if (!mysqli_stmt_execute($stmt)) throw new RuntimeException('Unable to update profile.');
                    mysqli_stmt_close($stmt);
                    if ($uploadedProfilePath !== '' && $oldProfilePath !== 'images/default-avatar.svg') {
                        $oldFile = __DIR__ . '/' . $oldProfilePath;
                        if (is_file($oldFile)) {
                            unlink($oldFile);
                        }
                    }
                    $_SESSION['username'] = $input['username'];
                    $_SESSION['profile_picture'] = $newProfilePicture;
                    $profilePicture = $newProfilePicture;
                    $input['profile_picture'] = $newProfilePicture;
                    $success = 'Your profile has been updated.';
                    }
                }
            }
            $user = array_merge($user, $input);
        } elseif ($section === 'password') {
            $current = $_POST['current_password'] ?? '';
            $new = $_POST['new_password'] ?? '';
            $confirm = $_POST['confirm_password'] ?? '';
            if (!is_string($current) || !password_verify($current, $user['password'])) {
                $error = 'Your current password is incorrect.';
            } elseif (!is_string($new) || !preg_match('/\A(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9]).{8,15}\z/u', $new)) {
                $error = 'Use 8-15 characters with an uppercase letter, a lowercase letter and a number.';
            } elseif ($new !== $confirm) {
                $error = 'The new passwords do not match.';
            } elseif (password_verify($new, $user['password'])) {
                $error = 'Please choose a different password from your current one.';
            } else {
                $hash = password_hash($new, PASSWORD_DEFAULT);
                $stmt = mysqli_prepare($conn, 'UPDATE `user` SET password = ? WHERE user_id = ?');
                if (!$stmt) throw new RuntimeException('Unable to prepare password update.');
                mysqli_stmt_bind_param($stmt, 'si', $hash, $userId);
                if (!mysqli_stmt_execute($stmt)) throw new RuntimeException('Unable to update password.');
                mysqli_stmt_close($stmt);
                session_regenerate_id(true);
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                $success = 'Your password has been changed.';
            }
        }
    }

        // Load contributions belonging to the logged-in user.
    if ($section === 'contributions') {
        $contributionStmt = mysqli_prepare(
            $conn,
            'SELECT contribute_id, plant_name, plant_category,
                    other_category, status, submitted_at
             FROM `contribute`
             WHERE user_id = ?
             ORDER BY submitted_at DESC'
        );

        if (!$contributionStmt) {
            throw new RuntimeException('Unable to prepare contributions query.');
        }

        mysqli_stmt_bind_param($contributionStmt, 'i', $userId);

        if (!mysqli_stmt_execute($contributionStmt)) {
            mysqli_stmt_close($contributionStmt);
            throw new RuntimeException('Unable to load contributions.');
        }

        mysqli_stmt_bind_result(
            $contributionStmt,
            $contributeId,
            $plantName,
            $plantCategory,
            $otherCategory,
            $status,
            $submittedAt
        );

        while (mysqli_stmt_fetch($contributionStmt)) {
            $contributions[] = [
                'contribute_id' => $contributeId,
                'plant_name' => $plantName,
                'plant_category' => $plantCategory,
                'other_category' => $otherCategory,
                'status' => $status,
                'submitted_at' => $submittedAt
            ];
        }

        mysqli_stmt_close($contributionStmt);
    }
    mysqli_close($conn);
} catch (Throwable $exception) {
    error_log('Account error: ' . $exception->getMessage());
    http_response_code(500);
    $error = 'Your account could not be loaded or saved. Please try again later.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Manage your WikiPlant account and personal information.">
    <meta name="author" content="WikiPlant Project Team">
    <title><?= account_text($sections[$section][0]) ?> - WikiPlant</title>
    <link rel="stylesheet" href="css/style.css?v=member-account-1">
    <meta name="keywords" content="WikiPlant, plants, biodiversity, account">
</head>
<body class="member-account-page">
<?php include __DIR__ . '/includes/header.inc'; ?>
<main class="member-account-main">
    <div class="member-account-intro">
        <img class="member-profile-photo" src="<?= account_text($profilePicture) ?>" alt="<?= account_text($_SESSION['username'] ?? 'Member') ?> profile picture">
        <p class="member-eyebrow">A LITTLE SPACE OF YOUR OWN</p>
        <h1>My Account<span>.</span></h1>
        <p>Welcome back, <?= account_text($_SESSION['username'] ?? 'Member') ?>. Keep growing with WikiPlant.</p>
    </div>
    <div class="member-account-layout">
        <nav class="member-account-nav" aria-label="Account">
            <?php foreach ($sections as $key => $labels): ?>
            <a href="account.php?section=<?= $key ?>" <?= $key === $section ? 'aria-current="page"' : '' ?>>
                <strong><?= $labels[0] ?></strong><small><?= $labels[1] ?></small>
            </a>
            <?php endforeach; ?>
            <a class="member-home-link" href="index.php">&#8592; Back to home</a>
            <form action="logout.php" method="post"><input type="hidden" name="csrf_token" value="<?= account_text($_SESSION['csrf_token']) ?>"><button type="submit" class="member-logout">Logout &#8618;</button></form>
        </nav>
        <section class="member-account-card" aria-labelledby="member-section-title">
            <p class="member-eyebrow"><?= account_text($sections[$section][1]) ?></p>
            <h2 id="member-section-title"><?= account_text($sections[$section][0]) ?></h2>
            <?php if ($error): ?><p class="member-message member-error" role="alert"><?= account_text($error) ?></p><?php endif; ?>
            <?php if ($success): ?><p class="member-message" role="status"><?= account_text($success) ?></p><?php endif; ?>
            <?php if ($user && $section === 'profile'): ?>
            <p class="member-section-copy">A few details to keep your account up to date.</p>
            <form method="post" action="account.php?section=profile" enctype="multipart/form-data" class="member-form">
                <input type="hidden" name="csrf_token" value="<?= account_text($_SESSION['csrf_token']) ?>">
                <div class="member-field-pair">
                    <label>Username<input name="username" value="<?= account_text($user['username']) ?>" maxlength="25" pattern="[A-Za-z0-9_]+" autocomplete="username" required></label>
                    <label>Email address<input type="email" name="email" value="<?= account_text($user['email']) ?>" maxlength="100" autocomplete="email" required></label>
                </div>
                <label>Phone number<input type="tel" name="phone" pattern="[0-9+\(\) \-]+" value="<?= account_text($user['phone'] ?? '') ?>" maxlength="15" autocomplete="tel"></label>
                <label>Address<textarea name="address" rows="3" maxlength="2000" autocomplete="street-address"><?= account_text($user['address'] ?? '') ?></textarea></label>
                <label>Profile picture<input type="file" name="profile_picture" accept="image/jpeg,image/png,image/webp" aria-describedby="profile-picture-help"></label>
                <p id="profile-picture-help" class="member-help">Optional. JPG, PNG or WebP, up to 2 MB. Leave blank to keep your current picture.</p>
                <div class="member-form-footer"><span>Your details stay with your account.</span><button class="member-primary" type="submit">Save Changes &#8594;</button></div>
            </form>
            <?php elseif ($user && $section === 'password'): ?>
            <p class="member-section-copy">Use a unique password to keep your account secure.</p>
            <form method="post" action="account.php?section=password" class="member-form">
                <input type="hidden" name="csrf_token" value="<?= account_text($_SESSION['csrf_token']) ?>">
                <label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label>
                <label>New password<input type="password" name="new_password" minlength="8" maxlength="15" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9]).{8,15}" aria-describedby="password-help" autocomplete="new-password" required></label>
                <p id="password-help" class="member-help">8-15 characters, with at least one uppercase letter, one lowercase letter and one number.</p>
                <label>Confirm new password<input type="password" name="confirm_password" minlength="8" maxlength="15" autocomplete="new-password" required></label>
                <div class="member-form-footer"><button class="member-primary" type="submit">Change Password &#8594;</button></div>
            </form>
            <?php elseif ($user && $section === 'contributions'): ?>

    <?php if (empty($contributions)): ?>

        <div class="member-empty">
            <h3>Your field notes start here.</h3>
            <p>You have not submitted any plant contributions yet.</p>
            <a href="contribute.php" class="member-primary">
                Submit a Plant Contribution &#8594;
            </a>
        </div>

    <?php else: ?>

        <p class="member-section-copy">
            Here are the plant contributions submitted through your account.
        </p>

        <div class="member-contributions-list">

            <?php foreach ($contributions as $contribution): ?>

                <article class="member-contribution-item">

                    <h3>
                        <?= account_text($contribution['plant_name']) ?>
                    </h3>

                    <p>
                        <strong>Category:</strong>
                        <?= account_text($contribution['plant_category']) ?>

                        <?php if ($contribution['plant_category'] === 'Others'
                            && !empty($contribution['other_category'])): ?>
                            (<?= account_text($contribution['other_category']) ?>)
                        <?php endif; ?>
                    </p>

                    <p>
                        <strong>Submitted:</strong>
                        <?= account_text($contribution['submitted_at']) ?>
                    </p>

                    <p>
                        <strong>Status:</strong>
                        <?= account_text(ucfirst($contribution['status'])) ?>
                    </p>

                </article>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

<?php endif; ?>
    </div>
</main>
<?php include __DIR__ . '/includes/footer.inc'; ?>
</body>
</html>

