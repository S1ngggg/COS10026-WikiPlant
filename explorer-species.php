<?php
/** Displays database-backed plant species information. */
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/db_connect.inc';
require_once __DIR__ . '/includes/explorer_catalog.inc';

$pageTitle = 'Explore Species - WikiPlant';
$bodyClass = 'explorer-page explorer-species-page';
$cssVersion = 'catalog-db-1';
$catalogError = '';
$families = [];
try { $families = explorer_catalog_load($conn); } catch (Throwable $exception) { error_log('Explore species catalogue error: ' . $exception->getMessage()); $catalogError = 'The plant catalogue is temporarily unavailable. Please try again later.'; } finally { if (isset($conn) && $conn instanceof mysqli) { mysqli_close($conn); } }
?>
<!DOCTYPE html>
<html lang="en"><head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Explore individual plant records stored in the WikiPlant database."><meta name="author" content="WikiPlant Project Team">
    <title><?= explorer_catalog_escape($pageTitle) ?></title><link rel="stylesheet" href="css/style.css?v=<?= urlencode($cssVersion) ?>"><meta name="keywords" content="WikiPlant, plants, biodiversity, explorer species">
</head><body class="<?= explorer_catalog_escape($bodyClass) ?>">
<?php include __DIR__ . '/includes/header.inc'; ?>
<main id="main-content">
    <div class="page-header explorer-index-header"><div class="wrap"><span class="kicker">Section A &middot; Rank 3</span><h1>Species in the index</h1><p>The full database-backed plant record, including classification, photograph and recorded description.</p><p class="fam-common"><a href="identify.php" class="cta-btn">Verify your plant</a></p></div></div>
    <div class="wrap"><nav class="view-tabs" aria-label="Explore by rank"><a href="explorer-family.php">Family</a><a href="explorer-genus.php">Genus</a><a href="explorer-species.php" aria-current="page">Species</a></nav>
    <?php if ($catalogError !== ''): ?><p class="plant-search-message" role="alert"><?= explorer_catalog_escape($catalogError) ?></p>
    <?php elseif ($families === []): ?><p class="plant-search-message">No plant records have been added to the catalogue yet.</p>
    <?php else: ?><div class="groups specimen-grid">
        <?php foreach ($families as $family): ?><div class="group" id="<?= explorer_catalog_escape($family['id']) ?>"><div class="family-heading"><h2 class="fam-latin sci"><?= explorer_catalog_escape($family['name']) ?></h2><span class="fam-common">Current database records</span></div>
            <?php foreach ($family['genera'] as $genus): ?><div class="genus-heading" id="<?= explorer_catalog_escape($genus['id']) ?>"><h3 class="genus-latin sci">Genus: <?= explorer_catalog_escape($genus['name']) ?></h3></div>
                <?php foreach ($genus['plants'] as $plant): $photoPath = explorer_catalog_photo_path($plant['photo_path'] ?? ''); $scientificName = trim((string) ($plant['scientific_name'] ?? '')); $description = trim((string) ($plant['description'] ?? '')); $map = explorer_catalog_map($plant); ?>
                    <article class="specimen-card" id="<?= explorer_catalog_escape($plant['id']) ?>"><span class="accession">No. <?= str_pad((string) $plant['plant_id'], 4, '0', STR_PAD_LEFT) ?></span>
                        <figure class="plant-photo"><?php if ($photoPath !== ''): ?><img src="<?= explorer_catalog_escape($photoPath) ?>" alt="<?= explorer_catalog_escape($plant['common_name']) ?><?php if ($scientificName !== ''): ?> (<?= explorer_catalog_escape($scientificName) ?>)<?php endif; ?>" class="specimen-img"><?php else: ?><div class="specimen-photo-placeholder" aria-label="No plant photo available">No photo available</div><?php endif; ?></figure>
                        <h4 class="common-name"><?= explorer_catalog_escape($plant['common_name']) ?></h4><?php if ($scientificName !== ''): ?><span class="sci"><?= explorer_catalog_escape($scientificName) ?></span><?php endif; ?>
                        <div class="rank-line"><a class="tag" href="explorer-family.php#<?= explorer_catalog_escape($family['id']) ?>">Family: <?= explorer_catalog_escape($family['name']) ?></a><a class="tag" href="explorer-genus.php#<?= explorer_catalog_escape($genus['id']) ?>">Genus: <?= explorer_catalog_escape($genus['name']) ?></a><?php if ($scientificName !== ''): ?><a class="tag" href="#<?= explorer_catalog_escape($plant['id']) ?>">Species: <?= explorer_catalog_escape($scientificName) ?></a><?php endif; ?></div>
                        <div class="distribution"><strong><?= explorer_catalog_escape($map['label']) ?>:</strong> <?= explorer_catalog_escape($map['location']) ?></div>
                        <div class="map-frame"><iframe title="<?= explorer_catalog_escape($map['label']) ?> map for <?= explorer_catalog_escape($plant['common_name']) ?>" src="https://www.google.com/maps?q=<?= explorer_catalog_escape(rawurlencode($map['query'])) ?>&amp;output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></div>
                        <?php if ($description !== ''): ?><p><?= explorer_catalog_escape($description) ?></p><?php else: ?><p>No description has been recorded for this plant yet.</p><?php endif; ?>
                    </article>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </div><?php endforeach; ?>
    </div><?php endif; ?></div>
    <div class="wrap species-cta-wrap"><div class="cta-text-box"><h2>Help Us Grow the Index</h2><p>WikiPlant is powered by a community of plant enthusiasts. Share a plant record to grow this database-backed catalogue.</p><a href="contributor.php" class="cta-btn">Meet Our Contributors</a></div></div>
</main><?php include __DIR__ . '/includes/footer.inc'; ?></body></html>
