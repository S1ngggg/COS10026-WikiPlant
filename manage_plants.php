
<?php
require_once __DIR__ . '/includes/session.php';

// Admin authentication
if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/includes/db_connect.inc.php';

$adminId = filter_var($_SESSION['admin_id'], FILTER_VALIDATE_INT);

if (!$adminId || $adminId < 1) {
    unset($_SESSION['admin_id'], $_SESSION['username']);
    header('Location: login.php');
    exit;
}

// Verify administrator account.
$adminCheck = mysqli_prepare(
    $conn,
    'SELECT admin_id FROM `admin` WHERE admin_id = ? LIMIT 1'
);

mysqli_stmt_bind_param($adminCheck, 'i', $adminId);
mysqli_stmt_execute($adminCheck);
mysqli_stmt_store_result($adminCheck);

if (mysqli_stmt_num_rows($adminCheck) !== 1) {
    mysqli_stmt_close($adminCheck);
    unset($_SESSION['admin_id'], $_SESSION['username']);
    header('Location: login.php');
    exit;
}

mysqli_stmt_close($adminCheck);

// Output escaping
function plant_escape($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Redirect after successful operations.
function redirect_plants(): void
{
    header('Location: manage_plants.php');
    exit;
}

$message = '';
$error = '';
$editPlant = null;

// Process form submissions.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        http_response_code(403);
        exit('Invalid security token. Please refresh the page.');
    }

    $action = $_POST['action'] ?? '';

    try {

        // ADD PLANT
        if ($action === 'add') {

            $commonName = trim((string)($_POST['common_name'] ?? ''));
            $scientificName = trim((string)($_POST['scientific_name'] ?? ''));
            $family = trim((string)($_POST['family'] ?? ''));
            $genus = trim((string)($_POST['genus'] ?? ''));
            $description = trim((string)($_POST['description'] ?? ''));
            $photoPath = trim((string)($_POST['photo_path'] ?? ''));

            if (
                $commonName === '' ||
                $scientificName === '' ||
                $family === '' ||
                $genus === ''
            ) {
                throw new RuntimeException(
                    'Please complete all required plant information.'
                );
            }

            if (
                strlen($commonName) > 100 ||
                strlen($scientificName) > 100 ||
                strlen($family) > 50 ||
                strlen($genus) > 50 ||
                strlen($photoPath) > 255
            ) {
                throw new RuntimeException(
                    'One or more fields exceed the maximum allowed length.'
                );
            }

            $stmt = mysqli_prepare(
                $conn,
                'INSERT INTO `plant`
                (scientific_name, common_name, family, genus, description, photo_path)
                VALUES (?, ?, ?, ?, ?, ?)'
            );

            mysqli_stmt_bind_param(
                $stmt,
                'ssssss',
                $scientificName,
                $commonName,
                $family,
                $genus,
                $description,
                $photoPath
            );

            if (!mysqli_stmt_execute($stmt)) {
                throw new RuntimeException('Unable to add plant.');
            }

            mysqli_stmt_close($stmt);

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

            $commonName = trim((string)($_POST['common_name'] ?? ''));
            $scientificName = trim((string)($_POST['scientific_name'] ?? ''));
            $family = trim((string)($_POST['family'] ?? ''));
            $genus = trim((string)($_POST['genus'] ?? ''));
            $description = trim((string)($_POST['description'] ?? ''));
            $photoPath = trim((string)($_POST['photo_path'] ?? ''));

            if (!$plantId || $plantId < 1) {
                throw new RuntimeException('Invalid plant ID.');
            }

            if (
                $commonName === '' ||
                $scientificName === '' ||
                $family === '' ||
                $genus === ''
            ) {
                throw new RuntimeException(
                    'Please complete all required plant information.'
                );
            }

            if (
                strlen($commonName) > 100 ||
                strlen($scientificName) > 100 ||
                strlen($family) > 50 ||
                strlen($genus) > 50 ||
                strlen($photoPath) > 255
            ) {
                throw new RuntimeException(
                    'One or more fields exceed the maximum allowed length.'
                );
            }

            $stmt = mysqli_prepare(
                $conn,
                'UPDATE `plant`
                 SET scientific_name = ?,
                     common_name = ?,
                     family = ?,
                     genus = ?,
                     description = ?,
                     photo_path = ?
                 WHERE plant_id = ?'
            );

            mysqli_stmt_bind_param(
                $stmt,
                'ssssssi',
                $scientificName,
                $commonName,
                $family,
                $genus,
                $description,
                $photoPath,
                $plantId
            );

            if (!mysqli_stmt_execute($stmt)) {
                throw new RuntimeException('Unable to update plant.');
            }

            if (mysqli_stmt_affected_rows($stmt) === 0) {

                $check = mysqli_prepare(
                    $conn,
                    'SELECT plant_id FROM `plant` WHERE plant_id = ?'
                );

                mysqli_stmt_bind_param($check, 'i', $plantId);
                mysqli_stmt_execute($check);
                mysqli_stmt_store_result($check);

                $exists = mysqli_stmt_num_rows($check) === 1;

                mysqli_stmt_close($check);

                if (!$exists) {
                    throw new RuntimeException('Plant record not found.');
                }
            }

            mysqli_stmt_close($stmt);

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

            $stmt = mysqli_prepare(
                $conn,
                'DELETE FROM `plant` WHERE plant_id = ?'
            );

            mysqli_stmt_bind_param($stmt, 'i', $plantId);

            if (!mysqli_stmt_execute($stmt)) {
                throw new RuntimeException('Unable to delete plant.');
            }

            if (mysqli_stmt_affected_rows($stmt) !== 1) {
                throw new RuntimeException('Plant record not found.');
            }

            mysqli_stmt_close($stmt);

            $_SESSION['plant_management_message'] =
                'Plant deleted successfully.';

            redirect_plants();
        }

        else {
            throw new RuntimeException('Invalid operation.');
        }

    } catch (Throwable $exception) {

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
            'SELECT plant_id, scientific_name, common_name,
                    family, genus, description, photo_path
             FROM `plant`
             WHERE plant_id = ?'
        );

        mysqli_stmt_bind_param($stmt, 'i', $editId);
        mysqli_stmt_execute($stmt);

        mysqli_stmt_bind_result(
            $stmt,
            $editPlantId,
            $editScientificName,
            $editCommonName,
            $editFamily,
            $editGenus,
            $editDescription,
            $editPhotoPath
        );

        if (mysqli_stmt_fetch($stmt)) {
            $editPlant = [
                'plant_id' => $editPlantId,
                'scientific_name' => $editScientificName,
                'common_name' => $editCommonName,
                'family' => $editFamily,
                'genus' => $editGenus,
                'description' => $editDescription,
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
$search = trim((string)($_GET['search'] ?? ''));

$plants = [];

if ($search !== '') {

    $keyword = '%' . $search . '%';

    $stmt = mysqli_prepare(
        $conn,
        'SELECT plant_id, scientific_name, common_name,
                family, genus, description, photo_path
         FROM `plant`
         WHERE common_name LIKE ?
            OR scientific_name LIKE ?
            OR family LIKE ?
            OR genus LIKE ?
         ORDER BY plant_id DESC'
    );

    mysqli_stmt_bind_param(
        $stmt,
        'ssss',
        $keyword,
        $keyword,
        $keyword,
        $keyword
    );

} else {

    $stmt = mysqli_prepare(
        $conn,
        'SELECT plant_id, scientific_name, common_name,
                family, genus, description, photo_path
         FROM `plant`
         ORDER BY plant_id DESC'
    );
}

if (mysqli_stmt_execute($stmt)) {

    mysqli_stmt_bind_result(
        $stmt,
        $plantId,
        $scientificName,
        $commonName,
        $family,
        $genus,
        $description,
        $photoPath
    );

    while (mysqli_stmt_fetch($stmt)) {

        $plants[] = [
            'plant_id' => $plantId,
            'scientific_name' => $scientificName,
            'common_name' => $commonName,
            'family' => $family,
            'genus' => $genus,
            'description' => $description,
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

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Plants Management - WikiPlant</title>

    <link rel="stylesheet" href="css/style.css?v=plants-management-3">
</head>

<body class="admin-page admin-user-management">

<div class="admin-shell">

    <!-- ADMIN SIDEBAR -->
    <?php
$adminSidebarActive = 'manage-plants';
$adminSidebarMode = 'database';
require 'includes/admin_sidebar.inc.php';
?>


    <!-- MAIN WORKSPACE -->
    <main class="admin-workspace">

        <header class="admin-table-header">

            <div>
                <p class="admin-eyebrow">
                    WIKIPLANT ADMINISTRATION
                </p>

                <h1>Plants Management</h1>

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

            <form method="post" action="manage_plants.php">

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

                        <label for="common_name">
                            Common Name
                        </label>

                        <input
                            type="text"
                            id="common_name"
                            name="common_name"
                            maxlength="100"
                            required
                            placeholder="Enter common name"
                            value="<?= plant_escape(
                                $editPlant['common_name'] ?? ''
                            ) ?>"
                        >

                    </div>


                    <div class="admin-user-field">

                        <label for="scientific_name">
                            Scientific Name
                        </label>

                        <input
                            type="text"
                            id="scientific_name"
                            name="scientific_name"
                            maxlength="100"
                            required
                            placeholder="Enter scientific name"
                            value="<?= plant_escape(
                                $editPlant['scientific_name'] ?? ''
                            ) ?>"
                        >

                    </div>


                    <div class="admin-user-field">

                        <label for="family">
                            Family
                        </label>

                        <input
                            type="text"
                            id="family"
                            name="family"
                            maxlength="50"
                            required
                            placeholder="Enter plant family"
                            value="<?= plant_escape(
                                $editPlant['family'] ?? ''
                            ) ?>"
                        >

                    </div>


                    <div class="admin-user-field">

                        <label for="genus">
                            Genus
                        </label>

                        <input
                            type="text"
                            id="genus"
                            name="genus"
                            maxlength="50"
                            required
                            placeholder="Enter plant genus"
                            value="<?= plant_escape(
                                $editPlant['genus'] ?? ''
                            ) ?>"
                        >

                    </div>


                    <div class="admin-user-field admin-user-address">

                        <label for="photo_path">
                            Photo Path
                        </label>

                        <input
                            type="text"
                            id="photo_path"
                            name="photo_path"
                            maxlength="255"
                            placeholder="Example: images/plants/rose.jpg"
                            value="<?= plant_escape(
                                $editPlant['photo_path'] ?? ''
                            ) ?>"
                        >

                    </div>


                    <div class="admin-user-field admin-user-address">

                        <label for="description">
                            Description
                        </label>

                        <textarea
                            id="description"
                            name="description"
                            rows="4"
                            placeholder="Enter plant description"
                        ><?= plant_escape(
                            $editPlant['description'] ?? ''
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
                            href="manage_plants.php"
                            class="admin-user-cancel-button"
                        >
                            Cancel
                        </a>

                    <?php endif; ?>

                </div>

            </form>

        </section>


        <!-- PLANT RECORDS -->
        <section class="admin-table-card admin-user-list-card">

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
            <form method="get" action="manage_plants.php"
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
                    href="manage_plants.php"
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
                            <th>Common Name</th>
                            <th>Scientific Name</th>
                            <th>Family</th>
                            <th>Genus</th>
                            <th>Description</th>
                            <th>Actions</th>
                        </tr>

                    </thead>


                    <tbody>

                        <?php if (!$plants): ?>

                            <tr>
                                <td colspan="8">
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
                                            style="object-fit:cover;border-radius:5px;"
                                        >

                                    <?php else: ?>

                                        No image

                                    <?php endif; ?>

                                </td>


                                <td>
                                    <?= plant_escape($plant['common_name']) ?>
                                </td>


                                <td>
                                    <i><?= plant_escape(
                                        $plant['scientific_name']
                                    ) ?></i>
                                </td>


                                <td>
                                    <?= plant_escape($plant['family']) ?>
                                </td>


                                <td>
                                    <?= plant_escape($plant['genus']) ?>
                                </td>


                                <td>
                                    <?= plant_escape($plant['description']) ?>
                                </td>


                                <td>

                                    <div class="admin-user-form-actions">

                                        <a
                                            href="manage_plants.php?edit=<?= (int)$plant['plant_id'] ?>"
                                            class="admin-user-cancel-button"
                                        >
                                            Edit
                                        </a>


                                        <form
                                            method="post"
                                            action="manage_plants.php"
                                            onsubmit="return confirm('Are you sure you want to delete this plant?');"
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

    </main>

</div>

</body>
</html>
