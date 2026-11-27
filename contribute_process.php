
<?php

require_once __DIR__ . '/includes/session.php';

// ==========================================
// 1. Connect to database
// ==========================================
// ==========================================
// 2. Allow POST requests only
// ==========================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Invalid request method.');
}


// ==========================================
// Return validation failures to the form with the user's safe text inputs.
$reject = static function ($message, $status = 400) {
    $safeFields = ['fullname', 'plantname', 'plant_category', 'other_category', 'comments', 'accuracy'];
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
$sessionToken = $_SESSION['csrf_token'] ?? null;
$submittedToken = $_POST['csrf_token'] ?? '';

if (
    !is_string($sessionToken) ||
    !is_string($submittedToken) ||
    !hash_equals($sessionToken, $submittedToken)
) {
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
$comments = $values['comments'];
$accuracy = $values['accuracy'];
// 4. Validate required fields
// ==========================================

if (
    $fullname === '' ||
    $plantname === '' ||
    $plant_category === '' ||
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
require_once __DIR__ . '/includes/db_connect.inc.php';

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
            photo_path,
            comments,
            accuracy
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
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
        "sissssss",
        $fullname,
        $userId,
        $plantname,
        $plant_category,
        $other_category,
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


// ==========================================
// 19. Display success notification
// ==========================================

// ==========================================
// 19. Display success notification
// ==========================================

$pageTitle = 'Contribution Submitted - WikiPlant';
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
            <h1>Contribution Submitted.</h1>

            <p>
                Thank you for contributing to WikiPlant.
                Your plant contribution has been saved successfully
                and is pending review.
            </p>

            <div class="account-divider" aria-hidden="true">
                <span></span>
            </div>
        </div>

        <div class="form-actions">
            <a href="index.php" class="btn btn-submit">Back to Home</a>
            <a href="contribute.php" class="btn btn-reset">Submit Another Contribution</a>
        </div>

    </main>

    <?php include __DIR__ . '/includes/footer.inc'; ?>

</body>
</html>

<?php


// ==========================================
// 20. Close database connection
// ==========================================

mysqli_close($conn);

?>



