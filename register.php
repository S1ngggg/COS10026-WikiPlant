<?php
/** Displays the user registration form. */
require_once __DIR__ . '/includes/session.php'; ?>

<?php
$pageTitle = 'Register - WikiPlant';
$bodyClass = 'contribution-page account-page account-register';
$cssVersion = 'account-paper-1';
$oldValues = $_SESSION['register_form_values'] ?? [];
$formError = $_SESSION['register_form_error'] ?? '';
unset($_SESSION['register_form_values'], $_SESSION['register_form_error']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description" content="Create a new WikiPlant user account.">
    <meta name="author" content="WikiPlant Project Team">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>

    <link rel="stylesheet" href="css/style.css?v=<?= urlencode($cssVersion) ?>">
    <meta name="keywords" content="WikiPlant, plants, biodiversity, register">
</head>

<body class="<?= htmlspecialchars($bodyClass, ENT_QUOTES, 'UTF-8') ?>">

<?php include __DIR__ . '/includes/header.inc'; ?>

<main class="page_main contribution-main account-main">

    <div class="page-header account-intro">
        <a class="account-logo" href="index.php" aria-label="WikiPlant home">
            <img src="images/logo.png" alt="WikiPlant logo">
        </a>

        <h1 id="account-title">Create an Account.</h1>

        <p>Join WikiPlant and help grow our plant database.</p>

        <div class="account-divider" aria-hidden="true">
            <span></span>
        </div>
    </div>

    <?php if ($formError !== ''): ?>
        <p class="admin-message account-form-message" role="alert">
            <?= htmlspecialchars($formError, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endif; ?>

    <form class="record-form account-form" action="register_process.php" method="post" enctype="multipart/form-data">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
        >

        <fieldset>
            <legend>Personal Details</legend>

            
            <div class="field-row field-row-two">

                <div class="field-group">
                    <label for="firstName">
                        First Name <span class="req">*</span>
                    </label>

                    <input
                        type="text"
                        id="firstName"
                        name="firstName"
                        value="<?= htmlspecialchars($oldValues['firstName'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        pattern="[A-Za-z\s]+"
                        maxlength="25"
                        title="Alphabetical characters only"
                        required
                    >
                </div>

                <div class="field-group">
                    <label for="lastName">
                        Last Name <span class="req">*</span>
                    </label>

                    <input
                        type="text"
                        id="lastName"
                        name="lastName"
                        value="<?= htmlspecialchars($oldValues['lastName'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        pattern="[A-Za-z\s]+"
                        maxlength="25"
                        title="Alphabetical characters only"
                        required
                    >
                </div>

            </div>

            <div class="field-row field-row-two">

                <div class="field-group">
                    <label for="regEmail">
                        Email Address <span class="req">*</span>
                    </label>

                    <input
                        type="email"
                        id="regEmail"
                        name="regEmail"
                        value="<?= htmlspecialchars($oldValues['regEmail'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="eg: abc@gmail.com"
                        maxlength="100"
                        required
                    >
                </div>

                <div class="field-group">
                    <label for="phoneNumber">
                        Phone Number <span class="req">*</span>
                    </label>

                    <input
                        type="tel"
                        id="phoneNumber"
                        name="phoneNumber"
                        value="<?= htmlspecialchars($oldValues['phoneNumber'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        pattern="\d{9,15}"
                        maxlength="15"
                        placeholder="eg: 0123456789"
                        title="Enter 9 to 15 digits"
                        required
                    >
                </div>

            </div>

            <div class="field-group">
                <label for="profilePicture">
                    Profile Picture <span class="optional">(optional)</span>
                </label>

                <input
                    type="file"
                    id="profilePicture"
                    name="profilePicture"
                    accept="image/jpeg,image/png,image/webp"
                    aria-describedby="profile-picture-help"
                >

                <p id="profile-picture-help" class="member-help">
                    JPG, PNG or WebP only, maximum 2 MB. A default avatar is used if no picture is selected.
                </p>
            </div>
        </fieldset>

        <fieldset>
            <legend>Address</legend>

            <div class="field-group">
                <label for="streetAddress">
                    Street Address <span class="req">*</span>
                </label>

                <input
                    type="text"
                    id="streetAddress"
                    name="streetAddress"
                        value="<?= htmlspecialchars($oldValues['streetAddress'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    maxlength="40"
                    required
                >
            </div>

            <div class="field-row">

                <div class="field-group">
                    <label for="cityTown">
                        City / Town <span class="req">*</span>
                    </label>

                    <input
                        type="text"
                        id="cityTown"
                        name="cityTown"
                        value="<?= htmlspecialchars($oldValues['cityTown'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        maxlength="20"
                        required
                    >
                </div>

                <div class="field-group">
                    <label for="state">
                        State <span class="req">*</span>
                    </label>

                    <select id="state" name="state" required>
                        <option value="">-- Select State --</option>
                        <option value="Johor" <?= (($oldValues['state'] ?? '') === 'Johor') ? 'selected' : '' ?>>Johor</option>
                        <option value="Kedah" <?= (($oldValues['state'] ?? '') === 'Kedah') ? 'selected' : '' ?>>Kedah</option>
                        <option value="Kelantan" <?= (($oldValues['state'] ?? '') === 'Kelantan') ? 'selected' : '' ?>>Kelantan</option>
                        <option value="Melaka" <?= (($oldValues['state'] ?? '') === 'Melaka') ? 'selected' : '' ?>>Melaka</option>
                        <option value="Negeri Sembilan" <?= (($oldValues['state'] ?? '') === 'Negeri Sembilan') ? 'selected' : '' ?>>Negeri Sembilan</option>
                        <option value="Pahang" <?= (($oldValues['state'] ?? '') === 'Pahang') ? 'selected' : '' ?>>Pahang</option>
                        <option value="Penang" <?= (($oldValues['state'] ?? '') === 'Penang') ? 'selected' : '' ?>>Penang</option>
                        <option value="Perak" <?= (($oldValues['state'] ?? '') === 'Perak') ? 'selected' : '' ?>>Perak</option>
                        <option value="Perlis" <?= (($oldValues['state'] ?? '') === 'Perlis') ? 'selected' : '' ?>>Perlis</option>
                        <option value="Sabah" <?= (($oldValues['state'] ?? '') === 'Sabah') ? 'selected' : '' ?>>Sabah</option>
                        <option value="Sarawak" <?= (($oldValues['state'] ?? '') === 'Sarawak') ? 'selected' : '' ?>>Sarawak</option>
                        <option value="Selangor" <?= (($oldValues['state'] ?? '') === 'Selangor') ? 'selected' : '' ?>>Selangor</option>
                        <option value="Terengganu" <?= (($oldValues['state'] ?? '') === 'Terengganu') ? 'selected' : '' ?>>Terengganu</option>
                        <option value="WP" <?= (($oldValues['state'] ?? '') === 'WP') ? 'selected' : '' ?>>Federal Territories</option>
                    </select>
                </div>

                <div class="field-group">
                    <label for="postcode">
                        Postcode <span class="req">*</span>
                    </label>

                    <input
                        type="text"
                        id="postcode"
                        name="postcode"
                        value="<?= htmlspecialchars($oldValues['postcode'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        pattern="\d{5}"
                        maxlength="5"
                        title="Enter 5 digits"
                        required
                    >
                </div>

            </div>
        </fieldset>

        <fieldset>
            <legend>Account Security</legend>

            <div class="field-group">
                <label for="logUser">
                    Username <span class="req">*</span>
                </label>

                <input
                    type="text"
                    id="logUser"
                    name="logUser"
                        value="<?= htmlspecialchars($oldValues['logUser'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    pattern="[A-Za-z\s]+"
                    maxlength="10"
                    title="Letters and spaces only, up to 10 characters"
                    required
                >
            </div>

            <div class="field-row field-row-two">

                <div class="field-group">
                    <label for="regPassword">
                        Password <span class="req">*</span>
                    </label>

                    <input
                        type="password"
                        id="regPassword"
                        name="regPassword"
                        pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,15}"
                        title="8-15 characters, at least 1 uppercase, 1 lowercase, 1 digit"
                        minlength="8"
                        maxlength="15"
                        required
                    >
                </div>

                <div class="field-group">
                    <label for="confirmPassword">
                        Confirm Password <span class="req">*</span>
                    </label>

                    <input
                        type="password"
                        id="confirmPassword"
                        name="confirmPassword"
                        minlength="8"
                        maxlength="15"
                        required
                    >
                </div>

            </div>
        </fieldset>

        <div class="form-actions">
            <button type="submit" class="btn btn-submit">
                Register
            </button>

            <button type="reset" class="btn btn-reset">
                Reset
            </button>
        </div>

        <p class="form-prompt">
            Already have an account?
            <a href="login.php">Login here</a>
        </p>

    </form>

</main>

<?php include __DIR__ . '/includes/footer.inc'; ?>

</body>
</html>
