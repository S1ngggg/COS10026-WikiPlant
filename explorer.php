<?php
/** Displays the WikiPlant botanical browsing index. */
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/db_connect.inc';
require_once __DIR__ . '/includes/explorer_catalog.inc';

$pageTitle = 'Explore - WikiPlant';
$bodyClass = 'explorer-page';
$cssVersion = 'catalog-db-1';
$catalogCounts = ['families' => 0, 'genera' => 0, 'plants' => 0];

try {
    $catalogCounts = explorer_catalog_count(explorer_catalog_load($conn));
} catch (Throwable $exception) {
    error_log('Explore index catalogue error: ' . $exception->getMessage());
} finally {
    if (isset($conn) && $conn instanceof mysqli) {
        mysqli_close($conn);
    }
}

function explorer_escape($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta
        name="description"
        content="Browse the WikiPlant collection by family, genus or species."
    >

    <meta name="author" content="WikiPlant Project Team">
    <title><?= explorer_escape($pageTitle) ?></title>

    <link
        rel="stylesheet"
        href="css/style.css?v=<?= urlencode($cssVersion) ?>"
    >
    <meta name="keywords" content="WikiPlant, plants, biodiversity, explorer">
</head>

<body class="<?= explorer_escape($bodyClass) ?>">

<?php include __DIR__ . '/includes/header.inc'; ?>

<main id="main-content">

    <div class="page-header explorer-index-header">
        <div class="wrap">

            <span class="kicker">Section A</span>

            <h1>Explorer</h1>

            <p>
                Explore <?= $catalogCounts['plants'] ?> plant record<?= $catalogCounts['plants'] === 1 ? '' : 's' ?> in the live WikiPlant collection by family, genus or species.
                View the plant identification demonstration.
            </p>

            <p class="fam-common">
                <a href="identify.php" class="cta-btn">
                    View Identification Demo
                </a>
            </p>

        </div>
    </div>

    <!-- Existing Explorer Categories -->
    <div class="wrap">

        <div class="index-grid">

            <article class="index-card">

                <span class="no">Rank 1</span>

                <h2>By family</h2>

                <p>
                    Browse <?= $catalogCounts['families'] ?> botanical famil<?= $catalogCounts['families'] === 1 ? 'y' : 'ies' ?> currently stored in the database.
                </p>

                <a class="btn btn-outline" href="explorer-family.php">
                    Browse families
                </a>

            </article>

            <article class="index-card">

                <span class="no">Rank 2</span>

                <h2>By genus</h2>

                <p>
                    Explore <?= $catalogCounts['genera'] ?> genera grouped under their respective families.
                </p>

                <a class="btn btn-outline" href="explorer-genus.php">
                    Browse genera
                </a>

            </article>

            <article class="index-card">

                <span class="no">Rank 3</span>

                <h2>By species</h2>

                <p>
                    View <?= $catalogCounts['plants'] ?> individual records, including their classification, photographs and descriptions.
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

