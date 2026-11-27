<?php
require_once __DIR__ . '/includes/session.php';

// Only accept form submissions using POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit('Please submit the enquiry form first.');
}

// Return validation failures to the original form in its normal site layout.
$reject = static function ($message) {
    $safeFields = ['firstName', 'lastName', 'email', 'phoneNumber', 'categories', 'problem_review'];
    $values = [];
    foreach ($safeFields as $field) {
        $value = $_POST[$field] ?? '';
        $values[$field] = is_string($value) ? $value : '';
    }
    $_SESSION['enquiry_form_values'] = $values;
    $_SESSION['enquiry_form_error'] = $message;
    header('Location: enquiry.php');
    exit;
};

// Validate CSRF token before processing form data.
$sessionToken = $_SESSION['csrf_token'] ?? null;
$submittedToken = $_POST['csrf_token'] ?? '';

if (
    !is_string($sessionToken) ||
    !is_string($submittedToken) ||
    !hash_equals($sessionToken, $submittedToken)
) {
    $reject('Invalid security token. Please refresh the page and try again.');
}
// Receive and validate form data types
$inputFields = [
    'firstName',
    'lastName',
    'email',
    'phoneNumber',
    'categories',
    'problem_review'
];

$values = [];

foreach ($inputFields as $field) {
    $value = $_POST[$field] ?? '';

    if (!is_string($value)) {
        $reject('Invalid form input.');
    }

    $values[$field] = trim($value);
}

$firstName = $values['firstName'];
$lastName = $values['lastName'];
$email = $values['email'];
$phoneNumber = $values['phoneNumber'];
$category = $values['categories'];
$comments = $values['problem_review'];

// Validate first name
if (!preg_match('/\A[A-Za-z ]{1,25}\z/', $firstName)) {
    $reject('Please enter a valid first name.');
}

// Validate last name
if (!preg_match('/\A[A-Za-z ]{1,25}\z/', $lastName)) {
    $reject('Please enter a valid last name.');
}

// Validate email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)
    || strlen($email) > 100) {
    $reject('Please enter a valid email address.');
}

// Validate phone number
if (!preg_match('/\A[0-9]{1,10}\z/', $phoneNumber)) {
    $reject('Please enter a valid phone number.');
}

// Validate enquiry category
$allowedCategories = [
    'families',
    'genera',
    'species',
    'identification',
    'others'
];

if (!in_array($category, $allowedCategories, true)) {
    $reject('Please select a valid enquiry category.');
}

// Validate comments
if ($comments === '') {
    $reject('Please enter your question or comment.');
}

// Connect to MySQL Database
require_once __DIR__ . '/includes/db_connect.inc.php';
require_once __DIR__ . '/includes/enquiry_rate_limit.inc.php';

$enquiryIpHash = getEnquiryIpHash();

try {
    if (!recordEnquirySubmission($conn, $enquiryIpHash)) {
        mysqli_close($conn);
        renderEnquiryBlockedPage();
        exit;
    }
} catch (Throwable $e) {
    error_log('Enquiry rate-limit error: ' . $e->getMessage());

    mysqli_close($conn);
    $reject('Unable to process your enquiry. Please try again later.');
}
try {
    // Prepare SQL INSERT statement
    $sql = "INSERT INTO `enquiry`
        (`first_name`, `last_name`, `email`,
         `phone_number`, `category`, `comments`)
        VALUES (?, ?, ?, ?, ?, ?)";

    $stmt = mysqli_prepare($conn, $sql);

    // Bind form data
    mysqli_stmt_bind_param(
        $stmt,
        "ssssss",
        $firstName,
        $lastName,
        $email,
        $phoneNumber,
        $category,
        $comments
    );

    // Save data into the database
    if (!mysqli_stmt_execute($stmt)) {
        throw new mysqli_sql_exception('Unable to save enquiry.');
    }

    // Close statement
    mysqli_stmt_close($stmt);

} catch (mysqli_sql_exception $e) {
    error_log("Enquiry database error: " . $e->getMessage());

    $reject('Unable to save your enquiry. Please try again.');
}

// Close database connection
mysqli_close($conn);

$pageTitle = 'Enquiry Submitted - WikiPlant';
$bodyClass = 'contribution-page account-page account-enquiry';
$cssVersion = 'account-paper-1';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="css/style.css?v=<?= urlencode($cssVersion) ?>">
</head>

<body class="<?= htmlspecialchars($bodyClass, ENT_QUOTES, 'UTF-8') ?>">

    <?php include __DIR__ . '/includes/header.inc'; ?>

    <main class="page_main contribution-main account-main">

        <div class="page-header account-intro">
            <h1>Enquiry Submitted.</h1>

            <p>
                Thank you for contacting WikiPlant.
                Your enquiry has been successfully saved.
            </p>

            <div class="account-divider" aria-hidden="true">
                <span></span>
            </div>
        </div>

        <div class="form-actions">
            <a href="index.php" class="btn btn-submit">Back to Home</a>
            <a href="enquiry.php" class="btn btn-reset">Submit Another Enquiry</a>
        </div>

    </main>

    <?php include __DIR__ . '/includes/footer.inc'; ?>

</body>
</html>


