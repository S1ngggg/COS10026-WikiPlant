<?php
/** Displays the static plant identification demonstration. */
require_once __DIR__ . '/includes/session.php';
// requireActiveMemberSession();

$pageTitle = "Identify - WikiPlant";
$bodyClass = "identify-page";
$cssVersion = "group-identify-20261208";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="author" content="WikiPlant Project Team">
    <meta name="keywords" content="WikiPlant, plants, search">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="author" content="WikiPlant Project Team">
    <meta name="keywords" content="WikiPlant, plants, biodiversity, identification">
    <meta name="description" content="Explore a static plant identification demonstration and sample Dog Rose characteristics.">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="css/style.css?v=<?= urlencode($cssVersion) ?>">
</head>

<body class="<?= htmlspecialchars($bodyClass, ENT_QUOTES, 'UTF-8') ?>">

<?php include __DIR__ . '/includes/header.inc'; ?>

<main id="main-content">
    <div class="identifier-intro">
        <h1>Plant Identification Demonstration</h1>
        <p>
            Explore the plant identification interface and sample botanical information below. This demonstration does not perform automated photo identification.
        </p>
    </div>

    <section class="how-it-works card-container" aria-labelledby="photo-upload-heading">
        <h2 id="photo-upload-heading">Choose a plant photo</h2>

        <form class="static-photo-container" aria-label="Plant photo selection">
            <label class="static-photo upload-box" for="plant-photo" title="Upload a plant photo">
                <img src="images/identify.png" alt="Upload a plant photo" class="cloud-upload" id="upload-icon">
                <input id="plant-photo" type="file" accept="image/*">
            </label>

            <div class="identify-action-row">
                <button type="button" class="identify-btn" id="identify-btn" disabled>
                    Identify plant
                </button>
                <button type="reset" class="identify-reset-btn">Reset</button>
            </div>
        </form>

        <div class="how-to-identify" aria-labelledby="how-to-identify-heading">
            <h2 id="how-to-identify-heading">How to Identify a Plant</h2>
            <p class="how-to-identify__desc">
                These steps illustrate a typical plant identification workflow.
            </p>

            <ol class="identify-steps" aria-label="Identification steps">
                <li class="identify-step">
                    <div class="identify-step__card">
                        <span class="identify-step__num" aria-hidden="true">1</span>
                        <h3 class="identify-step__title">Take a Photo</h3>
                        <p class="identify-step__body">
                            Capture a clear photo of the plant, focusing on leaves, flowers, or stems.
                        </p>
                    </div>
                    <span class="identify-step__arrow" aria-hidden="true">&#8594;</span>
                </li>

                <li class="identify-step">
                    <div class="identify-step__card">
                        <span class="identify-step__num" aria-hidden="true">2</span>
                        <h3 class="identify-step__title">Upload the Photo</h3>
                        <p class="identify-step__body">
                            Select the plant image from your device using the upload button.
                        </p>
                    </div>
                    <span class="identify-step__arrow" aria-hidden="true">&#8594;</span>
                </li>

                <li class="identify-step">
                    <div class="identify-step__card">
                        <span class="identify-step__num" aria-hidden="true">3</span>
                        <h3 class="identify-step__title">Identify the Plant</h3>
                        <p class="identify-step__body">
                            In a complete identification system, this step would begin the identification process.
                        </p>
                    </div>
                    <span class="identify-step__arrow" aria-hidden="true">&#8594;</span>
                </li>

                <li class="identify-step">
                    <div class="identify-step__card">
                        <span class="identify-step__num" aria-hidden="true">4</span>
                        <h3 class="identify-step__title">View Identification Results</h3>
                        <p class="identify-step__body">
                            Review the plant's common name, scientific name, classification, and morphological characteristics.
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
                            title="Click to zoom 2×; click again to fit. Scroll to view details.">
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
                            title="Click to zoom 2×; click again to fit. Scroll to view details.">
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
