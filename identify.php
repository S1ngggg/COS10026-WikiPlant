<?php
/** Provides authenticated plant identification and search. */
require_once __DIR__ . '/includes/session.php';
requireActiveMemberSession();
// Plant identification is available to every authenticated WikiPlant account.
// Management permissions remain restricted to administrators on their own pages.
if (empty($_SESSION['user_id']) && empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/includes/db_connect.inc';

$pageTitle = "Identify - WikiPlant";
$bodyClass = "identify-page";
$cssVersion = "identify-conflict-fix-3";

$searchTerm = '';
$plants = [];
$searchError = '';

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['plant_search'])) {

    if (!is_string($_GET['plant_search'])) {
        renderSiteStatusPage(400, 'Invalid search', 'Please enter a valid plant search term.', 'identify.php', 'Return to Identify');
    }

    $searchTerm = trim($_GET['plant_search']);

    if ($searchTerm === '') {
        $searchError = 'Please enter a plant name to search.';
    } elseif (mb_strlen($searchTerm) > 100) {
        $searchError = 'Search term is too long.';
    } else {
        $keyword = '%' . addcslashes($searchTerm, "\\%_") . '%

        $sql = "SELECT plant_id, scientific_name,
                       COALESCE(NULLIF(common_name, ''), plant_name) AS common_name,
                       family, genus,
                       COALESCE(NULLIF(description, ''), comments) AS description,
                       photo_path, plant_category, other_category,
                       COALESCE(NULLIF(comments, ''), description) AS comments
                FROM plant
                WHERE scientific_name LIKE ?
                   OR common_name LIKE ?
                   OR plant_name LIKE ?
                   OR family LIKE ?
                   OR genus LIKE ?
                ORDER BY common_name ASC
                LIMIT 30";

        $stmt = mysqli_prepare($conn, $sql);

        if ($stmt) {
            mysqli_stmt_bind_param(
                $stmt,
                'sssss',
                $keyword,
                $keyword,
                $keyword,
                $keyword,
                $keyword
            );

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_bind_result(
                    $stmt,
                    $plantId,
                    $scientificName,
                    $commonName,
                    $family,
                    $genus,
                    $description,
                    $photoPath,
                    $plantCategory,
                    $otherCategory,
                    $comments
                );

                while (mysqli_stmt_fetch($stmt)) {
                    $plants[] = [
                        'plant_id' => $plantId,
                        'scientific_name' => $scientificName,
                        'common_name' => $commonName,
                        'family' => $family,
                        'genus' => $genus,
                        'description' => $description,
                        'photo_path' => $photoPath,
                        'plant_category' => $plantCategory,
                        'other_category' => $otherCategory,
                        'comments' => $comments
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Search the WikiPlant database to review plant identification details.">
    <meta name="author" content="WikiPlant Project Team">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="css/style.css?v=<?= urlencode($cssVersion) ?>">
    <meta name="keywords" content="WikiPlant, plants, biodiversity, identify">
</head>

<body class="<?= htmlspecialchars($bodyClass, ENT_QUOTES, 'UTF-8') ?>">

<?php include __DIR__ . '/includes/header.inc'; ?>

<main id="main-content">
    <div class="identifier-intro">
        <h1>Search the Plant Database</h1>
        <p>
            Search the WikiPlant database by common name, scientific name, family or genus to view matching plant records, categories, photos and observations, where available.
        </p>
    </div>
    <section class="plant-search-section" aria-labelledby="plant-search-heading">

        <h2 id="plant-search-heading">Search Our Plant Database</h2>

        <p>Search for plants using their plant name.</p>

        <form method="get" action="identify.php" class="plant-search-form">

            <label for="plant-search">Enter a plant name, family or genus</label>

            <div class="plant-search-controls">
                <input
                    type="search"
                    id="plant-search"
                    name="plant_search"
                    value="<?= htmlspecialchars($searchTerm, ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="e.g. Snake Plant, Rosa canina, Araceae..."
                    maxlength="100"
                    required
                >

                <button type="submit" class="identify-btn">
                    Search Plants
                </button>
            </div>

        </form>

        <div id="plant-search-output" aria-live="polite">
        <?php if ($searchError !== ''): ?>

            <p class="plant-search-message" role="alert">
                <?= htmlspecialchars($searchError, ENT_QUOTES, 'UTF-8') ?>
            </p>

        <?php elseif (isset($_GET['plant_search'])): ?>

            <?php if (count($plants) > 0): ?>

                <h3>Search Results (<?= count($plants) ?>)</h3>

                <div class="plant-search-results">

                    <?php foreach ($plants as $plant): ?>

                        <article class="plant-search-card">

                            <?php if (!empty($plant['photo_path'])): ?>
                                <img
                                    src="<?= htmlspecialchars($plant['photo_path'], ENT_QUOTES, 'UTF-8') ?>"
                                    alt="<?= htmlspecialchars($plant['common_name'], ENT_QUOTES, 'UTF-8') ?>"
                                    loading="lazy"
                                >
                            <?php endif; ?>

                            <div class="plant-search-card-content">

                                <h3>
                                    <?= htmlspecialchars($plant['common_name'], ENT_QUOTES, 'UTF-8') ?>
                                </h3>

                                <?php foreach (['scientific_name' => 'Scientific Name', 'family' => 'Family', 'genus' => 'Genus'] as $field => $label): ?>
                                    <?php if (trim((string) ($plant[$field] ?? '')) !== ''): ?>
                                            <p><strong><?= $label ?>:</strong>
                                                <?= htmlspecialchars($plant[$field], ENT_QUOTES, 'UTF-8') ?></p>
                                        <?php endif; ?>
                                    <?php endforeach; ?>

                                <?php if (trim((string) ($plant['plant_category'] ?? '')) !== ''): ?>
                                    <p>
                                        <strong>Category:</strong>
                                        <?= htmlspecialchars($plant['plant_category'], ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                <?php endif; ?>

                                <?php if (trim((string) ($plant['other_category'] ?? '')) !== ''): ?>
                                    <p>
                                        <strong>Other Category:</strong>
                                        <?= htmlspecialchars($plant['other_category'], ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                <?php endif; ?>

                                <?php
                                $observations = trim((string) ($plant['comments'] ?? '')) !== ''
                                    ? $plant['comments']
                                    : ($plant['description'] ?? '');
                                ?>
                                <?php if (trim((string) $observations) !== ''): ?>
                                    <p>
                                        <strong>Comments / Observations:</strong>
                                        <?= htmlspecialchars($observations, ENT_QUOTES, 'UTF-8') ?>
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

        <?php endif; ?>
        </div>

    </section>
    <section class="how-it-works card-container" aria-labelledby="how-to-identify-heading">
        <div class="how-to-identify">
            <h2 id="how-to-identify-heading">How to Search Plant Records</h2>
            <p class="how-to-identify__desc">
                Use the database search above to find stored plant information.
            </p>

            <ol class="identify-steps" aria-label="Identification steps">
                <li class="identify-step">
                    <div class="identify-step__card">
                        <span class="identify-step__num" aria-hidden="true">1</span>
                        <h3 class="identify-step__title">Enter a Plant Name</h3>
                        <p class="identify-step__body">
                            Enter the name of the plant you want to find.
                        </p>
                    </div>
                    <span class="identify-step__arrow" aria-hidden="true">&#8594;</span>
                </li>

                <li class="identify-step">
                    <div class="identify-step__card">
                        <span class="identify-step__num" aria-hidden="true">2</span>
                        <h3 class="identify-step__title">Search the Database</h3>
                        <p class="identify-step__body">
                            Submit your search to find matching plant records.
                        </p>
                    </div>
                    <span class="identify-step__arrow" aria-hidden="true">&#8594;</span>
                </li>

                <li class="identify-step">
                    <div class="identify-step__card">
                        <span class="identify-step__num" aria-hidden="true">3</span>
                        <h3 class="identify-step__title">Review Search Results</h3>
                        <p class="identify-step__body">
                            Browse the matching plants and their photos.
                        </p>
                    </div>
                    <span class="identify-step__arrow" aria-hidden="true">&#8594;</span>
                </li>

                <li class="identify-step">
                    <div class="identify-step__card">
                        <span class="identify-step__num" aria-hidden="true">4</span>
                        <h3 class="identify-step__title">View Plant Details</h3>
                        <p class="identify-step__body">
                            Review the plant name, category, photo and observations, where available.
                        </p>
                    </div>
                </li>
            </ol>
        </div>
    </section>

    <section aria-labelledby="sample-result-heading">
        <article>
            <h2 id="sample-result-heading">Sample Identification Result</h2>

            <p class="para">
                The following example presents the identification details of Dog Rose
                (<em>Rosa canina</em>), including its taxonomic classification,
                physical characteristics, and habitat information.
            </p>

            <h3>Sample Images</h3>

            <div class="figures-container">
                <figure>
                    <button type="button"
                        class="photo-zoom"
                        popovertarget="identify-dog-rose-bud-photo"
                        aria-haspopup="dialog"
                        aria-label="View full-size Dog Rose flower bud photo">
                        <img src="images/Rosa_noflower.jpg" alt="Unopened flower bud of Dog Rose">
                    </button>
                    <figcaption>
                        <strong>Figure 1:</strong> Unopened flower bud of Dog Rose (<em>Rosa canina</em>).
                    </figcaption>
                </figure>

                <figure>
                    <button type="button"
                        class="photo-zoom"
                        popovertarget="identify-dog-rose-flower-photo"
                        aria-haspopup="dialog"
                        aria-label="View full-size Dog Rose open flower photo">
                        <img src="images/rosa-canina.jpg" alt="Fully opened flower of Dog Rose">
                    </button>
                    <figcaption>
                        <strong>Figure 2:</strong> Fully opened flower of Dog Rose (<em>Rosa canina</em>).
                    </figcaption>
                </figure>
            </div>

            <div class="photo-lightbox"
                id="identify-dog-rose-bud-photo"
                popover="auto"
                role="dialog"
                aria-label="Full-size Dog Rose flower bud photo">
                <button type="button"
                    class="photo-lightbox-close"
                    popovertarget="identify-dog-rose-bud-photo"
                    popovertargetaction="hide"
                    aria-label="Close full-size photo">&times;</button>

                <div class="photo-detail-viewport"
                    role="region"
                    aria-label="Scrollable Dog Rose flower bud photo"
                    tabindex="0">
                    <details class="photo-detail-toggle">
                        <summary class="photo-detail-image"
                            aria-label="Toggle 2 times zoom for Dog Rose flower bud photo"
                            title="Click to zoom 2&times;; click again to fit. Scroll to view details.">
                            <img src="images/Rosa_noflower.jpg" alt="Unopened flower bud of Dog Rose">
                        </summary>
                    </details>
                </div>
            </div>

            <div class="photo-lightbox"
                id="identify-dog-rose-flower-photo"
                popover="auto"
                role="dialog"
                aria-label="Full-size Dog Rose open flower photo">
                <button type="button"
                    class="photo-lightbox-close"
                    popovertarget="identify-dog-rose-flower-photo"
                    popovertargetaction="hide"
                    aria-label="Close full-size photo">&times;</button>

                <div class="photo-detail-viewport"
                    role="region"
                    aria-label="Scrollable Dog Rose open flower photo"
                    tabindex="0">
                    <details class="photo-detail-toggle">
                        <summary class="photo-detail-image"
                            aria-label="Toggle 2 times zoom for Dog Rose open flower photo"
                            title="Click to zoom 2&times;; click again to fit. Scroll to view details.">
                            <img src="images/rosa-canina.jpg" alt="Fully opened flower of Dog Rose">
                        </summary>
                    </details>
                </div>
            </div>

            <h3>Plant Details</h3>
            <dl>
                <dt>Common Name</dt>
                <dd>Dog Rose</dd>

                <dt>Scientific Name</dt>
                <dd><em>Rosa canina</em> L.</dd>

                <dt>Family</dt>
                <dd>Rosaceae</dd>

                <dt>Genus</dt>
                <dd><em>Rosa</em></dd>

                <dt>Species</dt>
                <dd><em>Rosa canina</em></dd>

                <dt>Plant Type</dt>
                <dd>Deciduous, perennial flowering shrub with arching, prickly stems.</dd>
            </dl>

            <h3>Morphological Characteristics</h3>
            <dl>
                <dt>Growth Habit</dt>
                <dd>A vigorous, arching or scrambling shrub that may climb over surrounding vegetation for support.</dd>

                <dt>Height</dt>
                <dd>Typically 1&ndash;3 m, occasionally taller when supported by other plants.</dd>

                <dt>Leaves</dt>
                <dd>Pinnately compound leaves, usually consisting of 5&ndash;7 oval to elliptical green leaflets.</dd>

                <dt>Leaf Arrangement</dt>
                <dd>Alternate, with leaves arranged individually along the stems.</dd>

                <dt>Leaf Margin</dt>
                <dd>Serrated (toothed), with small, pointed teeth along the edges of each leaflet.</dd>

                <dt>Stem</dt>
                <dd>Long, arching woody stems bearing sharp, curved or hooked prickles.</dd>

                <dt>Flowers</dt>
                <dd>Usually pale pink or white, with five petals and numerous yellow stamens surrounding the central reproductive structures.</dd>

                <dt>Fruit</dt>
                <dd>Oval, red to orange-red rose hips, typically 15&ndash;20 mm long, containing numerous small fruits (achenes).</dd>

                <dt>Aroma</dt>
                <dd>Flowers generally have a faint, sweet fragrance.</dd>
            </dl>

            <h3>Habitat &amp; Distribution</h3>
            <p class="para">
                Dog Rose is native to much of Europe, northwestern Africa, and parts of western and central Asia.
                It commonly grows in hedgerows, woodland edges, scrubland, and open grasslands.
            </p>

            <h3>Care Tips</h3>
            <ul>
                <li><strong>Watering:</strong> Water during prolonged dry periods, especially while the plant is becoming established. Avoid waterlogged soil.</li>
                <li><strong>Sunlight:</strong> Grow in full sun or partial shade, with sunnier positions generally encouraging better flowering.</li>
                <li><strong>Soil:</strong> Use fertile, moist but well-drained soil.</li>
                <li><strong>Temperature:</strong> Dog Rose is a hardy temperate shrub that tolerates winter frost and seasonal cold conditions.</li>
            </ul>

            <aside aria-labelledby="identification-notes-heading">
                <h3 id="identification-notes-heading">Identification Notes</h3>
                <p class="para">
                    Dog Rose can resemble other wild rose species, making identification based on flower appearance alone unreliable.
                    Examine the combination of leaflets, hooked prickles, sepals, and rose hips, and compare these characteristics
                    with reliable botanical references before confirming the species.
                </p>
            </aside>
        </article>

        <div class="wrap cta-wrap">
            <div class="cta-text-box">
                <h2>Help Us Grow Our Plant Database</h2>
                <p>
                    Discovered a plant that is not yet in our database? Share your findings and help expand our
                    collection of plant species for scientific research and biodiversity conservation.
                </p>
                <a href="contribute.php" class="cta-btn">Contribute a Plant</a>
            </div>
        </div>
    </section>
</main>

<?php include __DIR__ . '/includes/footer.inc'; ?>

</body>
</html>

