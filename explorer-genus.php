<?php
/** Displays database-backed plant genus information. */
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/db_connect.inc';
require_once __DIR__ . '/includes/explorer_catalog.inc';

$pageTitle = 'Explore Genera - WikiPlant';
$bodyClass = 'explorer-page explorer-genus-page';
$cssVersion = 'catalog-db-1';
$catalogError = '';
$families = [];
try { $families = explorer_catalog_load($conn); } catch (Throwable $exception) { error_log('Explore genus catalogue error: ' . $exception->getMessage()); $catalogError = 'The plant catalogue is temporarily unavailable. Please try again later.'; } finally { if (isset($conn) && $conn instanceof mysqli) { mysqli_close($conn); } }
?>
<!DOCTYPE html>
<html lang="en"><head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Explore plant genera stored in the WikiPlant database."><meta name="author" content="WikiPlant Project Team">
    <title><?= explorer_catalog_escape($pageTitle) ?></title><link rel="stylesheet" href="css/style.css?v=<?= urlencode($cssVersion) ?>"><meta name="keywords" content="WikiPlant, plants, biodiversity, explorer genus">
</head><body class="<?= explorer_catalog_escape($bodyClass) ?>">
<?php include __DIR__ . '/includes/header.inc'; ?>
<main id="main-content">
    <div class="page-header explorer-index-header"><div class="wrap"><span class="kicker">Section A &middot; Rank 2</span><h1>Genera in the index</h1><p>Browse the genera derived directly from current WikiPlant plant records.</p><p class="fam-common"><a href="identify.php" class="cta-btn">Verify your plant</a></p></div></div>
    <div class="wrap"><nav class="view-tabs" aria-label="Explore by rank"><a href="explorer-family.php">Family</a><a href="explorer-genus.php" aria-current="page">Genus</a><a href="explorer-species.php">Species</a></nav>
    <?php if ($catalogError !== ''): ?><p class="plant-search-message" role="alert"><?= explorer_catalog_escape($catalogError) ?></p>
    <?php elseif ($families === []): ?><p class="plant-search-message">No genera have been added to the catalogue yet.</p>
    <?php else: foreach ($families as $family): ?>
        <section class="family-section" id="<?= explorer_catalog_escape($family['id']) ?>"><div class="family-section-head"><h2 class="sci"><?= explorer_catalog_escape($family['name']) ?></h2><span class="fam-common"><a href="explorer-family.php#<?= explorer_catalog_escape($family['id']) ?>">&larr; view family record</a></span></div><div class="genus-grid">
        <?php foreach ($family['genera'] as $genus): $firstPlant = $genus['plants'][0] ?? null; $photoPath = $firstPlant ? explorer_catalog_photo_path($firstPlant['photo_path'] ?? '') : ''; $map = explorer_catalog_map($firstPlant ?? []); ?>
            <article class="genus-card" id="<?= explorer_catalog_escape($genus['id']) ?>"><figure class="plant-photo"><?php if ($photoPath !== ''): ?><img src="<?= explorer_catalog_escape($photoPath) ?>" alt="Representative plant in genus <?= explorer_catalog_escape($genus['name']) ?>"><?php else: ?><div class="specimen-photo-placeholder" aria-label="No plant photo available">No photo available</div><?php endif; ?></figure><h3 class="sci"><?= explorer_catalog_escape($genus['name']) ?></h3><p><?= count($genus['plants']) ?> plant record<?= count($genus['plants']) === 1 ? '' : 's' ?> currently stored under this genus.</p><div class="rank-line"><a class="tag" href="explorer-family.php#<?= explorer_catalog_escape($family['id']) ?>">Family: <?= explorer_catalog_escape($family['name']) ?></a><?php foreach ($genus['plants'] as $plant): ?><a class="tag" href="explorer-species.php#<?= explorer_catalog_escape($plant['id']) ?>"><?= explorer_catalog_escape($plant['scientific_name'] ?: $plant['common_name']) ?></a><?php endforeach; ?></div><div class="distribution"><strong><?= explorer_catalog_escape($map['label']) ?>:</strong> <?= explorer_catalog_escape($map['location']) ?></div><div class="map-frame"><iframe title="<?= explorer_catalog_escape($map['label']) ?> map for <?= explorer_catalog_escape($genus['name']) ?>" src="https://www.google.com/maps?q=<?= explorer_catalog_escape(rawurlencode($map['query'])) ?>&amp;output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></div></article>
        <?php endforeach; ?></div></section>
    <?php endforeach; endif; ?></div>
    <div class="wrap cta-wrap"><div class="cta-text-box"><h2>Help Us Grow the Index</h2><p>WikiPlant is powered by a community of plant enthusiasts. Share a plant record to grow this database-backed catalogue.</p><a href="contributor.php" class="cta-btn">Meet Our Contributors</a></div></div>
</main><?php include __DIR__ . '/includes/footer.inc'; ?></body></html>
