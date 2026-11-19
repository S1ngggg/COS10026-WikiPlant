
<?php
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/db_connect.inc.php';

/* Admin authentication */
if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$adminId = (int) $_SESSION['admin_id'];

$authStmt = mysqli_prepare(
    $conn,
    "SELECT admin_id FROM admin WHERE admin_id = ? LIMIT 1"
);

if (!$authStmt) {
    exit('Unable to verify administrator.');
}

mysqli_stmt_bind_param($authStmt, 'i', $adminId);
mysqli_stmt_execute($authStmt);
mysqli_stmt_store_result($authStmt);

$isAdmin = mysqli_stmt_num_rows($authStmt) === 1;
mysqli_stmt_close($authStmt);

if (!$isAdmin) {
    $_SESSION = [];
    session_destroy();
    header('Location: login.php');
    exit;
}

function plant_escape($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

$errorMessage = '';
$successMessage = '';

/* Handle form submissions */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        $errorMessage = 'Invalid request. Please refresh the page.';
    } else {
        $action = $_POST['action'] ?? '';

        /* Add or update plant */
        if ($action === 'save') {
            $plantId = filter_var(
                $_POST['plant_id'] ?? '',
                FILTER_VALIDATE_INT
            );

            $scientificName = trim($_POST['scientific_name'] ?? '');
            $commonName = trim($_POST['common_name'] ?? '');
            $family = trim($_POST['family'] ?? '');
            $genus = trim($_POST['genus'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $photoPath = trim($_POST['photo_path'] ?? '');

            if (
                $scientificName === '' ||
                $commonName === '' ||
                $family === '' ||
                $genus === ''
            ) {
                $errorMessage = 'Please complete all required fields.';
            } elseif (
                mb_strlen($scientificName) > 100 ||
                mb_strlen($commonName) > 100 ||
                mb_strlen($family) > 50 ||
                mb_strlen($genus) > 50 ||
                mb_strlen($photoPath) > 255
            ) {
                $errorMessage = 'One or more fields exceed the allowed length.';
            } elseif (
                $photoPath !== '' &&
                (
                    str_contains($photoPath, '..') ||
                    str_contains($photoPath, '\\') ||
                    preg_match('/[\x00-\x1F]/', $photoPath) ||
                    !preg_match(
                        '~\A[A-Za-z0-9_./-]+\.(jpg|jpeg|png|webp|gif)\z~i',
                        $photoPath
                    )
                )
            ) {
                $errorMessage = 'Please enter a valid relative image path.';
            } elseif (
                isset($_POST['plant_id']) &&
                $_POST['plant_id'] !== '' &&
                (!$plantId || $plantId < 1)
            ) {
                $errorMessage = 'Invalid plant ID.';
            } else {
                if ($plantId) {
                    $stmt = mysqli_prepare(
                        $conn,
                        "UPDATE plant
                         SET scientific_name = ?,
                             common_name = ?,
                             family = ?,
                             genus = ?,
                             description = ?,
                             photo_path = ?
                         WHERE plant_id = ?"
                    );

                    if ($stmt) {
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

                        if (mysqli_stmt_execute($stmt)) {
                            $successMessage = 'Plant updated successfully.';
                        } else {
                            $errorMessage = 'Unable to update plant.';
                        }

                        mysqli_stmt_close($stmt);
                    } else {
                        $errorMessage = 'Unable to prepare update request.';
                    }
                } else {
                    $stmt = mysqli_prepare(
                        $conn,
                        "INSERT INTO plant
                         (scientific_name, common_name, family,
                          genus, description, photo_path)
                         VALUES (?, ?, ?, ?, ?, ?)"
                    );

                    if ($stmt) {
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

                        if (mysqli_stmt_execute($stmt)) {
                            $successMessage = 'Plant added successfully.';
                        } else {
                            $errorMessage = 'Unable to add plant.';
                        }

                        mysqli_stmt_close($stmt);
                    } else {
                        $errorMessage = 'Unable to prepare insert request.';
                    }
                }
            }
        }

        /* Delete plant */
        elseif ($action === 'delete') {
            $plantId = filter_var(
                $_POST['plant_id'] ?? '',
                FILTER_VALIDATE_INT
            );

            if (!$plantId || $plantId < 1) {
                $errorMessage = 'Invalid plant ID.';
            } else {
                $stmt = mysqli_prepare(
                    $conn,
                    "DELETE FROM plant WHERE plant_id = ?"
                );

                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'i', $plantId);

                    if (mysqli_stmt_execute($stmt)) {
                        $successMessage = mysqli_stmt_affected_rows($stmt) === 1
                            ? 'Plant deleted successfully.'
                            : 'Plant record was not found.';
                    } else {
                        $errorMessage = 'Unable to delete plant.';
                    }

                    mysqli_stmt_close($stmt);
                } else {
                    $errorMessage = 'Unable to prepare delete request.';
                }
            }
        }
    }
}

/* Load plant record for editing */
$editPlant = null;

if (isset($_GET['edit'])) {
    $editId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);

    if ($editId && $editId > 0) {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT plant_id, scientific_name, common_name,
                    family, genus, description, photo_path
             FROM plant WHERE plant_id = ?"
        );

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $editId);
            mysqli_stmt_execute($stmt);

            mysqli_stmt_bind_result(
                $stmt,
                $id,
                $scientificName,
                $commonName,
                $family,
                $genus,
                $description,
                $photoPath
            );

            if (mysqli_stmt_fetch($stmt)) {
                $editPlant = [
                    'plant_id' => $id,
                    'scientific_name' => $scientificName,
                    'common_name' => $commonName,
                    'family' => $family,
                    'genus' => $genus,
                    'description' => $description,
                    'photo_path' => $photoPath
                ];
            }

            mysqli_stmt_close($stmt);
        }
    }
}

/* Load all plants */
$plants = [];
$result = mysqli_query(
    $conn,
    "SELECT plant_id, scientific_name, common_name,
            family, genus, description, photo_path
     FROM plant
     ORDER BY plant_id DESC"
);

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $plants[] = $row;
    }

    mysqli_free_result($result);
} else {
    $errorMessage = 'Unable to retrieve plant records.';
}

$totalPlants = count($plants);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Plants Management - WikiPlant</title>
    <link rel="stylesheet" href="css/style.css?v=plants-management-1">
</head>

<body class="admin-page">

<div class="admin-shell">

    <aside class="admin-sidebar">
        <div class="admin-sidebar-header">
            <h2>WikiPlant</h2>
            <p>Administration</p>
        </div>

        <nav class="admin-side-nav">
            <a class="admin-side-link" href="admin.php">
                Dashboard
            </a>

            <a class="admin-side-link" href="manage_users.php">
                User Management
            </a>

            <a class="admin-side-link" href="view_register.php">
                Registration Records
            </a>

            <a class="admin-side-link" href="view_contribute.php">
                Contribution Records
            </a>

            <a class="admin-side-link" href="view_enquiry.php">
                Enquiry Records
            </a>

            <a class="admin-side-link active" href="manage_plants.php">
                Plants Management
            </a>
        </nav>

        <div class="admin-sidebar-footer">
            <a class="admin-side-link" href="logout.php">
                Log Out
            </a>
        </div>
    </aside>

    <main class="admin-workspace">

        <header class="admin-table-header">
            <div>
                <h1>Plants Management</h1>
                <p>Manage the plant information stored in WikiPlant.</p>
            </div>

            <a class="admin-site-link" href="index.php">
                Back to Website
            </a>
        </header>

        <?php if ($successMessage !== ''): ?>
            <p class="admin-message" role="status">
                <?= plant_escape($successMessage) ?>
            </p>
        <?php endif; ?>

        <?php if ($errorMessage !== ''): ?>
            <p class="admin-message" role="alert">
                <?= plant_escape($errorMessage) ?>
            </p>
        <?php endif; ?>

        <section class="admin-table-card" style="margin-bottom: 28px;">
            <div style="padding: 24px;">
                <h2>
                    <?= $editPlant ? 'Edit Plant' : 'Add New Plant' ?>
                </h2>

                <p>Enter the plant information below.</p>
            </div>

            <form method="post" action="manage_plants.php"
                  style="padding: 0 24px 24px;">

                <input type="hidden" name="csrf_token"
                       value="<?= plant_escape($_SESSION['csrf_token']) ?>">

                <input type="hidden" name="action" value="save">

                <input type="hidden" name="plant_id"
                       value="<?= plant_escape($editPlant['plant_id'] ?? '') ?>">

                <div class="plant-management-form-grid"
                     style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px;">

                    <div>
                        <label for="common_name">Common Name *</label>
                        <input type="text" id="common_name"
                               name="common_name" maxlength="100"
                               value="<?= plant_escape($editPlant['common_name'] ?? '') ?>"
                               required>
                    </div>

                    <div>
                        <label for="scientific_name">Scientific Name *</label>
                        <input type="text" id="scientific_name"
                               name="scientific_name" maxlength="100"
                               value="<?= plant_escape($editPlant['scientific_name'] ?? '') ?>"
                               required>
                    </div>

                    <div>
                        <label for="family">Family *</label>
                        <input type="text" id="family"
                               name="family" maxlength="50"
                               value="<?= plant_escape($editPlant['family'] ?? '') ?>"
                               required>
                    </div>

                    <div>
                        <label for="genus">Genus *</label>
                        <input type="text" id="genus"
                               name="genus" maxlength="50"
                               value="<?= plant_escape($editPlant['genus'] ?? '') ?>"
                               required>
                    </div>

                    <div style="grid-column:1/-1;">
                        <label for="photo_path">Photo Path</label>
                        <input type="text" id="photo_path"
                               name="photo_path" maxlength="255"
                               placeholder="images/plants/example.jpg"
                               value="<?= plant_escape($editPlant['photo_path'] ?? '') ?>">
                        <small>Enter a relative path to an existing image.</small>
                    </div>

                    <div style="grid-column:1/-1;">
                        <label for="description">Description</label>
                        <textarea id="description" name="description"
                                  rows="5"><?= plant_escape($editPlant['description'] ?? '') ?></textarea>
                    </div>

                </div>

                <div style="display:flex;gap:10px;margin-top:22px;">
                    <button type="submit">
                        <?= $editPlant ? 'Save Changes' : 'Add Plant' ?>
                    </button>

                    <?php if ($editPlant): ?>
                        <a class="admin-site-link" href="manage_plants.php">
                            Cancel
                        </a>
                    <?php endif; ?>
                </div>

            </form>
        </section>

        <section class="admin-table-card">

            <div style="padding:24px;">
                <h2>Plant Records</h2>
                <p>Total plants: <?= $totalPlants ?></p>
            </div>

            <div class="admin-table-scroll">
                <table class="admin-data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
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
                    <?php if ($totalPlants === 0): ?>
                        <tr>
                            <td colspan="8">No plant records found.</td>
                        </tr>
                    <?php else: ?>

                        <?php foreach ($plants as $plant): ?>
                            <tr>
                                <td><?= (int) $plant['plant_id'] ?></td>

                                <td>
                                    <?php
                                    $path = (string) ($plant['photo_path'] ?? '');
                                    $validImage = preg_match(
                                        '~\A[A-Za-z0-9_./-]+\.(jpg|jpeg|png|webp|gif)\z~i',
                                        $path
                                    ) && !str_contains($path, '..')
                                      && !str_contains($path, '\\');
                                    ?>

                                    <?php if ($validImage): ?>
                                        <img
                                            src="<?= plant_escape($path) ?>"
                                            alt="<?= plant_escape($plant['common_name']) ?>"
                                            loading="lazy"
                                            style="width:65px;height:65px;object-fit:cover;border-radius:7px;">
                                    <?php else: ?>
                                        No image
                                    <?php endif; ?>
                                </td>

                                <td><?= plant_escape($plant['common_name']) ?></td>

                                <td>
                                    <em><?= plant_escape($plant['scientific_name']) ?></em>
                                </td>

                                <td><?= plant_escape($plant['family']) ?></td>

                                <td><?= plant_escape($plant['genus']) ?></td>

                                <td>
                                    <?= plant_escape(
                                        mb_strimwidth(
                                            (string) ($plant['description'] ?? ''),
                                            0,
                                            100,
                                            '...'
                                        )
                                    ) ?>
                                </td>

                                <td>
                                    <div style="display:flex;gap:7px;flex-wrap:wrap;">

                                        <a class="admin-site-link"
                                           href="manage_plants.php?edit=<?= (int) $plant['plant_id'] ?>">
                                            Edit
                                        </a>

                                        <form method="post"
                                              action="manage_plants.php"
                                              onsubmit="return confirm('Are you sure you want to delete this plant?');">

                                            <input type="hidden" name="csrf_token"
                                                   value="<?= plant_escape($_SESSION['csrf_token']) ?>">

                                            <input type="hidden" name="action"
                                                   value="delete">

                                            <input type="hidden" name="plant_id"
                                                   value="<?= (int) $plant['plant_id'] ?>">

                                            <button type="submit">
                                                Delete
                                            </button>
                                        </form>

                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

    </main>
</div>

<style>
.plant-management-form-grid input,
.plant-management-form-grid textarea {
    display: block;
    width: 100%;
    box-sizing: border-box;
    margin-top: 7px;
    padding: 11px 12px;
    border: 1px solid var(--line, #ccc);
    border-radius: 5px;
    background: var(--paper-card, #fff);
    color: var(--ink, #222);
    font: inherit;
}

.plant-management-form-grid label {
    font-weight: 600;
    font-size: 13px;
}

.plant-management-form-grid small {
    display: block;
    margin-top: 5px;
    color: var(--ink-soft, #666);
    font-size: 12px;
}

@media (max-width: 650px) {
    .plant-management-form-grid {
        grid-template-columns: 1fr !important;
    }
}
</style>

</body>
</html>
