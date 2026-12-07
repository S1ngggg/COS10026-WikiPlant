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
require_once __DIR__ . '/includes/explorer_catalog.inc';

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
        try {
            $plants = explorer_catalog_search($conn, $searchTerm);
        } catch (Throwable $exception) {
            error_log('Identify plant search error: ' . $exception->getMessage());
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

    <section class="identify-live-records" aria-labelledby="live-records-heading">
        <article class="wrap">
            <h2 id="live-records-heading">Live Plant Records</h2>
            <p class="para">
                The search results above are retrieved directly from the
                WikiPlant database. Available details depend on the verified
                information recorded for each plant.
            </p>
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

