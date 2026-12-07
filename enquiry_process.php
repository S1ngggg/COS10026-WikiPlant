<?php
/** Validates and processes enquiry submissions. */
require_once __DIR__ . '/includes/session.php';
requireActiveMemberSession();

// Only accept form submissions using POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    renderSiteStatusPage(405, 'Enquiry form required', 'Please submit the enquiry form before opening this page.', 'enquiry.php', 'Go to Enquiry');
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
if (!csrfTokenMatches($_POST['csrf_token'] ?? '')) {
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
if (!preg_match('/\A[0-9]{9,15}\z/', $phoneNumber)) {
    $reject('Phone Number must contain 9-15 digits.');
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

if (!mb_check_encoding($comments, 'UTF-8')
    || mb_strlen($comments, 'UTF-8') > 1000) {
    $reject('Please enter a valid question or comment of no more than 1000 characters.');
}

// Connect to MySQL Database
require_once __DIR__ . '/includes/db_connect.inc';
require_once __DIR__ . '/includes/enquiry_rate_limit.inc';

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
    $ownerUserId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;
    $sql = "INSERT INTO `enquiry`
        (`user_id`, `first_name`, `last_name`, `email`,
         `phone_number`, `category`, `comments`)
        VALUES (NULLIF(?, 0), ?, ?, ?, ?, ?, ?)";

    $stmt = mysqli_prepare($conn, $sql);

    // Bind form data
    mysqli_stmt_bind_param(
        $stmt,
        "issssss",
        $ownerUserId,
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

$statusPageTitle = 'Enquiry Submitted - WikiPlant';
$statusHeading = 'Enquiry Submitted.';
$statusMessage = 'Thank you for contacting WikiPlant. Your enquiry has been successfully saved.';
$statusPrimaryUrl = 'index.php';
$statusPrimaryLabel = 'Back to Home';
$statusSecondaryUrl = 'enquiry.php';
$statusSecondaryLabel = 'Submit Another Enquiry';

require __DIR__ . '/includes/form_status_page.inc';


