<?php
/** Manages plant records and submitted contributions. */
require_once __DIR__ . '/includes/session.php';

// Admin authentication
if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/includes/db_connect.inc';
require_once __DIR__ . '/includes/admin_activity_logger.php';

$adminId = filter_var($_SESSION['admin_id'], FILTER_VALIDATE_INT);

if (!$adminId || $adminId < 1) {
    unset($_SESSION['admin_id'], $_SESSION['username']);
    header('Location: login.php');
    exit;
}

// Verify administrator account and retrieve the database username.
$adminCheck = mysqli_prepare(
    $conn,
    'SELECT username FROM `admin` WHERE admin_id = ? LIMIT 1'
);

if (!$adminCheck) {
    throw new RuntimeException('Unable to verify administrator account.');
}

mysqli_stmt_bind_param($adminCheck, 'i', $adminId);
mysqli_stmt_execute($adminCheck);
mysqli_stmt_store_result($adminCheck);

if (mysqli_stmt_num_rows($adminCheck) !== 1) {
    mysqli_stmt_close($adminCheck);
    unset($_SESSION['admin_id'], $_SESSION['username']);
    header('Location: login.php');
    exit;
}

mysqli_stmt_bind_result($adminCheck, $adminUsername);
mysqli_stmt_fetch($adminCheck);
mysqli_stmt_close($adminCheck);

$adminUsername = trim($adminUsername);

if ($adminUsername === '') {
    throw new RuntimeException('Invalid administrator username.');
}
// Output escaping
function plant_escape($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Read a POST field only when its value is a string.
function plant_post_string(string $key): string
{
    $value = $_POST[$key] ?? '';

    if (!is_string($value)) {
        renderSiteStatusPage(400, 'Invalid form input', 'Please return to the form and try again.', plant_management_url(), 'Return to Management');
    }

    return trim($value);
}

// Validate optional plant image paths.
function plant_validate_image_path(string $photoPath): void
{
    if ($photoPath === '') {
        return;
    }

    $imageRoot = realpath(__DIR__ . '/images');

    $imageFile = realpath(
        __DIR__ . DIRECTORY_SEPARATOR .
        str_replace('/', DIRECTORY_SEPARATOR, $photoPath)
    );

    $validImageFormat = preg_match(
        '#\Aimages/(?!.*(?:\A|/)\.\.(?:/|\z)).+\.(?:jpe?g|png|webp|gif|avif)\z#iD',
        $photoPath
    ) === 1;

    $validImageLocation = (
        $imageRoot !== false &&
        $imageFile !== false &&
        is_file($imageFile) &&
        strpos(
            $imageFile,
            $imageRoot . DIRECTORY_SEPARATOR
        ) === 0
    );

    if (!$validImageFormat || !$validImageLocation) {
        throw new RuntimeException(
            'Please provide a valid image path inside the images folder.'
        );
    }
}


// Handle an optional uploaded plant image.
function plant_handle_plant_photo(string $currentPhoto = ''): string
{
    if (
        !isset($_FILES['plant_photo']) ||
        $_FILES['plant_photo']['error'] === UPLOAD_ERR_NO_FILE
    ) {
        return $currentPhoto;
    }

    if ($_FILES['plant_photo']['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Unable to upload the plant photo.');
    }

    if ($_FILES['plant_photo']['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('Plant photo must not exceed 5 MB.');
    }

    $tmpFile = $_FILES['plant_photo']['tmp_name'];

    if (!is_uploaded_file($tmpFile)) {
        throw new RuntimeException('Invalid uploaded image.');
    }

    $imageInfo = getimagesize($tmpFile);
    $mime = $imageInfo['mime'] ?? '';

    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];

    if (!isset($allowedTypes[$mime])) {
        throw new RuntimeException(
            'Only JPG, PNG and WEBP images are allowed.'
        );
    }

    $uploadDirectory = __DIR__ . '/images/plants/';

    if (
        !is_dir($uploadDirectory) &&
        !mkdir($uploadDirectory, 0755, true) &&
        !is_dir($uploadDirectory)
    ) {
        throw new RuntimeException('Unable to create plant image folder.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mime];
    $destination = $uploadDirectory . $filename;

    if (!move_uploaded_file($tmpFile, $destination)) {
        throw new RuntimeException('Unable to save plant photo.');
    }

    return 'images/plants/' . $filename;
}
// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Remove obsolete uploaded plant photos safely.
function plant_delete_old_photo(string $photoPath): void
{
    if (preg_match('#\Aimages/plants/[a-f0-9]{32}\.(?:jpg|png|webp)\z#i', $photoPath) !== 1) {
        return;
    }
    $fullPath = __DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $photoPath);
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}

function plant_delete_photo_if_unused(mysqli $conn, string $photoPath): void
{
    if (preg_match('#\Aimages/plants/[a-f0-9]{32}\.(?:jpg|png|webp)\z#i', $photoPath) !== 1) return;
    $stmt = null;
    try {
        $stmt = mysqli_prepare($conn, 'SELECT (SELECT COUNT(*) FROM `plant` WHERE photo_path = ?) + (SELECT COUNT(*) FROM `contribute` WHERE photo_path = ?)');
        if (!$stmt || !mysqli_stmt_bind_param($stmt, 'ss', $photoPath, $photoPath) || !mysqli_stmt_execute($stmt)) {
            throw new RuntimeException('Unable to check plant photo references.');
        }
        if (!mysqli_stmt_bind_result($stmt, $references) || !mysqli_stmt_fetch($stmt)) {
            throw new RuntimeException('Unable to read plant photo references.');
        }
        if ((int) $references === 0) plant_delete_old_photo($photoPath);
    } catch (Throwable $exception) {
        error_log('Plant photo cleanup skipped: ' . $exception->getMessage());
    } finally {
        if ($stmt instanceof mysqli_stmt) mysqli_stmt_close($stmt);
    }
}

// Redirect after successful operations.
function plant_management_url(): string
{
    return defined('WIKIPLANT_VIEW_CONTRIBUTIONS')
        ? 'view_contribute.php'
        : 'plant_contribution_management.php';
}

function redirect_plants(): void
{
    header('Location: ' . plant_management_url());
    exit;
}

$message = '';
$error = '';
$editPlant = null;

// Process form submissions.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $sessionToken = $_SESSION['csrf_token'] ?? null;
    $submittedToken = $_POST['csrf_token'] ?? null;

    if (
        !is_string($sessionToken) ||
        !is_string($submittedToken) ||
        !hash_equals($sessionToken, $submittedToken)
    ) {
        renderSiteStatusPage(403, 'Security check expired', 'Please refresh the page and try again.', plant_management_url(), 'Return to Management');
    }

    $action = $_POST['action'] ?? '';
    $transactionActive = false;
    $newPlantPhotoPath = '';

    try {

        // REVIEW CONTRIBUTION
        if ($action === 'review_contribution') {

            $contributionId = filter_var(
                $_POST['contribute_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            $status = plant_post_string('status');

            if (!$contributionId || $contributionId < 1) {
                throw new RuntimeException('Invalid contribution ID.');
            }

            if (!in_array($status, ['approved', 'rejected'], true)) {
                throw new RuntimeException('Invalid contribution status.');
            }

            if (!mysqli_begin_transaction($conn)) {
                throw new RuntimeException('Unable to start contribution review transaction.');
            }

            $transactionActive = true;

            // Lock and retrieve the pending contribution.
            $lookup = mysqli_prepare(
                $conn,
                'SELECT plant_name, plant_category, other_category,
                        scientific_name, family, genus, observation_location,
                        photo_path, comments, status
                 FROM `contribute`
                 WHERE contribute_id = ?
                 LIMIT 1
                 FOR UPDATE'
            );

            if (!$lookup) {
                throw new RuntimeException('Unable to prepare contribution lookup.');
            }

            mysqli_stmt_bind_param($lookup, 'i', $contributionId);

            if (!mysqli_stmt_execute($lookup)) {
                mysqli_stmt_close($lookup);
                throw new RuntimeException('Unable to retrieve contribution.');
            }

            mysqli_stmt_bind_result(
                $lookup,
                $contributionPlantName,
                $contributionCategory,
                $contributionOtherCategory,
                $contributionScientificName,
                $contributionFamily,
                $contributionGenus,
                $contributionObservationLocation,
                $contributionPhotoPath,
                $contributionComments,
                $currentStatus
            );

            $contributionExists = mysqli_stmt_fetch($lookup);
            mysqli_stmt_close($lookup);

            if (!$contributionExists) {
                throw new RuntimeException('Contribution not found.');
            }

            if ($currentStatus !== 'pending') {
                throw new RuntimeException('Contribution has already been reviewed.');
            }

            // Only approved contributions become Plant Records.
            if ($status === 'approved') {

                $commonName = $contributionPlantName;

                $insertPlant = mysqli_prepare(
                    $conn,
                    'INSERT INTO `plant`
                    (
                        common_name,
                        scientific_name,
                        family,
                        genus,
                        description,
                        plant_name,
                        plant_category,
                        other_category,
                        comments,
                        observation_location,
                        photo_path,
                        source_contribute_id
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );

                if (!$insertPlant) {
                    throw new RuntimeException('Unable to prepare approved plant insertion.');
                }

                mysqli_stmt_bind_param(
                    $insertPlant,
                    'sssssssssssi',
                    $commonName,
                    $contributionScientificName,
                    $contributionFamily,
                    $contributionGenus,
                    $contributionComments,
                    $contributionPlantName,
                    $contributionCategory,
                    $contributionOtherCategory,
                    $contributionComments,
                    $contributionObservationLocation,
                    $contributionPhotoPath,
                    $contributionId
                );

                if (!mysqli_stmt_execute($insertPlant)) {
                    mysqli_stmt_close($insertPlant);
                    throw new RuntimeException('Unable to create Plant Record.');
                }

                $newPlantId = mysqli_insert_id($conn);
                mysqli_stmt_close($insertPlant);

                if ($newPlantId < 1) {
                    throw new RuntimeException('Unable to retrieve the new Plant Record ID.');
                }
            }

            // Update the contribution status.
            $updateStatus = mysqli_prepare(
                $conn,
                'UPDATE `contribute`
                 SET status = ?
                 WHERE contribute_id = ?
                 AND status = ?'
            );

            if (!$updateStatus) {
                throw new RuntimeException('Unable to prepare contribution status update.');
            }

            $pendingStatus = 'pending';

            mysqli_stmt_bind_param(
                $updateStatus,
                'sis',
                $status,
                $contributionId,
                $pendingStatus
            );

            if (!mysqli_stmt_execute($updateStatus)) {
                mysqli_stmt_close($updateStatus);
                throw new RuntimeException('Unable to update contribution status.');
            }

            if (mysqli_stmt_affected_rows($updateStatus) !== 1) {
                mysqli_stmt_close($updateStatus);
                throw new RuntimeException('Contribution status was not updated.');
            }

            mysqli_stmt_close($updateStatus);

            // Record the review action.
            $activityAction = $status === 'approved' ? 'APPROVE' : 'REJECT';

            $activityDescription = $status === 'approved'
                ? 'Approved contribution: ' . $contributionPlantName
                : 'Rejected contribution: ' . $contributionPlantName;

            if (!admin_log_activity(
                $conn,
                $adminId,
                $adminUsername,
                'Plant Management',
                $activityAction,
                'Contribution',
                $contributionId,
                $activityDescription
            )) {
                throw new RuntimeException('Unable to record contribution review activity.');
            }

            if (!mysqli_commit($conn)) {
                throw new RuntimeException('Unable to complete contribution review.');
            }

            $transactionActive = false;

            $_SESSION['plant_management_message'] =
                $status === 'approved'
                    ? 'Contribution approved and added to Plant Records successfully.'
                    : 'Contribution rejected successfully.';

            header('Location: ' . plant_management_url() . '#contribution-management');
            exit;
        }
        // ADD PLANT
        if ($action === 'add') {

            $plantName = plant_post_string('plant_name');
            $plantCategory = plant_post_string('plant_category');
            $otherCategory = plant_post_string('other_category');
            $comments = plant_post_string('comments');
            $scientificName = plant_post_string('scientific_name');
            $family = plant_post_string('family');
            $genus = plant_post_string('genus');
            $description = plant_post_string('description');
            $observationLocation = plant_post_string('observation_location');
            $nativeRange = plant_post_string('native_range');

            $allowedCategories = [
                'Species',
                'Families',
                'Genera',
                'Others'
            ];

            $nameLength = function ($value) {
                return function_exists('mb_strlen')
                    ? mb_strlen($value, 'UTF-8')
                    : strlen($value);
            };

            if (
                $plantName === '' ||
                $plantCategory === '' ||
                $comments === ''
            ) {
                throw new RuntimeException(
                    'Please complete all required plant information.'
                );
            }

            if (!in_array($plantCategory, $allowedCategories, true)) {
                throw new RuntimeException('Invalid plant category.');
            }

            if ($plantCategory === 'Others') {
                if ($otherCategory === '') {
                    throw new RuntimeException(
                        'Please specify the other plant category.'
                    );
                }
            } else {
                $otherCategory = '';
            }

            if (
                $nameLength($plantName) > 100 ||
                $nameLength($otherCategory) > 25 ||
                $nameLength($scientificName) > 100 ||
                $nameLength($family) > 50 ||
                $nameLength($genus) > 50 ||
                $nameLength($observationLocation) > 150 ||
                $nameLength($nativeRange) > 150 ||
                $nameLength($comments) > 500
            ) {
                throw new RuntimeException(
                    'One or more fields exceed the maximum allowed length.'
                );
            }

            if ($nativeRange !== '' && !preg_match("/^[\\p{L}\\p{N}][\\p{L}\\p{N}\\s,.'()\\/-]{1,149}$/u", $nativeRange)) {
                throw new RuntimeException('Please enter a valid native range.');
            }

            if ($observationLocation !== '' && !preg_match("/^[\\p{L}\\p{N}][\\p{L}\\p{N}\\s,.'()\\/-]{1,149}$/u", $observationLocation)) {
                throw new RuntimeException('Please enter a valid observation location.');
            }

            $photoPath = plant_handle_plant_photo();

            if ($photoPath === '') {
                throw new RuntimeException('Please upload a plant photo.');
            }
            $newPlantPhotoPath = $photoPath;

            if (strlen($photoPath) > 255) {
                throw new RuntimeException('Invalid plant photo path.');
            }

            // Keep common_name populated for legacy Identify compatibility.
            $commonName = $plantName;

            if (!mysqli_begin_transaction($conn)) {
                throw new RuntimeException('Unable to start plant transaction.');
            }

            $transactionActive = true;

            $stmt = mysqli_prepare(
                $conn,
                'INSERT INTO `plant`
                (
                    common_name,
                    scientific_name,
                    family,
                    genus,
                    description,
                    plant_name,
                    plant_category,
                    other_category,
                    comments,
                    observation_location,
                    native_range,
                    photo_path
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );

            if (!$stmt) {
                throw new RuntimeException('Unable to prepare plant insertion.');
            }

            mysqli_stmt_bind_param(
                $stmt,
                'ssssssssssss',
                $commonName,
                $scientificName,
                $family,
                $genus,
                $description,
                $plantName,
                $plantCategory,
                $otherCategory,
                $comments,
                $observationLocation,
                $nativeRange,
                $photoPath
            );

            if (!mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                throw new RuntimeException('Unable to add plant.');
            }

            mysqli_stmt_close($stmt);

            $plantId = mysqli_insert_id($conn);

            if ($plantId < 1) {
                throw new RuntimeException('Unable to retrieve new plant ID.');
            }

            admin_log_activity(
                $conn,
                $adminId,
                $adminUsername,
                'Plant Management',
                'CREATE',
                'Plant',
                $plantId,
                'Created plant: ' . $plantName
            );


            if (!mysqli_commit($conn)) {
                throw new RuntimeException('Unable to commit plant transaction.');
            }

            $transactionActive = false;

            $_SESSION['plant_management_message'] =
                'Plant added successfully.';

            redirect_plants();
        }
        // UPDATE PLANT
        elseif ($action === 'update') {

            $plantId = filter_var(
                $_POST['plant_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            if (!$plantId || $plantId < 1) {
                throw new RuntimeException('Invalid plant ID.');
            }

            $plantName = plant_post_string('plant_name');
            $plantCategory = plant_post_string('plant_category');
            $otherCategory = plant_post_string('other_category');
            $comments = plant_post_string('comments');
            $scientificName = plant_post_string('scientific_name');
            $family = plant_post_string('family');
            $genus = plant_post_string('genus');
            $description = plant_post_string('description');
            $observationLocation = plant_post_string('observation_location');
            $nativeRange = plant_post_string('native_range');

            $allowedCategories = [
                'Species',
                'Families',
                'Genera',
                'Others'
            ];

            $nameLength = function ($value) {
                return function_exists('mb_strlen')
                    ? mb_strlen($value, 'UTF-8')
                    : strlen($value);
            };

            if (
                $plantName === '' ||
                $plantCategory === '' ||
                $comments === ''
            ) {
                throw new RuntimeException(
                    'Please complete all required plant information.'
                );
            }

            if (!in_array($plantCategory, $allowedCategories, true)) {
                throw new RuntimeException('Invalid plant category.');
            }

            if ($plantCategory === 'Others') {
                if ($otherCategory === '') {
                    throw new RuntimeException(
                        'Please specify the other plant category.'
                    );
                }
            } else {
                $otherCategory = '';
            }

            if (
                $nameLength($plantName) > 100 ||
                $nameLength($otherCategory) > 25 ||
                $nameLength($scientificName) > 100 ||
                $nameLength($family) > 50 ||
                $nameLength($genus) > 50 ||
                $nameLength($observationLocation) > 150 ||
                $nameLength($nativeRange) > 150 ||
                $nameLength($comments) > 500
            ) {
                throw new RuntimeException(
                    'One or more fields exceed the maximum allowed length.'
                );
            }

            if ($nativeRange !== '' && !preg_match("/^[\\p{L}\\p{N}][\\p{L}\\p{N}\\s,.'()\\/-]{1,149}$/u", $nativeRange)) {
                throw new RuntimeException('Please enter a valid native range.');
            }

            if ($observationLocation !== '' && !preg_match("/^[\\p{L}\\p{N}][\\p{L}\\p{N}\\s,.'()\\/-]{1,149}$/u", $observationLocation)) {
                throw new RuntimeException('Please enter a valid observation location.');
            }

            // Retrieve the existing photo before handling a new upload.
            $checkPhoto = mysqli_prepare(
                $conn,
                'SELECT photo_path, source_contribute_id
                 FROM `plant`
                 WHERE plant_id = ?'
            );

            if (!$checkPhoto) {
                throw new RuntimeException(
                    'Unable to retrieve the existing plant photo.'
                );
            }

            mysqli_stmt_bind_param(
                $checkPhoto,
                'i',
                $plantId
            );

            if (!mysqli_stmt_execute($checkPhoto)) {
                mysqli_stmt_close($checkPhoto);
                throw new RuntimeException(
                    'Unable to retrieve the existing plant photo.'
                );
            }

            mysqli_stmt_bind_result(
                $checkPhoto,
                $currentPhoto,
                $sourceContributionId
            );

            $plantExists = mysqli_stmt_fetch($checkPhoto);

            mysqli_stmt_close($checkPhoto);

            if (!$plantExists) {
                throw new RuntimeException('Plant record not found.');
            }

            $currentPhoto = (string)($currentPhoto ?? '');

            // Keep the existing photo when no new photo is uploaded.
            $photoPath = plant_handle_plant_photo($currentPhoto);
            if ($photoPath !== $currentPhoto) {
                $newPlantPhotoPath = $photoPath;
            }

            if (strlen($photoPath) > 255) {
                throw new RuntimeException('Invalid plant photo path.');
            }

            // Keep common_name populated for legacy Identify compatibility.
            $commonName = $plantName;

            if (!mysqli_begin_transaction($conn)) {
                throw new RuntimeException('Unable to start plant transaction.');
            }

            $transactionActive = true;

            $stmt = mysqli_prepare(
                $conn,
                'UPDATE `plant`
                 SET common_name = ?,
                 scientific_name = COALESCE(NULLIF(?, SPACE(0)), scientific_name),
                 family = COALESCE(NULLIF(?, SPACE(0)), family),
                 genus = COALESCE(NULLIF(?, SPACE(0)), genus),
                 description = COALESCE(NULLIF(?, SPACE(0)), description),
                     plant_name = ?,
                     plant_category = ?,
                     other_category = ?,
                     comments = ?,
                     observation_location = NULLIF(?, SPACE(0)),
                     native_range = NULLIF(?, SPACE(0)),
                     photo_path = ?
                 WHERE plant_id = ?'
            );

            if (!$stmt) {
                throw new RuntimeException(
                    'Unable to prepare plant update.'
                );
            }

            mysqli_stmt_bind_param(
                $stmt,
                'ssssssssssssi',
                $commonName,
                $scientificName,
                $family,
                $genus,
                $description,
                $plantName,
                $plantCategory,
                $otherCategory,
                $comments,
                $observationLocation,
                $nativeRange,
                $photoPath,
                $plantId
            );

            if (!mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                throw new RuntimeException('Unable to update plant.');
            }

            mysqli_stmt_close($stmt);

            // Keep the public contribution card aligned with its verified Plant
            // Record. Standalone plants and legacy rows have no source ID.
            if ($sourceContributionId !== null) {
                $updateContribution = mysqli_prepare(
                    $conn,
                    'UPDATE `contribute`
                     SET plant_name = ?,
                         plant_category = ?,
                         other_category = ?,
                         scientific_name = COALESCE(NULLIF(?, SPACE(0)), scientific_name),
                         family = COALESCE(NULLIF(?, SPACE(0)), family),
                         genus = COALESCE(NULLIF(?, SPACE(0)), genus),
                         observation_location = NULLIF(?, SPACE(0)),
                         photo_path = ?,
                         comments = ?
                     WHERE contribute_id = ? AND status = \'approved\''
                );

                if (!$updateContribution) {
                    throw new RuntimeException('Unable to prepare contribution synchronisation.');
                }

                mysqli_stmt_bind_param(
                    $updateContribution,
                    'sssssssssi',
                    $plantName,
                    $plantCategory,
                    $otherCategory,
                    $scientificName,
                    $family,
                    $genus,
                    $observationLocation,
                    $photoPath,
                    $comments,
                    $sourceContributionId
                );

                if (!mysqli_stmt_execute($updateContribution)) {
                    mysqli_stmt_close($updateContribution);
                    throw new RuntimeException('Unable to synchronise the linked contribution.');
                }
                mysqli_stmt_close($updateContribution);
            }

            admin_log_activity(
                $conn,
                $adminId,
                $adminUsername,
                'Plant Management',
                'UPDATE',
                'Plant',
                $plantId,
                'Updated plant: ' . $plantName
            );


            if (!mysqli_commit($conn)) {
                throw new RuntimeException('Unable to commit plant transaction.');
            }

            $transactionActive = false;

            if ($photoPath !== $currentPhoto) {
                plant_delete_photo_if_unused($conn, $currentPhoto);
            }

            $_SESSION['plant_management_message'] =
                'Plant updated successfully.';

            redirect_plants();
        }
        // DELETE PLANT
        elseif ($action === 'delete') {

            $plantId = filter_var(
                $_POST['plant_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            if (!$plantId || $plantId < 1) {
                throw new RuntimeException('Invalid plant ID.');
            }

            if (!mysqli_begin_transaction($conn)) {
                throw new RuntimeException('Unable to start plant transaction.');
            }

            $transactionActive = true;

            // Retrieve the plant and its approved contribution source before deletion.
            $checkStmt = mysqli_prepare(
                $conn,
                'SELECT plant_name, photo_path, source_contribute_id
                 FROM `plant` WHERE plant_id = ? FOR UPDATE'
            );

            if (!$checkStmt) {
                throw new RuntimeException('Unable to prepare plant lookup.');
            }

            mysqli_stmt_bind_param($checkStmt, 'i', $plantId);

            if (!mysqli_stmt_execute($checkStmt)) {
                mysqli_stmt_close($checkStmt);
                throw new RuntimeException('Unable to retrieve plant record.');
            }

            mysqli_stmt_bind_result($checkStmt, $deletedPlantName, $deletedPhotoPath, $sourceContributionId);

            if (!mysqli_stmt_fetch($checkStmt)) {
                mysqli_stmt_close($checkStmt);
                throw new RuntimeException('Plant record not found.');
            }

            mysqli_stmt_close($checkStmt);

            // Delete the plant.
            $stmt = mysqli_prepare(
                $conn,
                'DELETE FROM `plant` WHERE plant_id = ?'
            );

            if (!$stmt) {
                throw new RuntimeException('Unable to prepare plant deletion.');
            }

            mysqli_stmt_bind_param($stmt, 'i', $plantId);

            if (!mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                throw new RuntimeException('Unable to delete plant.');
            }

            if (mysqli_stmt_affected_rows($stmt) !== 1) {
                mysqli_stmt_close($stmt);
                throw new RuntimeException('Plant record not found.');
            }

            mysqli_stmt_close($stmt);

            // A plant approved from a contribution must not leave a stale public
            // observation card after that Plant Record is deleted.
            if ($sourceContributionId !== null) {
                $removeContribution = mysqli_prepare(
                    $conn,
                    "UPDATE `contribute`
                     SET status = 'removed'
                     WHERE contribute_id = ? AND status = 'approved'"
                );

                if (!$removeContribution) {
                    throw new RuntimeException('Unable to prepare contribution removal.');
                }

                mysqli_stmt_bind_param($removeContribution, 'i', $sourceContributionId);
                if (!mysqli_stmt_execute($removeContribution)) {
                    mysqli_stmt_close($removeContribution);
                    throw new RuntimeException('Unable to remove the linked contribution.');
                }
                mysqli_stmt_close($removeContribution);
            }

            // Record the deleted plant.
            admin_log_activity(
                $conn,
                $adminId,
                $adminUsername,
                'Plant Management',
                'DELETE',
                'Plant',
                $plantId,
                'Deleted plant: ' . $deletedPlantName
            );


            if (!mysqli_commit($conn)) {
                throw new RuntimeException('Unable to commit plant transaction.');
            }

            $transactionActive = false;

            plant_delete_photo_if_unused($conn, (string) $deletedPhotoPath);

            $_SESSION['plant_management_message'] =
                'Plant deleted successfully.';

            redirect_plants();
        }

        else {
            throw new RuntimeException('Invalid operation.');
        }

    } catch (Throwable $exception) {

        if (!empty($transactionActive)) {
            mysqli_rollback($conn);
            $transactionActive = false;
        }
        if ($newPlantPhotoPath !== '') {
            plant_delete_photo_if_unused($conn, $newPlantPhotoPath);
        }

        error_log(
            'Plant management error: ' . $exception->getMessage()
        );

        if ($exception instanceof RuntimeException) {
            $error = $exception->getMessage();
        } else {
            $error = 'An unexpected error occurred. Please try again.';
        }
    }
}

// Display success message.
if (isset($_SESSION['plant_management_message'])) {
    $message = $_SESSION['plant_management_message'];
    unset($_SESSION['plant_management_message']);
}

// Load plant for editing.
if (isset($_GET['edit'])) {

    $editId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);

    if ($editId && $editId > 0) {

        $stmt = mysqli_prepare(
            $conn,
            'SELECT plant_id, plant_name, plant_category,
                    other_category, comments, common_name,
                    scientific_name, family, genus, description, observation_location, native_range, photo_path
             FROM `plant`
             WHERE plant_id = ?'
        );

        if (!$stmt) {
            throw new RuntimeException('Unable to load plant record.');
        }

        mysqli_stmt_bind_param($stmt, 'i', $editId);
        mysqli_stmt_execute($stmt);

        mysqli_stmt_bind_result(
            $stmt,
            $editPlantId,
            $editPlantName,
            $editPlantCategory,
            $editOtherCategory,
            $editComments,
            $editCommonName,
            $editScientificName,
            $editFamily,
            $editGenus,
            $editDescription,
            $editObservationLocation,
            $editNativeRange,
            $editPhotoPath
        );

        if (mysqli_stmt_fetch($stmt)) {
            $editPlant = [
                'plant_id' => $editPlantId,
                'plant_name' => $editPlantName ?: $editCommonName,
                'plant_category' => $editPlantCategory ?? '',
                'other_category' => $editOtherCategory ?? '',
                'comments' => $editComments ?? '',
                'common_name' => $editCommonName,
                'scientific_name' => $editScientificName,
                'family' => $editFamily,
                'genus' => $editGenus,
                'description' => $editDescription,
                'observation_location' => $editObservationLocation,
                'native_range' => $editNativeRange,
                'photo_path' => $editPhotoPath
            ];
        }

        mysqli_stmt_close($stmt);
    }

    if (!$editPlant) {
        $error = 'Plant record not found.';
    }
}

// Search plants.
$searchInput = $_GET['search'] ?? '';
$search = is_string($searchInput) ? trim($searchInput) : '';

$plants = [];

if ($search !== '') {

    $keyword = '%' . $search . '%';

    $stmt = mysqli_prepare(
        $conn,
        'SELECT plant_id, plant_name, plant_category,
                other_category, comments, common_name,
                scientific_name, family, genus, description, native_range, photo_path
         FROM `plant`
         WHERE COALESCE(NULLIF(plant_name, \'\'), common_name) LIKE ?
            OR plant_category LIKE ?
            OR other_category LIKE ?
            OR comments LIKE ?
            OR common_name LIKE ?
            OR scientific_name LIKE ?
            OR family LIKE ?
            OR genus LIKE ?
         ORDER BY plant_id DESC'
    );

    if (!$stmt) {
        throw new RuntimeException('Unable to search plant records.');
    }

    mysqli_stmt_bind_param(
        $stmt,
        'ssssssss',
        $keyword,
        $keyword,
        $keyword,
        $keyword,
        $keyword,
        $keyword,
        $keyword,
        $keyword
    );

} else {

    $stmt = mysqli_prepare(
        $conn,
        'SELECT plant_id, plant_name, plant_category,
                other_category, comments, common_name,
                scientific_name, family, genus, description, native_range, photo_path
         FROM `plant`
         ORDER BY plant_id DESC'
    );

    if (!$stmt) {
        throw new RuntimeException('Unable to load plant records.');
    }
}

if (mysqli_stmt_execute($stmt)) {

    mysqli_stmt_bind_result(
        $stmt,
        $plantId,
        $plantName,
        $plantCategory,
        $otherCategory,
        $comments,
        $commonName,
        $scientificName,
        $family,
        $genus,
        $description,
        $nativeRange,
        $photoPath
    );

    while (mysqli_stmt_fetch($stmt)) {

        $plants[] = [
            'plant_id' => $plantId,
            'plant_name' => $plantName ?: $commonName,
            'plant_category' => $plantCategory ?? '',
            'other_category' => $otherCategory ?? '',
            'comments' => $comments ?? '',
            'common_name' => $commonName,
            'scientific_name' => $scientificName,
            'family' => $family,
            'genus' => $genus,
            'description' => $description,
            'native_range' => $nativeRange,
            'photo_path' => $photoPath
        ];
    }
}

mysqli_stmt_close($stmt);
// Count all plants.
$countResult = mysqli_query(
    $conn,
    'SELECT COUNT(*) AS total FROM `plant`'
);

$totalPlants = 0;

if ($countResult) {
    $countRow = mysqli_fetch_assoc($countResult);
    $totalPlants = (int)$countRow['total'];
}

$contributions = [];
$contributionError = '';

$contributionPerPage = 20;
$contributionPage = filter_var(
    $_GET['contribution_page'] ?? 1,
    FILTER_VALIDATE_INT
);

if (!$contributionPage || $contributionPage < 1) {
    $contributionPage = 1;
}

$contributionStatus = is_string($_GET['contribution_status'] ?? null)
    ? $_GET['contribution_status']
    : 'all';

if (!in_array($contributionStatus, ['all', 'pending', 'approved', 'rejected', 'removed'], true)) {
    $contributionStatus = 'all';
}

$totalContributions = 0;

if ($contributionStatus === 'all') {
    $contributionCountResult = mysqli_query($conn, 'SELECT COUNT(*) AS total FROM `contribute`');
    if ($contributionCountResult) {
        $contributionCountRow = mysqli_fetch_assoc($contributionCountResult);
        $totalContributions = (int)$contributionCountRow['total'];
    } else {
        $contributionError = 'Unable to load contribution records.';
    }
} else {
    $countStmt = mysqli_prepare($conn, 'SELECT COUNT(*) AS total FROM `contribute` WHERE status = ?');
    if ($countStmt) {
        mysqli_stmt_bind_param($countStmt, 's', $contributionStatus);
        mysqli_stmt_execute($countStmt);
        $countResult = mysqli_stmt_get_result($countStmt);
        $countRow = mysqli_fetch_assoc($countResult);
        $totalContributions = (int) ($countRow['total'] ?? 0);
        mysqli_stmt_close($countStmt);
    } else {
        $contributionError = 'Unable to load contribution records.';
    }
}

$totalContributionPages = max(
    1,
    (int)ceil($totalContributions / $contributionPerPage)
);

if ($contributionPage > $totalContributionPages) {
    $contributionPage = $totalContributionPages;
}

$contributionOffset = ($contributionPage - 1) * $contributionPerPage;

// Load contribution records.
if ($contributionError === '') {
    $contributionSql = 'SELECT contribute_id, contributor_name, plant_name,
                plant_category, other_category, scientific_name, family, genus, observation_location,
                photo_path, comments, accuracy, status, submitted_at
         FROM `contribute`';
    if ($contributionStatus !== 'all') {
        $contributionSql .= ' WHERE status = ?';
    }
    $contributionSql .= ' ORDER BY contribute_id DESC LIMIT ? OFFSET ?';

    $contributionStmt = mysqli_prepare($conn, $contributionSql);

    if ($contributionStmt) {

        if ($contributionStatus === 'all') {
            mysqli_stmt_bind_param($contributionStmt, 'ii', $contributionPerPage, $contributionOffset);
        } else {
            mysqli_stmt_bind_param($contributionStmt, 'sii', $contributionStatus, $contributionPerPage, $contributionOffset);
        }

        if (mysqli_stmt_execute($contributionStmt)) {

            mysqli_stmt_bind_result(
                $contributionStmt,
                $contributeId,
                $contributorName,
                $contributionPlantName,
                $contributionCategory,
                $contributionOtherCategory,
                $contributionScientificName,
                $contributionFamily,
                $contributionGenus,
                $contributionObservationLocation,
                $contributionPhotoPath,
                $contributionComments,
                $contributionAccuracy,
                $contributionRowStatus,
                $contributionSubmittedAt
            );

            while (mysqli_stmt_fetch($contributionStmt)) {

                $contributions[] = [
                    'contribute_id' => $contributeId,
                    'contributor_name' => $contributorName,
                    'plant_name' => $contributionPlantName,
                    'plant_category' => $contributionCategory,
                    'other_category' => $contributionOtherCategory,
                    'scientific_name' => $contributionScientificName ?? '',
                    'family' => $contributionFamily ?? '',
                    'genus' => $contributionGenus ?? '',
                    'observation_location' => $contributionObservationLocation ?? '',
                    'photo_path' => $contributionPhotoPath,
                    'comments' => $contributionComments,
                    'accuracy' => $contributionAccuracy,
                    'status' => $contributionRowStatus,
                    'submitted_at' => $contributionSubmittedAt
                ];
            }

        } else {
            $contributionError = 'Unable to load contribution records.';
        }

        mysqli_stmt_close($contributionStmt);

    } else {
        $contributionError = 'Unable to prepare contribution query.';
    }
}

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description" content="Review and manage submitted plant contributions.">
    <meta name="author" content="WikiPlant Project Team">
    <title>Plant &amp; Contribution Management - WikiPlant</title>

    <link rel="stylesheet" href="css/style.css?v=plant-contribution-20261206b">
    <meta name="keywords" content="WikiPlant, plants, biodiversity, plant contribution management">
</head>

<body class="admin-page admin-user-management admin-plant-contribution">

<div class="admin-shell">

    <!-- ADMIN SIDEBAR -->
    <?php
$adminSidebarActive = 'plant-contribution';
$adminSidebarMode = 'database';
require 'includes/admin_sidebar.inc';
?>


    <!-- MAIN WORKSPACE -->
    <main class="admin-workspace">

        <header class="admin-table-header">

            <div>
                <p class="admin-eyebrow">
                    WIKIPLANT ADMINISTRATION
                </p>

                <h1>Plant &amp; Contribution Management</h1>

                <p class="admin-record-count">
                    <?= $totalPlants ?> plant records
                </p>
            </div>

            <a class="admin-site-link" href="admin.php">
                Back to Database Tables
            </a>

        </header>


        <!-- STATUS MESSAGES -->
        <?php if ($message !== ''): ?>

            <p class="admin-message" role="status">
                <?= plant_escape($message) ?>
            </p>

        <?php endif; ?>

        <?php if ($error !== ''): ?>

            <p class="admin-message" role="alert">
                <?= plant_escape($error) ?>
            </p>

        <?php endif; ?>


        <!-- ADD / EDIT PLANT -->
        <section class="admin-table-card admin-user-form-card">

            <div class="admin-user-section-heading">

                <div>
                    <p class="admin-user-kicker">
                        Plant Administration
                    </p>

                    <h2>
                        <?= $editPlant ? 'Edit Plant' : 'Add New Plant' ?>
                    </h2>

                    <p>
                        <?= $editPlant
                            ? 'Update the selected plant information.'
                            : 'Add a new plant record to the WikiPlant database.' ?>
                    </p>
                </div>

            </div>

            <form method="post" action="<?= plant_escape(plant_management_url()) ?>" enctype="multipart/form-data">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= plant_escape($_SESSION['csrf_token']) ?>"
                >

                <input
                    type="hidden"
                    name="action"
                    value="<?= $editPlant ? 'update' : 'add' ?>"
                >

                <?php if ($editPlant): ?>

                    <input
                        type="hidden"
                        name="plant_id"
                        value="<?= (int)$editPlant['plant_id'] ?>"
                    >

                <?php endif; ?>


                <div class="admin-user-form-grid">
                    <div class="admin-user-field">

                        <label for="plant_name">
                            Plant's Name <span class="req">*</span>
                        </label>

                        <input
                            type="text"
                            id="plant_name"
                            name="plant_name"
                            maxlength="100"
                            required
                            placeholder="Enter plant name"
                            value="<?= plant_escape(
                                $editPlant['plant_name'] ?? ''
                            ) ?>"
                        >

                    </div>


                    <div class="admin-user-field">

                        <label for="plant_category">
                            Plant Category <span class="req">*</span>
                        </label>

                        <select
                            id="plant_category"
                            name="plant_category"
                            required
                        >
                            <option value="" <?= empty($editPlant) || empty($editPlant['plant_category']) ? 'selected' : '' ?>>Select plant category</option>

                            <option
                                value="Species"
                                <?= ($editPlant['plant_category'] ?? '') === 'Species' ? 'selected' : '' ?>
                            >Species</option>

                            <option
                                value="Families"
                                <?= ($editPlant['plant_category'] ?? '') === 'Families' ? 'selected' : '' ?>
                            >Families</option>

                            <option
                                value="Genera"
                                <?= ($editPlant['plant_category'] ?? '') === 'Genera' ? 'selected' : '' ?>
                            >Genera</option>

                            <option
                                value="Others"
                                <?= ($editPlant['plant_category'] ?? '') === 'Others' ? 'selected' : '' ?>
                            >Others</option>

                        </select>

                    </div>


                    <div class="admin-user-field" id="other-category-field">

                        <label for="other_category">
                            If Other, please specify <span class="req" aria-hidden="true">*</span>
                        </label>

                        <input
                            type="text"
                            id="other_category"
                            name="other_category"
                            maxlength="25"
                            aria-describedby="other-category-help"
                            placeholder="Specify other category if applicable"
                            value="<?= plant_escape(
                                $editPlant['other_category'] ?? ''
                            ) ?>"
                        >

                        <small id="other-category-help">
                            Required only when Others is selected.
                        </small>

                    </div>

                    <div class="admin-user-field">
                        <label for="family">Family <span class="field-optional">(optional)</span></label>
                        <input type="text" id="family" name="family" maxlength="50"
                            placeholder="Example: Rosaceae"
                            value="<?= plant_escape($editPlant['family'] ?? '') ?>">
                    </div>

                    <div class="admin-user-field">
                        <label for="genus">Genus <span class="field-optional">(optional)</span></label>
                        <input type="text" id="genus" name="genus" maxlength="50"
                            placeholder="Example: Rosa"
                            value="<?= plant_escape($editPlant['genus'] ?? '') ?>">
                    </div>

                    <div class="admin-user-field">
                        <label for="scientific_name">Scientific Name <span class="field-optional">(optional)</span></label>
                        <input type="text" id="scientific_name" name="scientific_name" maxlength="100"
                            placeholder="Example: Rosa canina"
                            value="<?= plant_escape($editPlant['scientific_name'] ?? '') ?>">
                    </div>

                    <div class="admin-user-field admin-user-address">
                        <label for="observation_location">Observation Location <span class="field-optional">(optional)</span></label>
                        <input type="text" id="observation_location" name="observation_location" maxlength="150"
                            placeholder="Example: Kuching, Sarawak"
                            value="<?= plant_escape($editPlant['observation_location'] ?? '') ?>">
                        <small>Use an approximate public place only. This is used when no verified native range is available.</small>
                    </div>


                    <div class="admin-user-field admin-user-address">
                        <label for="native_range">Verified Native Range (optional)</label>
                        <input
                            type="text"
                            id="native_range"
                            name="native_range"
                            maxlength="150"
                            placeholder="Example: Southern Mexico to Panama"
                            value="<?= plant_escape($editPlant['native_range'] ?? '') ?>"
                        >
                        <small>Admin-verified botanical distribution. Explore uses this map before an observation location.</small>
                    </div>











                    <div class="admin-user-field admin-user-address">

                        <label for="plant_photo">
                            Plant Photo
                            <?= (!$editPlant || empty($editPlant['photo_path'])) ? '<span class="req">*</span>' : '' ?>
                        </label>

                        <input
                            type="file"
                            id="plant_photo"
                            name="plant_photo"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                            <?= $editPlant ? '' : 'required' ?>
                        >

                        <small>JPG, PNG or WEBP. Maximum size: 5 MB.</small>

                        <?php if (!empty($editPlant['photo_path'])): ?>

                            <p>Current photo:</p>

                            <img
                                src="<?= plant_escape($editPlant['photo_path']) ?>"
                                alt="Current plant photo"
                                width="100"
                                height="100"
                                loading="lazy"
                            >

                            <p>Select a new file only if you want to replace it.</p>

                        <?php endif; ?>

                    </div>





                    <div class="admin-user-field admin-user-address">

                        <label for="comments">
                            Comments / Observations <span class="req">*</span>
                        </label>

                        <textarea
                            id="comments"
                            name="comments"
                            rows="4"
                            maxlength="500"
                            required
                            placeholder="Enter comments or observations (maximum 500 characters)"
                        ><?= plant_escape(
                            $editPlant['comments'] ?? ''
                        ) ?></textarea>

                    </div>

                </div>

<div class="admin-user-form-actions">

                    <button
                        type="submit"
                        class="admin-user-primary-button"
                    >
                        <?= $editPlant ? 'Update Plant' : 'Add Plant' ?>
                    </button>

                    <?php if ($editPlant): ?>

                        <a
                            href="<?= plant_escape(plant_management_url()) ?>"
                            class="admin-user-cancel-button"
                        >
                            Cancel
                        </a>

                    <?php endif; ?>

                </div>

            </form>

        </section>


        <!-- PLANT RECORDS -->
        <section id="plant-records" class="admin-table-card admin-user-list-card">

            <div class="admin-user-section-heading">

                <div>
                    <p class="admin-user-kicker">
                        Plant Directory
                    </p>

                    <h2>Plant Records</h2>

                    <p>
                        View and manage plant information stored in WikiPlant.
                    </p>
                </div>

                <span class="admin-user-count">
                    <?= $totalPlants ?> Plants
                </span>

            </div>


            <!-- SEARCH -->
            <form method="get" action="<?= plant_escape(plant_management_url()) ?>#plant-records"
                  class="admin-user-form-actions">

                <div class="admin-user-field">

                    <label for="plant-search">
                        Search Plants
                    </label>

                    <input
                        type="search"
                        id="plant-search"
                        name="search"
                        placeholder="Search by plant name, family or genus"
                        value="<?= plant_escape($search) ?>"
                    >

                </div>

                <button
                    type="submit"
                    class="admin-user-primary-button"
                >
                    Search
                </button>

                <a
                    href="<?= plant_escape(plant_management_url()) ?>"
                    class="admin-user-cancel-button"
                >
                    Reset
                </a>

            </form>


            <div class="admin-table-scroll">

                <table class="admin-data-table">

                    <caption>
                        WikiPlant Plant Records
                    </caption>

                    <thead>

                        <tr>
                            <th>Plant ID</th>
                            <th>Photo</th>
                            <th>Plant Information</th>
                            <th>Comments</th>
                            <th>Actions</th>
                        </tr>

                    </thead>


                    <tbody>

                        <?php if (!$plants): ?>

                            <tr>
                                <td colspan="5">
                                    No plant records found.
                                </td>
                            </tr>

                        <?php endif; ?>


                        <?php foreach ($plants as $plant): ?>

                            <tr>

                                <td>
                                    <?= (int)$plant['plant_id'] ?>
                                </td>


                                <td>

                                    <?php if (!empty($plant['photo_path'])): ?>

                                        <img
                                            src="<?= plant_escape(
                                                $plant['photo_path']
                                            ) ?>"
                                            alt="<?= plant_escape(
                                                $plant['common_name']
                                            ) ?>"
                                            width="55"
                                            height="55"
                                            class="plant-management-photo"
                                        >

                                    <?php else: ?>

                                        No image

                                    <?php endif; ?>

                                </td>


                <td>
                    <strong><?= plant_escape($plant['plant_name'] ?: $plant['common_name']) ?></strong>
                    <?php if (!empty($plant['plant_category'])): ?>
                        <br>
                        Category: <?= plant_escape($plant['plant_category']) ?>
                        <?php if ($plant['plant_category'] === 'Others' && !empty($plant['other_category'])): ?>
                            (<?= plant_escape($plant['other_category']) ?>)
                        <?php endif; ?>
                    <?php endif; ?>



                </td>

                <td>

                    <?php if (!empty($plant['comments'])): ?>
                        <?= nl2br(plant_escape($plant['comments'])) ?>
                    <?php endif; ?>
                </td>










                                <td>

                                    <div class="admin-user-form-actions">

                                        <a
                                            href="<?= plant_escape(plant_management_url()) ?>?edit=<?= (int)$plant['plant_id'] ?>"
                                            class="admin-user-cancel-button"
                                        >
                                            Edit
                                        </a>


                                        <form
                                            method="post"
                                            action="<?= plant_escape(plant_management_url()) ?>"

                                        >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= plant_escape(
                                                    $_SESSION['csrf_token']
                                                ) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="delete"
                                            >

                                            <input
                                                type="hidden"
                                                name="plant_id"
                                                value="<?= (int)$plant['plant_id'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="admin-user-cancel-button"
                                            >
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

        <!-- CONTRIBUTION MANAGEMENT -->
        <section
            id="contribution-management"
            class="admin-table-card contribution-management-section"

        >

            <div class="admin-user-section-heading">
                <div>
                    <p class="admin-user-kicker">
                        Contribution Administration
                    </p>

                    <h2>Contribution Management</h2>

                    <p>
                        Review plant contributions submitted by users.
                    </p>

                    <p class="admin-record-count">
                        <?= (int)$totalContributions ?> contribution records
                    </p>
                </div>
            </div>

            <div class="admin-record-actions">
                <form method="get" action="<?= plant_escape(plant_management_url()) ?>#contribution-management" class="admin-record-search">
                    <label class="sr-only" for="contribution-status">Filter contributions by status</label>
                    <select id="contribution-status" name="contribution_status">
                        <option value="all" <?= $contributionStatus === 'all' ? 'selected' : '' ?>>All statuses</option>
                        <option value="pending" <?= $contributionStatus === 'pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="approved" <?= $contributionStatus === 'approved' ? 'selected' : '' ?>>Approved</option>
                        <option value="rejected" <?= $contributionStatus === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                        <option value="removed" <?= $contributionStatus === 'removed' ? 'selected' : '' ?>>Removed</option>
                    </select>
                    <button type="submit">Filter</button>
                </form>
            </div>

            <?php if ($contributionError !== ''): ?>

                <p class="admin-message" role="alert">
                    <?= plant_escape($contributionError) ?>
                </p>

            <?php elseif (!$contributions): ?>

                <p class="admin-message">
                    No contribution records found.
                </p>

            <?php else: ?>

                <div class="admin-table-scroll">

                    <table class="admin-data-table">

                        <caption>WikiPlant Contribution Records</caption>

                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Contributor</th>
                                <th>Plant Information</th>
                                <th>Photo</th>
                                <th>Comments</th>
                                <th>Accuracy</th>
                                <th>Status</th>
                                <th>Submitted At</th>
                                <th>Review</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($contributions as $contribution): ?>

                                <tr>
                                    <td>
                                        <?= (int)$contribution['contribute_id'] ?>
                                    </td>

                                    <td>
                                        <?= plant_escape($contribution['contributor_name']) ?>
                                    </td>

                                    <td>
                                        <strong>
                                            <?= plant_escape($contribution['plant_name']) ?>
                                        </strong>

                                        <br>

                                        Category:
                                        <?= plant_escape($contribution['plant_category']) ?>

                                        <?php if (!empty($contribution['other_category'])): ?>
                                            <br>
                                            Other:
                                            <?= plant_escape($contribution['other_category']) ?>
                                        <?php endif; ?>

                                        <?php if (!empty($contribution['observation_location'])): ?>
                                            <br>
                                            Observed near:
                                            <?= plant_escape($contribution['observation_location']) ?>
                                        <?php endif; ?>



                                    </td>

                                    <td>
                                        <?php
                                        $safeContributionPhoto = (
                                            !empty($contribution['photo_path']) &&
                                            preg_match(
                                                '~\Aimages/(?:contributions|plants)/[A-Za-z0-9_-]+\.(?:jpg|jpeg|png|webp|gif)\z~i',
                                                $contribution['photo_path']
                                            ) &&
                                            is_file(__DIR__ . '/' . $contribution['photo_path'])
                                        );
                                        ?>

                                        <?php if ($safeContributionPhoto): ?>

                                            <img
                                                src="<?= plant_escape($contribution['photo_path']) ?>"
                                                alt="Contribution plant photo"
                                                width="90"
                                                height="90"
                                                loading="lazy"
                                                class="contribution-photo-large"
                                            >

                                        <?php else: ?>

                                            <?= $contribution['status'] === 'removed'
                                                ? 'Image removed with Plant Record.'
                                                : 'No image' ?>

                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?= plant_escape($contribution['comments'] ?? '') ?>
                                    </td>

                                    <td>
                                        <?= plant_escape($contribution['accuracy'] ?? '') ?>
                                    </td>

                                    <td>
                                        <span class="plant-status-badge plant-status-<?= plant_escape(strtolower((string)$contribution['status'])) ?>">
    <?= plant_escape(ucfirst((string)$contribution['status'])) ?>
</span>
                                    </td>

       <td class="contribution-submitted-at">
            <?php
        $submittedTimestamp = strtotime(
    (string)($contribution['submitted_at'] ?? '')
);
?>

<?php if ($submittedTimestamp !== false): ?>
    <span class="contribution-date">
        <?= date('d M Y', $submittedTimestamp) ?>
    </span>
    <span class="contribution-time">
        <?= date('h:i A', $submittedTimestamp) ?>
    </span>
<?php else: ?>
    <?= plant_escape($contribution['submitted_at'] ?? '') ?>
<?php endif; ?>
                                    </td>

                                    <td class="contribution-review-cell">

                                        <?php if (in_array(
                                            $contribution['status'],
                                            ['pending'],
                                            true
                                        )): ?>

                                            <form
                                                method="post"
                                                action="<?= plant_escape(plant_management_url()) ?>#contribution-management"
                                                class="admin-user-form-actions"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= plant_escape($_SESSION['csrf_token']) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="review_contribution"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="contribute_id"
                                                    value="<?= (int)$contribution['contribute_id'] ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    name="status"
                                                    value="approved"
                                                    class="admin-user-cancel-button"

                                                >
                                                    Approve
                                                </button>

                                                <button
                                                    type="submit"
                                                    name="status"
                                                    value="rejected"
                                                    class="admin-user-cancel-button"

                                                >
                                                    Reject
                                                </button>

                                            </form>

                                        <?php else: ?>

                                            No action required

                                        <?php endif; ?>

                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

                <?php if ($totalContributionPages > 1): ?>

                    <div class="admin-user-form-actions contribution-pagination-actions">

                        <?php if ($contributionPage > 1): ?>

                            <a
                                class="admin-user-cancel-button"
                                href="<?= plant_escape(plant_management_url()) ?>?contribution_page=<?= $contributionPage - 1 ?>#contribution-management"
                            >
                                Previous
                            </a>

                        <?php endif; ?>

                        <span>
                            Page <?= (int)$contributionPage ?>
                            of <?= (int)$totalContributionPages ?>
                        </span>

                        <?php if ($contributionPage < $totalContributionPages): ?>

                            <a
                                class="admin-user-cancel-button"
                                href="<?= plant_escape(plant_management_url()) ?>?contribution_page=<?= $contributionPage + 1 ?>#contribution-management"
                            >
                                Next
                            </a>

                        <?php endif; ?>

                    </div>

                <?php endif; ?>

            <?php endif; ?>

        </section>

    </main>

</div>

<script>
    (function () {
        const category = document.getElementById('plant_category');
        const otherField = document.getElementById('other-category-field');
        const otherInput = document.getElementById('other_category');

        if (!category || !otherField || !otherInput) {
            return;
        }

        function syncOtherCategoryField() {
            const isOther = category.value === 'Others';
            otherField.hidden = !isOther;
            otherInput.required = isOther;
            otherInput.disabled = !isOther;
            otherInput.setAttribute('aria-required', isOther ? 'true' : 'false');
        }

        category.addEventListener('change', syncOtherCategoryField);
        syncOtherCategoryField();
    }());
</script>

</body>
</html>














