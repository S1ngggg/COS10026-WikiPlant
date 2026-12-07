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

function account_delete_profile_picture_if_unused(mysqli $conn, string $picturePath): void
{
    if (!isCustomProfilePicturePath($picturePath)) return;
    $stmt = null;
    try {
        $stmt = mysqli_prepare($conn, 'SELECT (SELECT COUNT(*) FROM `user` WHERE profile_picture = ?) + (SELECT COUNT(*) FROM `register` WHERE profile_picture = ?)');
        if (!$stmt || !mysqli_stmt_bind_param($stmt, 'ss', $picturePath, $picturePath) || !mysqli_stmt_execute($stmt)) {
            throw new RuntimeException('Unable to check profile-picture references.');
        }
        if (!mysqli_stmt_bind_result($stmt, $references) || !mysqli_stmt_fetch($stmt)) {
            throw new RuntimeException('Unable to read profile-picture references.');
        }
        if ((int) $references === 0) {
            $file = __DIR__ . '/' . $picturePath;
            if (is_file($file) && !unlink($file)) error_log('Unable to remove unused profile picture: ' . $picturePath);
        }
    } catch (Throwable $exception) {
        error_log('Profile picture cleanup skipped: ' . $exception->getMessage());
    } finally {
        if ($stmt instanceof mysqli_stmt) mysqli_stmt_close($stmt);
    }
}

$section = $_GET['section'] ?? 'profile';
if (!in_array($section, ['profile', 'password', 'contributions', 'messages'], true)) {
    $section = 'profile';
}
$sections = [
    'profile' => ['Edit Profile', 'Update your information'],
    'password' => ['Change Password', 'Account security'],
    'contributions' => ['My Contributions', 'Your plant records'],
    'messages' => ['My Messages', 'Your enquiries, comments and replies'],
];
$error = '';
$success = '';
$user = null;
$contributions = [];
$enquiries = [];
$comments = [];
$enquiryReplies = [];
$commentReplies = [];
$profilePicture = 'images/default-avatar.svg';
$uploadedProfilePath = '';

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
            if (!preg_match('/\A[A-Za-z ]{1,10}\z/', $input['username'])) {
                $error = 'Username must contain only letters and spaces, up to 10 characters.';
            } elseif (strcasecmp($input['username'], 'Admin') === 0) {
                $error = 'Admin is reserved and cannot be used as a user username.';
            } elseif (strlen($input['email']) > 100 || !filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
                $error = 'Please enter a valid email address (up to 100 characters).';
            } elseif ($input['phone'] !== '' && !preg_match('/\A[0-9]{9,15}\z/', $input['phone'])) {
                $error = 'Phone number must contain 9-15 digits.';
            } elseif (mb_strlen($input['address'], 'UTF-8') > 2000) {
                $error = 'Address must be no more than 2000 characters.';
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
                    // The database now owns the new upload; do not remove it in the error handler.
                    $uploadedProfilePath = '';
                    if ($newProfilePicture !== $oldProfilePath) {
                        account_delete_profile_picture_if_unused($conn, $oldProfilePath);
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

    if ($section === 'messages') {
        $enquiryStmt = mysqli_prepare(
            $conn,
            'SELECT enquiry_id, category, comments, status, submitted_at
             FROM `enquiry` WHERE user_id = ? ORDER BY submitted_at DESC'
        );
        if (!$enquiryStmt) throw new RuntimeException('Unable to prepare enquiries query.');
        mysqli_stmt_bind_param($enquiryStmt, 'i', $userId);
        if (!mysqli_stmt_execute($enquiryStmt)) throw new RuntimeException('Unable to load enquiries.');
        $enquiryResult = mysqli_stmt_get_result($enquiryStmt);
        while ($row = mysqli_fetch_assoc($enquiryResult)) {
            $enquiries[] = $row;
        }
        mysqli_stmt_close($enquiryStmt);

        $commentStmt = mysqli_prepare(
            $conn,
            'SELECT m.comment_id,
                    COALESCE(c.plant_name, m.observation_name) AS observation_name,
                    m.commenter_name, m.comment_text, m.created_at,
                    m.moderation_status, c.status AS contribution_status
             FROM `comment` m
             LEFT JOIN `contribute` c
                 ON c.contribute_id = m.contribute_id
             WHERE m.user_id = ?
             ORDER BY m.created_at DESC, m.comment_id DESC'
        );
        if (!$commentStmt) throw new RuntimeException('Unable to prepare comments query.');
        mysqli_stmt_bind_param($commentStmt, 'i', $userId);
        if (!mysqli_stmt_execute($commentStmt)) throw new RuntimeException('Unable to load comments.');
        $commentResult = mysqli_stmt_get_result($commentStmt);
        while ($row = mysqli_fetch_assoc($commentResult)) {
            $comments[] = $row;
        }
        mysqli_stmt_close($commentStmt);

        $replyStmt = mysqli_prepare(
            $conn,
            'SELECT r.enquiry_id, r.reply_text, r.created_at, a.username
             FROM `enquiry_reply` r
             INNER JOIN `enquiry` e ON e.enquiry_id = r.enquiry_id
             INNER JOIN `admin` a ON a.admin_id = r.admin_id
             WHERE e.user_id = ? ORDER BY r.created_at ASC, r.enquiry_reply_id ASC'
        );
        if (!$replyStmt) throw new RuntimeException('Unable to prepare enquiry replies query.');
        mysqli_stmt_bind_param($replyStmt, 'i', $userId);
        if (!mysqli_stmt_execute($replyStmt)) throw new RuntimeException('Unable to load enquiry replies.');
        $replyResult = mysqli_stmt_get_result($replyStmt);
        while ($row = mysqli_fetch_assoc($replyResult)) {
            $enquiryReplies[(int) $row['enquiry_id']][] = $row;
        }
        mysqli_stmt_close($replyStmt);

        $replyStmt = mysqli_prepare(
            $conn,
            'SELECT r.comment_id, r.reply_text, r.created_at, a.username, r.is_public
             FROM `comment_reply` r
             INNER JOIN `comment` c ON c.comment_id = r.comment_id
             INNER JOIN `admin` a ON a.admin_id = r.admin_id
             WHERE c.user_id = ? ORDER BY r.created_at ASC, r.comment_reply_id ASC'
        );
        if (!$replyStmt) throw new RuntimeException('Unable to prepare comment replies query.');
        mysqli_stmt_bind_param($replyStmt, 'i', $userId);
        if (!mysqli_stmt_execute($replyStmt)) throw new RuntimeException('Unable to load comment replies.');
        $replyResult = mysqli_stmt_get_result($replyStmt);
        while ($row = mysqli_fetch_assoc($replyResult)) {
            $commentReplies[(int) $row['comment_id']][] = $row;
        }
        mysqli_stmt_close($replyStmt);
    }
    mysqli_close($conn);
} catch (Throwable $exception) {
    if ($uploadedProfilePath !== '' && is_file($uploadedProfilePath)) {
        unlink($uploadedProfilePath);
    }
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
                    <label>Username<input name="username" value="<?= account_text($user['username']) ?>" maxlength="10" pattern="[A-Za-z ]+" title="Letters and spaces only, up to 10 characters" autocomplete="username" required></label>
                    <label>Email address<input type="email" name="email" value="<?= account_text($user['email']) ?>" maxlength="100" autocomplete="email" required></label>
                </div>
                <label>Phone number<input type="tel" name="phone" pattern="[0-9]{9,15}" title="9-15 digits" value="<?= account_text($user['phone'] ?? '') ?>" maxlength="15" autocomplete="tel"></label>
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

            <?php elseif ($user && $section === 'messages'): ?>
            <p class="member-section-copy">Your enquiries remain private. Community comments become public only after administrator approval. Removed and rejected comments are retained here as personal history.</p>

            <div class="member-message-group">
                <h3>My Enquiries</h3>
                <?php if (empty($enquiries)): ?>
                    <p class="member-help">You have not submitted any enquiries while logged in yet.</p>
                <?php else: ?>
                    <div class="member-contributions-list">
                    <?php foreach ($enquiries as $enquiry): ?>
                        <article class="member-contribution-item">
                            <h4><?= account_text(ucfirst($enquiry['category'])) ?> enquiry</h4>
                            <p><?= nl2br(account_text($enquiry['comments'])) ?></p>
                            <p><strong>Submitted:</strong> <?= account_text($enquiry['submitted_at']) ?> · <strong>Status:</strong> <?= account_text(ucfirst($enquiry['status'])) ?></p>
                            <?php foreach ($enquiryReplies[(int) $enquiry['enquiry_id']] ?? [] as $reply): ?>
                                <div class="member-admin-reply"><strong>Admin <?= account_text($reply['username']) ?></strong><span><?= account_text($reply['created_at']) ?></span><p><?= nl2br(account_text($reply['reply_text'])) ?></p></div>
                            <?php endforeach; ?>
                        </article>
                    <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="member-message-group">
                <h3>My Comments</h3>
                <?php if (empty($comments)): ?>
                    <p class="member-help">You have not submitted any comments while logged in yet.</p>
                <?php else: ?>
                    <div class="member-contributions-list">
                    <?php foreach ($comments as $comment): ?>
                        <article class="member-contribution-item">
                            <h4><?= account_text($comment['observation_name']) ?></h4>
                            <p><?= nl2br(account_text($comment['comment_text'])) ?></p>
                            <p><strong>Submitted:</strong> <?= account_text($comment['created_at']) ?></p>

<?php
    $commentStatus = $comment['moderation_status'];
    $isVisible = $commentStatus === 'approved'
        && $comment['contribution_status'] === 'approved';

    $statusNotes = [
        'private' => 'Private message.',
        'pending' => 'Awaiting administrator approval.',
        'approved' => $isVisible
            ? 'Visible in the community discussion.'
            : 'The associated contribution is no longer public.',
        'rejected' => 'This comment was not approved.',
        'removed' => 'This comment is no longer public.'
    ];
?>

<p>
    <strong>Status:</strong>
    <span class="member-comment-status member-comment-status-<?= account_text($commentStatus) ?>">
        <?= account_text(ucfirst($commentStatus)) ?>
    </span>
</p>

<p class="member-help">
    <?= account_text($statusNotes[$commentStatus] ?? 'Unavailable.') ?>
</p>
                            <?php foreach ($commentReplies[(int) $comment['comment_id']] ?? [] as $reply): ?>
                                <div class="member-admin-reply">
                                    <strong>Admin - <?= (int) $reply['is_public'] === 1 ? 'Public reply' : 'Private reply' ?></strong>
                                    <span><?= account_text($reply['created_at']) ?></span>
                                    <p><?= nl2br(account_text($reply['reply_text'])) ?></p>
                                </div>
                            <?php endforeach; ?>
                        </article>
                    <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

<?php endif; ?>
    </div>
</main>
<?php include __DIR__ . '/includes/footer.inc'; ?>
</body>
</html>

