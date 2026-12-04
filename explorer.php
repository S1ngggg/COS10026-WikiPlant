<?php
/** Searches and displays plant records from the WikiPlant database. */
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/db_connect.inc.php';

$pageTitle = 'Explore - WikiPlant';
$bodyClass = 'explorer-page';
$cssVersion = 'explorer-search-1';

$searchTerm = '';
$searchType = 'all';
$plants = [];
$searchError = '';
$searchSubmitted = false;

function explorer_escape($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

/* Process public plant search */
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['search'])) {

    $searchSubmitted = true;

    $searchTerm = trim(
        is_string($_GET['search']) ? $_GET['search'] : ''
    );

    $searchType = is_string($_GET['type'] ?? null)
        ? $_GET['type']
        : 'all';

    $allowedTypes = [
        'all',
        'common_name',
        'scientific_name',
        'family',
        'genus'
    ];

    if (!in_array($searchType, $allowedTypes, true)) {
        $searchError = 'Invalid search category.';
    } elseif ($searchTerm === '') {
        $searchError = 'Please enter a keyword to search.';
    } elseif (mb_strlen($searchTerm) > 100) {
        $searchError = 'Search keyword must not exceed 100 characters.';
    } else {

        $keyword = '%' . $searchTerm . '%';

        $searchColumns = [
            'common_name' => 'common_name',
            'scientific_name' => 'scientific_name',
            'family' => 'family',
            'genus' => 'genus'
        ];

        if ($searchType === 'all') {
            $sql = "
                SELECT plant_id, scientific_name,
                       COALESCE(NULLIF(common_name, ''), plant_name) AS common_name,
                       family, genus,
                       COALESCE(NULLIF(description, ''), comments) AS description,
                       photo_path
                FROM plant
                WHERE common_name LIKE ?
                   OR plant_name LIKE ?
                   OR scientific_name LIKE ?
                   OR family LIKE ?
                   OR genus LIKE ?
                ORDER BY common_name ASC
                LIMIT 50
            ";
        } elseif ($searchType === 'common_name') {
            $sql = "
                SELECT plant_id, scientific_name,
                       COALESCE(NULLIF(common_name, ''), plant_name) AS common_name,
                       family, genus,
                       COALESCE(NULLIF(description, ''), comments) AS description,
                       photo_path
                FROM plant
                WHERE common_name LIKE ?
                   OR plant_name LIKE ?
                ORDER BY common_name ASC
                LIMIT 50
            ";
        } else {
            $column = $searchColumns[$searchType];

            $sql = "
                SELECT plant_id, scientific_name,
                       COALESCE(NULLIF(common_name, ''), plant_name) AS common_name,
                       family, genus,
                       COALESCE(NULLIF(description, ''), comments) AS description,
                       photo_path
                FROM plant
                WHERE `$column` LIKE ?
                ORDER BY common_name ASC
                LIMIT 50
            ";
        }

        $stmt = mysqli_prepare($conn, $sql);

        if ($stmt) {

            if ($searchType === 'all') {
                mysqli_stmt_bind_param(
                    $stmt,
                    'sssss',
                    $keyword,
                    $keyword,
                    $keyword,
                    $keyword,
                    $keyword
                );
            } elseif ($searchType === 'common_name') {
                mysqli_stmt_bind_param(
                    $stmt,
                    'ss',
                    $keyword,
                    $keyword
                );
            } else {
                mysqli_stmt_bind_param(
                    $stmt,
                    's',
                    $keyword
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

            } else {
                $searchError = 'Unable to search plants. Please try again.';
            }

            mysqli_stmt_close($stmt);

        } else {
            $searchError = 'Unable to prepare plant search.';
        }
    }
}

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta
        name="description"
        content="Explore and search the WikiPlant database by plant name, scientific name, family or genus."
    >

    <meta name="author" content="WikiPlant Project Team">
    <title><?= explorer_escape($pageTitle) ?></title>

    <link
        rel="stylesheet"
        href="css/style.css?v=<?= urlencode($cssVersion) ?>"
    >
</head>

<body class="<?= explorer_escape($bodyClass) ?>">

<?php include __DIR__ . '/includes/header.inc'; ?>

<main id="main-content">

    <div class="page-header explorer-index-header">
        <div class="wrap">

            <span class="kicker">Section A</span>

            <h1>Explorer</h1>

            <p>
                Explore the WikiPlant collection by family, genus or species.
                Search the plant database to find information about different plants.
            </p>

            <p class="fam-common">
                <a href="identify.php" class="cta-btn">
                    Verify your plant
                </a>
            </p>

        </div>
    </div>

    <!-- Public Plant Search -->
    <section class="wrap explorer-search-section"
             aria-labelledby="explorer-search-heading">

        <div class="explorer-search-container">

            <div class="explorer-search-heading">
                <span class="kicker">Plant Database</span>

                <h2 id="explorer-search-heading">
                    Search Plants
                </h2>

                <p>
                    Find plants using their common name, scientific name,
                    family or genus.
                </p>
            </div>

            <form method="get"
                  action="explorer.php"
                  class="explorer-search-form">

                <div class="explorer-search-field">

                    <label for="plant-search">
                        Search Keyword
                    </label>

                    <input
                        type="search"
                        id="plant-search"
                        name="search"
                        maxlength="100"
                        placeholder="e.g. Snake Plant, Rosa, Rosaceae..."
                        value="<?= explorer_escape($searchTerm) ?>"
                        required
                    >

                </div>

                <div class="explorer-search-field">

                    <label for="search-type">
                        Search By
                    </label>

                    <select id="search-type" name="type">

                        <option value="all"
                            <?= $searchType === 'all' ? 'selected' : '' ?>>
                            All Categories
                        </option>

                        <option value="common_name"
                            <?= $searchType === 'common_name' ? 'selected' : '' ?>>
                            Common Name
                        </option>

                        <option value="scientific_name"
                            <?= $searchType === 'scientific_name' ? 'selected' : '' ?>>
                            Scientific Name
                        </option>

                        <option value="family"
                            <?= $searchType === 'family' ? 'selected' : '' ?>>
                            Family
                        </option>

                        <option value="genus"
                            <?= $searchType === 'genus' ? 'selected' : '' ?>>
                            Genus
                        </option>

                    </select>

                </div>

                <div class="explorer-search-actions">

                    <button type="submit" class="cta-btn">
                        Search Plants
                    </button>

                    <a href="explorer.php" class="btn btn-outline">
                        Reset
                    </a>

                </div>

            </form>

            <?php if ($searchError !== ''): ?>

                <p class="plant-search-message" role="alert">
                    <?= explorer_escape($searchError) ?>
                </p>

            <?php elseif ($searchSubmitted): ?>

                <div class="explorer-search-results">

                    <h3>
                        Search Results
                        (<?= count($plants) ?>)
                    </h3>

                    <?php if ($plants): ?>

                        <div class="plant-search-results">

                            <?php foreach ($plants as $plant): ?>

                                <article class="plant-search-card">

                                    <?php
                                    $photo = (string) ($plant['photo_path'] ?? '');

                                    $validPhoto = $photo !== ''
                                        && preg_match(
                                            '~\A[A-Za-z0-9_./-]+\.(jpg|jpeg|png|webp|gif)\z~i',
                                            $photo
                                        )
                                        && !str_contains($photo, '..')
                                        && !str_contains($photo, '\\');
                                    ?>

                                    <?php if ($validPhoto): ?>

                                        <img
                                            src="<?= explorer_escape($photo) ?>"
                                            alt="<?= explorer_escape($plant['common_name']) ?>"
                                            loading="lazy"
                                        >

                                    <?php endif; ?>

                                    <div class="plant-search-card-content">

                                        <h3>
                                            <?= explorer_escape($plant['common_name']) ?>
                                        </h3>

                                        <p>
                                            <strong>Scientific Name:</strong>
                                            <em>
                                                <?= explorer_escape($plant['scientific_name']) ?>
                                            </em>
                                        </p>

                                        <p>
                                            <strong>Family:</strong>
                                            <?= explorer_escape($plant['family']) ?>
                                        </p>

                                        <p>
                                            <strong>Genus:</strong>
                                            <?= explorer_escape($plant['genus']) ?>
                                        </p>

                                        <?php if (!empty($plant['description'])): ?>

                                            <p>
                                                <?= explorer_escape($plant['description']) ?>
                                            </p>

                                        <?php endif; ?>

                                    </div>

                                </article>

                            <?php endforeach; ?>

                        </div>

                    <?php else: ?>

                        <p class="plant-search-message">
                            No plants found. Please try another keyword.
                        </p>

                    <?php endif; ?>

                </div>

            <?php endif; ?>

        </div>

    </section>

    <!-- Existing Explorer Categories -->
    <div class="wrap">

        <div class="index-grid">

            <article class="index-card">

                <span class="no">Rank 1</span>

                <h2>By family</h2>

                <p>
                    Browse plants according to their botanical family.
                    Explore family descriptions and the genera classified
                    under each family.
                </p>

                <a class="btn btn-outline" href="explorer-family.php">
                    Browse families
                </a>

            </article>

            <article class="index-card">

                <span class="no">Rank 2</span>

                <h2>By genus</h2>

                <p>
                    Explore genera grouped under their respective families
                    and discover the species recorded within each genus.
                </p>

                <a class="btn btn-outline" href="explorer-genus.php">
                    Browse genera
                </a>

            </article>

            <article class="index-card">

                <span class="no">Rank 3</span>

                <h2>By species</h2>

                <p>
                    View individual plant records, including their
                    classification, descriptions and botanical information.
                </p>

                <a class="btn btn-outline" href="explorer-species.php">
                    Browse species
                </a>

            </article>

        </div>

    </div>

    <div class="wrap cta-wrap">

        <div class="cta-text-box">

            <h2>Help Us Grow the Index</h2>

            <p>
                WikiPlant is powered by a community of plant enthusiasts.
                See who is building our database or join us to share
                your own knowledge.
            </p>

            <a href="contributor.php" class="cta-btn">
                Meet Our Contributors
            </a>

        </div>

    </div>

</main>

<?php include __DIR__ . '/includes/footer.inc'; ?>

</body>
</html>

