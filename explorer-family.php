<?php
/** Displays database-backed plant family information. */
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/db_connect.inc';
require_once __DIR__ . '/includes/explorer_catalog.inc';

$pageTitle = 'Explore Families - WikiPlant';
$bodyClass = 'explorer-page explorer-family-page';
$cssVersion = 'catalog-db-1';
$catalogError = '';
$families = [];

try {
    $families = explorer_catalog_load($conn);
} catch (Throwable $exception) {
    error_log('Explore family catalogue error: ' . $exception->getMessage());
    $catalogError = 'The plant catalogue is temporarily unavailable. Please try again later.';
} finally {
    if (isset($conn) && $conn instanceof mysqli) {
        mysqli_close($conn);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Explore plant families stored in the WikiPlant database.">
    <meta name="author" content="WikiPlant Project Team">
    <title><?= explorer_catalog_escape($pageTitle) ?></title>
    <link rel="stylesheet" href="css/style.css?v=<?= urlencode($cssVersion) ?>">
    <meta name="keywords" content="WikiPlant, plants, biodiversity, explorer family">
</head>
<body class="<?= explorer_catalog_escape($bodyClass) ?>">
<?php include __DIR__ . '/includes/header.inc'; ?>
<main id="main-content">
    <div class="page-header explorer-index-header"><div class="wrap">
        <span class="kicker">Section A &middot; Rank 1</span>
        <h1>Families in the index</h1>
        <p>Browse the botanical families currently stored in the WikiPlant database. Family and species totals update when administrators manage plant records.</p>
        <p class="fam-common"><a href="identify.php" class="cta-btn">Verify your plant</a></p>
    </div></div>
    <div class="wrap">
        <nav class="view-tabs" aria-label="Explore by rank">
            <a href="explorer-family.php" aria-current="page">Family</a>
            <a href="explorer-genus.php">Genus</a>
            <a href="explorer-species.php">Species</a>
        </nav>
        <?php if ($catalogError !== ''): ?>
            <p class="plant-search-message" role="alert"><?= explorer_catalog_escape($catalogError) ?></p>
        <?php elseif ($families === []): ?>
            <p class="plant-search-message">No plant families have been added to the catalogue yet.</p>
        <?php else: ?>
            <div class="family-grid">
                <?php foreach ($families as $family): ?>
                    <?php
                    $firstPlant = $family['genera'][0]['plants'][0] ?? null;
                    $photoPath = $firstPlant ? explorer_catalog_photo_path($firstPlant['photo_path'] ?? '') : '';
                    $map = explorer_catalog_map($firstPlant ?? []);
                    $species = [];
                    foreach ($family['genera'] as $genus) {
                        foreach ($genus['plants'] as $plant) {
                            $species[] = $plant;
                        }
                    }
                    ?>
                    <article class="family-card" id="<?= explorer_catalog_escape($family['id']) ?>">
                        <figure class="plant-photo">
                            <?php if ($photoPath !== ''): ?>
                                <img src="<?= explorer_catalog_escape($photoPath) ?>" alt="Representative plant in the <?= explorer_catalog_escape($family['name']) ?> family">
                            <?php else: ?>
                                <div class="specimen-photo-placeholder" aria-label="No plant photo available">No photo available</div>
                            <?php endif; ?>
                        </figure>
                        <div class="family-card-content">
                            <h2 class="sci"><?= explorer_catalog_escape($family['name']) ?></h2>
                            <span class="fam-common">Database family record</span>
                            <p><?= count($species) ?> plant record<?= count($species) === 1 ? '' : 's' ?> across <?= count($family['genera']) ?> genus<?= count($family['genera']) === 1 ? '' : 'a' ?>.</p>
                            <div class="distribution"><strong><?= explorer_catalog_escape($map['label']) ?>:</strong> <?= explorer_catalog_escape($map['location']) ?></div>
                            <div class="map-frame"><iframe title="<?= explorer_catalog_escape($map['label']) ?> map for <?= explorer_catalog_escape($family['name']) ?>" src="https://www.google.com/maps?q=<?= explorer_catalog_escape(rawurlencode($map['query'])) ?>&amp;output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></div>
                            <table class="spec-table" aria-label="<?= explorer_catalog_escape($family['name']) ?> classification"><tbody>
                                <tr><th scope="row">Genera logged</th><td><div class="genus-tags"><?php foreach ($family['genera'] as $genus): ?><a class="tag" href="explorer-genus.php#<?= explorer_catalog_escape($genus['id']) ?>"><?= explorer_catalog_escape($genus['name']) ?></a><?php endforeach; ?></div></td></tr>
                                <tr><th scope="row">Species logged</th><td><div class="species-tags"><?php foreach ($species as $plant): ?><a class="tag" href="explorer-species.php#<?= explorer_catalog_escape($plant['id']) ?>"><?= explorer_catalog_escape($plant['scientific_name'] ?: $plant['common_name']) ?></a><?php endforeach; ?></div></td></tr>
                            </tbody></table>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    <div class="wrap cta-wrap"><div class="cta-text-box"><h2>Help Us Grow the Index</h2><p>WikiPlant is powered by a community of plant enthusiasts. Share a plant record to grow this database-backed catalogue.</p><a href="contributor.php" class="cta-btn">Meet Our Contributors</a></div></div>
</main>
<?php include __DIR__ . '/includes/footer.inc'; ?>
</body>
</html>
