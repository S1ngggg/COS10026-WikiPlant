<?php
/** Validates and processes plant contribution submissions. */

require_once __DIR__ . '/includes/session.php';
requireActiveMemberSession();

// Require authentication before processing contributions.
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// ==========================================
// 1. Connect to database
// ==========================================
// ==========================================
// 2. Allow POST requests only
// ==========================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    renderSiteStatusPage(405, 'Contribution form required', 'Please submit the contribution form before opening this page.', 'contribute.php', 'Go to Contribution');
}


// ==========================================
// Return validation failures to the form with the user's safe text inputs.
$reject = static function ($message, $status = 400) {
    $safeFields = [
        'fullname',
        'plantname',
        'plant_category',
        'other_category',
        'scientific_name',
        'family',
        'genus',
        'observation_location',
        'comments',
        'accuracy'
    ];
    $values = [];
    foreach ($safeFields as $field) {
        $value = $_POST[$field] ?? '';
        $values[$field] = is_string($value) ? $value : '';
    }
    $_SESSION['contribution_form_values'] = $values;
    $_SESSION['contribution_form_error'] = $message;
    header('Location: contribute.php');
    exit;
};

// Validate CSRF token before database operations.
if (!csrfTokenMatches($_POST['csrf_token'] ?? '')) {
    $reject('Invalid security token. Please refresh the page and try again.');
}

// Connect to database after request and CSRF validation.
// Database connection will be established after input and image validation.
// 3. Get form data
// ==========================================

$inputFields = [
    'fullname',
    'plantname',
    'plant_category',
    'other_category',
    'scientific_name',
    'family',
    'genus',
    'observation_location',
    'comments',
    'accuracy'
];

$values = [];

foreach ($inputFields as $field) {
    $value = $_POST[$field] ?? '';

    if (!is_string($value)) {
        $reject('Error: Invalid form input.');
    }

    $values[$field] = trim($value);
}

$fullname = $values['fullname'];
$plantname = $values['plantname'];
$plant_category = $values['plant_category'];
$other_category = $values['other_category'];
$scientific_name = $values['scientific_name'];
$family = $values['family'];
$genus = $values['genus'];
$observationLocation = $values['observation_location'];
$comments = $values['comments'];
$accuracy = $values['accuracy'];
// 4. Validate required fields
// ==========================================

if (
    $fullname === '' ||
    $plantname === '' ||
    $plant_category === '' ||
    $observationLocation === '' ||
    $comments === '' ||
    $accuracy !== 'confirmed'
) {
    $reject('Error: Please complete all required fields.');
}


// ==========================================
// 5. Validate contributor name
// ==========================================

if (
    mb_strlen($fullname, 'UTF-8') > 25 ||
    !preg_match("/^[\p{L}\s'-]+$/u", $fullname)
) {
    $reject('Error: Invalid contributor name.');
}


// ==========================================
// 6. Validate plant name
// ==========================================

if (
    mb_strlen($plantname, 'UTF-8') > 25 ||
    !preg_match("/^[\p{L}\p{N}\s().,'-]+$/u", $plantname)
) {
    $reject('Error: Invalid plant name.');
}


// ==========================================
// 7. Validate plant category
// ==========================================

$allowed_categories = [
    'Species',
    'Families',
    'Genera',
    'Others'
];

if (!in_array($plant_category, $allowed_categories, true)) {
    $reject('Error: Invalid plant category.');
}


// ==========================================
// 8. Validate other category
// ==========================================

if (
    mb_strlen($other_category, 'UTF-8') > 25 ||
    (
        $other_category !== '' &&
        !preg_match("/^[\p{L}\s'-]+$/u", $other_category)
    )
) {
    $reject('Error: Invalid other category.');
}

// Require a description when Others is selected
if ($plant_category === 'Others' && $other_category === '') {
    $reject('Error: Please specify the other plant category.');
}

// Clear other category for standard selections
if ($plant_category !== 'Others') {
    $other_category = '';
}

if (
    mb_strlen($observationLocation, 'UTF-8') > 150 ||
    !preg_match("/^[\\p{L}\\p{N}][\\p{L}\\p{N}\\s,.'()\\/-]{1,149}$/u", $observationLocation)
) {
    $reject('Error: Please enter a valid approximate observation location.');
}


// ==========================================
// 8b. Validate optional taxonomy fields
// ==========================================

if (
    mb_strlen($scientific_name, 'UTF-8') > 100 ||
    (
        $scientific_name !== '' &&
        !preg_match("/^[\p{L}\p{N}\s().,'×-]+$/u", $scientific_name)
    )
) {
    $reject('Error: Invalid scientific name.');
}

if (
    mb_strlen($family, 'UTF-8') > 50 ||
    (
        $family !== '' &&
        !preg_match("/^[\p{L}\s'-]+$/u", $family)
    )
) {
    $reject('Error: Invalid family name.');
}

if (
    mb_strlen($genus, 'UTF-8') > 50 ||
    (
        $genus !== '' &&
        !preg_match("/^[\p{L}\s'-]+$/u", $genus)
    )
) {
    $reject('Error: Invalid genus name.');
}


// ==========================================
// 9. Validate comments
// ==========================================

if (mb_strlen($comments, 'UTF-8') > 500) {
    $reject('Error: Comments must not exceed 500 characters.');
}


// ==========================================
// ==========================================
// 10. Validate photo upload structure
// ==========================================

$file = $_FILES['photo'] ?? null;

if (!is_array($file)) {
    $reject('Error: Please upload a plant photo.');
}

if (
    !isset($file['error'], $file['size'], $file['tmp_name']) ||
    !is_int($file['error']) ||
    !is_int($file['size']) ||
    !is_string($file['tmp_name'])
) {
    $reject('Error: Invalid photo upload data.');
}

// Handle upload errors
if ($file['error'] === UPLOAD_ERR_NO_FILE) {
    $reject('Error: Please upload a plant photo.');
}

if (
    $file['error'] === UPLOAD_ERR_INI_SIZE ||
    $file['error'] === UPLOAD_ERR_FORM_SIZE
) {
    $reject('Error: Photo must not exceed 5MB.', 413);
}

if ($file['error'] !== UPLOAD_ERR_OK) {
    $reject('Error: Photo upload failed.');
}

// Maximum file size: 5MB
$max_file_size = 5 * 1024 * 1024;

if ($file['size'] <= 0 || $file['size'] > $max_file_size) {
    $reject('Error: Photo must be a valid file not exceeding 5MB.');
}

// Check uploaded temporary file
if ($file['tmp_name'] === '' || !is_uploaded_file($file['tmp_name'])) {
    $reject('Error: Invalid uploaded file.');
}


// ==========================================
// 11. Verify actual image
// ==========================================

$image_info = @getimagesize($file['tmp_name']);

if ($image_info === false) {
    $reject('Error: Invalid image file.');
}

// Check image dimensions
$image_width = $image_info[0];
$image_height = $image_info[1];

if (
    $image_width <= 0 ||
    $image_height <= 0 ||
    $image_width > 6000 ||
    $image_height > 6000
) {
    $reject('Error: Invalid or oversized image dimensions.');
}


// ==========================================
// 12. Check actual MIME type
// ==========================================

$finfo = finfo_open(FILEINFO_MIME_TYPE);

if ($finfo === false) {
    $reject('Error: Unable to verify image type.', 500);
}

$mime_type = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

$allowed_types = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/gif'  => 'gif',
    'image/webp' => 'webp'
];

if (!is_string($mime_type) || !isset($allowed_types[$mime_type])) {
    $reject('Error: Only JPG, PNG, GIF and WEBP are allowed.');
}
require_once __DIR__ . '/includes/db_connect.inc';

// 13. Create image upload directory
// ==========================================

$upload_dir = __DIR__ . '/images/contributions/';

if (!is_dir($upload_dir)) {

    if (!mkdir($upload_dir, 0755, true) && !is_dir($upload_dir)) {
        $reject('Error: Unable to create contribution upload folder.');
    }
}


// ==========================================
// 14. Generate unique image filename
// ==========================================

$extension = $allowed_types[$mime_type];

try {

    $new_filename = bin2hex(random_bytes(16)) . '.' . $extension;

} catch (Exception $e) {

    $reject('Error: Unable to generate image filename.');

}


$destination = $upload_dir . $new_filename;

$photo_path = 'images/contributions/' . $new_filename;


// ==========================================
// 15. Move uploaded image
// ==========================================

if (!move_uploaded_file($_FILES['photo']['tmp_name'], $destination)) {
    $reject('Error: Unable to save uploaded photo.');
}


// ==========================================
// 16. Prepare SQL statement
// ==========================================
$userId = isset($_SESSION['user_id'])
    ? (int) $_SESSION['user_id']
    : null;
// Column names must match the contribute table
$sql = "INSERT INTO contribute
        (
            contributor_name,
            user_id,
            plant_name,
            plant_category,
            other_category,
            scientific_name,
            family,
            genus,
            observation_location,
            photo_path,
            comments,
            accuracy
        )
        VALUES (?, ?, ?, ?, ?, NULLIF(?, ''), NULLIF(?, ''), NULLIF(?, ''), ?, ?, ?, ?)";
try {

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        throw new RuntimeException('Unable to prepare contribution SQL.');
    }

    // ======================================
    // 17. Bind parameters
    // ======================================

    mysqli_stmt_bind_param(
        $stmt,
        "sissssssssss",
        $fullname,
        $userId,
        $plantname,
        $plant_category,
        $other_category,
        $scientific_name,
        $family,
        $genus,
        $observationLocation,
        $photo_path,
        $comments,
        $accuracy
    );


    // ======================================
    // 18. Execute SQL statement
    // ======================================

    if (!mysqli_stmt_execute($stmt)) {
        throw new RuntimeException('Unable to execute contribution SQL.');
    }

    mysqli_stmt_close($stmt);

} catch (Throwable $e) {

    // ======================================
    // Handle database errors
    // ======================================

    error_log(
        "Contribution database error: " . $e->getMessage()
    );

    if (isset($stmt) && $stmt instanceof mysqli_stmt) {
        mysqli_stmt_close($stmt);
    }

    // Remove uploaded photo if database insertion fails
    if (file_exists($destination)) {
        unlink($destination);
    }

    http_response_code(500);
    $reject('Error: Unable to save contribution. Please try again.', 500);
}


mysqli_close($conn);

$statusPageTitle = 'Contribution Submitted - WikiPlant';
$statusHeading = 'Contribution Submitted.';
$statusMessage = 'Thank you for contributing to WikiPlant. Your plant contribution has been saved successfully and is pending review.';
$statusPrimaryUrl = 'index.php';
$statusPrimaryLabel = 'Back to Home';
$statusSecondaryUrl = 'contribute.php';
$statusSecondaryLabel = 'Submit Another Contribution';

require __DIR__ . '/includes/form_status_page.inc';



