<?php
/** Displays the enquiry form and rate-limit feedback. */
require_once __DIR__ . '/includes/session.php';
requireActiveMemberSession();
require_once __DIR__ . '/includes/db_connect.inc';
require_once __DIR__ . '/includes/enquiry_rate_limit.inc';

$enquiryValues = $_SESSION['enquiry_form_values'] ?? [];
$enquiryError = $_SESSION['enquiry_form_error'] ?? '';
unset($_SESSION['enquiry_form_values'], $_SESSION['enquiry_form_error']);

$enquiryIpHash = getEnquiryIpHash();

try {
    if (isEnquiryBlocked($conn, $enquiryIpHash)) {
        mysqli_close($conn);
        renderEnquiryBlockedPage();
        exit;
    }
} catch (Throwable $e) {
    error_log('Enquiry rate-limit error: ' . $e->getMessage());
    renderSiteStatusPage(500, 'Enquiry temporarily unavailable', 'Please try again later.', 'index.php', 'Back to Home');
}

mysqli_close($conn);
?>
<?php
$pageTitle = 'Enquiry - WikiPlant';
$bodyClass = 'contribution-page account-page account-enquiry';
$cssVersion = 'account-paper-1';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Enquiry form for WikiPlant website">
    <meta name="keywords" content="enquiries, support">
    <meta name="author" content="Terry Lin Zhen Bin">

    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>

    <link
        rel="stylesheet"
        href="css/style.css?v=<?= urlencode($cssVersion) ?>"
    >
</head>

<body class="<?= htmlspecialchars($bodyClass, ENT_QUOTES, 'UTF-8') ?>">

<?php include __DIR__ . '/includes/header.inc'; ?>

<main class="page_main contribution-main account-main">

    <div class="page-header account-intro">
        <a class="account-logo" href="index.php" aria-label="WikiPlant home">
            <img src="images/logo.png" alt="WikiPlant logo">
        </a>

        <h1 id="account-title">WikiPlant Enquiry Form</h1>

        <p>Ask any question you want about our website or plant categories!</p>

        <p class="hint">
            Fields marked with <span class="req">*</span> are required.
        </p>

        <div class="account-divider" aria-hidden="true">
            <span></span>
        </div>
    </div>

    <form
        class="record-form account-form"
        method="post"
        action="enquiry_process.php"
    >
        <?php if ($enquiryError !== ''): ?>
            <p class="admin-message account-form-message" role="alert">
                <?= htmlspecialchars($enquiryError, ENT_QUOTES, 'UTF-8') ?>
            </p>
        <?php endif; ?>
        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
        >
        <fieldset>
            <legend>User Information</legend>

            <div class="field-row field-row-two">
                <div class="field-group">
                    <label for="firstName">
                        First Name <span class="req">*</span>
                    </label>

                    <input
                        type="text"
                        id="firstName"
                        name="firstName"
                        value="<?= htmlspecialchars($enquiryValues['firstName'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        pattern="[A-Za-z ]+"
                        maxlength="25"
                        title="Maximum 25 alphabetical characters only"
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
                        value="<?= htmlspecialchars($enquiryValues['lastName'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        pattern="[A-Za-z ]+"
                        maxlength="25"
                        title="Maximum 25 alphabetical characters only"
                        required
                    >
                </div>
            </div>

            <div class="field-row field-row-two">
                <div class="field-group">
                    <label for="email">
                        Email Address <span class="req">*</span>
                    </label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?= htmlspecialchars($enquiryValues['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="name@domain.com"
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
                        value="<?= htmlspecialchars($enquiryValues['phoneNumber'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        pattern="\d{9,15}"
                        maxlength="15"
                        title="9-15 digits"
                        placeholder="e.g. 0123456789"
                        required
                    >
                </div>
            </div>
        </fieldset>

        <fieldset>
            <legend>Enquiry Details</legend>

            <div class="field-group">
                <label for="categories">
                    Enquiry Category <span class="req">*</span>
                </label>

                <select id="categories" name="categories" required>
                    <option value="" disabled <?= empty($enquiryValues['categories']) ? 'selected' : '' ?>>
                        -- Select Product / Service --
                    </option>
                    <option value="families" <?= ($enquiryValues['categories'] ?? '') === 'families' ? 'selected' : '' ?>>Plant Families</option>
                    <option value="genera" <?= ($enquiryValues['categories'] ?? '') === 'genera' ? 'selected' : '' ?>>Plant Genera</option>
                    <option value="species" <?= ($enquiryValues['categories'] ?? '') === 'species' ? 'selected' : '' ?>>Plant Species</option>
                    <option value="identification" <?= ($enquiryValues['categories'] ?? '') === 'identification' ? 'selected' : '' ?>>Identification Tool</option>
                    <option value="others" <?= ($enquiryValues['categories'] ?? '') === 'others' ? 'selected' : '' ?>>Others / General Support</option>
                </select>
            </div>

            <div class="field-group">
                <label for="description">
                    Comments / Questions <span class="req">*</span>
                </label>

                <textarea
                    id="description"
                    name="problem_review"
                    rows="5"
                    cols="40"
                    maxlength="1000"
                    placeholder="Write down your questions or comments here..."
                    required
                ><?= htmlspecialchars($enquiryValues['problem_review'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>
        </fieldset>

        <div class="form-actions">
            <button type="submit" class="btn btn-submit">Submit</button>
            <button type="reset" class="btn btn-reset">Clear Form</button>
        </div>
    </form>

</main>

<?php include __DIR__ . '/includes/footer.inc'; ?>

</body>
</html>

