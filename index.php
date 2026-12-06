<?php
/** Displays the WikiPlant homepage. */
require_once __DIR__ . '/includes/session.php'; ?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="WikiPlant home page - biodiversity index and plant catalog">
    <meta name="author" content="Joshua Wong">
    <title>WikiPlant | Home</title>
    <link rel="stylesheet" href="css/style.css">
    <meta name="keywords" content="WikiPlant, plants, biodiversity, index">
</head>

<!-- navigation part at the top -->

<body class="home-page">
    <?php include __DIR__ . '/includes/header.inc'; ?>

    <!-- Hero banner part -->
    <main id="home-main">
        <section class="home-hero" aria-labelledby="home-title">
            <img class="home-hero-image" src="images/nordic_forest.jpg" alt="Nordic forest" fetchpriority="high"
                width="1672" height="941">
            <div class="home-hero-shade" aria-hidden="true"></div>
            <div class="home-hero-copy">
                <p class="home-eyebrow">Discover. Document. Preserve.</p>
                <h1 id="home-title">A living world,<br><em>closer to you.</em></h1>
                <p>Explore the remarkable plants around us. Share a discovery, follow your curiosity, and help grow our
                    understanding of Malaysia's biodiversity.</p>
                <a class="home-text-link" href="explorer.php">Explore the collection now!<span
                        aria-hidden="true">&#8594;</span></a>
            </div>
        </section>

        <!-- Next part in the middle -->
        <section class="home-story home-content-width" id="home-story" aria-labelledby="home-story-title">
            <figure class="home-story-photo">
                <img src="images/fern.jpg" alt="fern" width="1024" height="1536">
            </figure>
            <div class="home-story-copy">
                <p class="home-eyebrow">The WikiPlant story</p>
                <h2 id="home-story-title">A Small observations, <br><em> makes a difference.</em></h2>
                <p>Imagine walking by a familiar path, yet dozens of flowers you never take notice of. The natural
                    world has a way of
                    inviting us to look a little closer.</p>
                <p>WikiPlant brings those moments together. Our open botanical catalog connects plant enthusiasts,
                    students, gardeners, or you name it, through a shared curiosity about Malaysia's plant life!
                </p>
                <p>Browse the relationships between plants, learn what makes each one different, and contribute
                    observations from your own surroundings. Each record is a small step towards a richer picture of the
                    biodiversity we share.</p>
                <a class="home-text-link" href="contributor.php">Meet the community <span
                        aria-hidden="true">&#8594;</span></a>
            </div>
        </section>

        <!-- next part to show users what is featured in our website -->
        <section class="home-collection" aria-labelledby="home-collection-title">
            <div class="home-content-width">
                <div class="home-collection-heading">
                    <div>
                        <p class="home-eyebrow">The botanical collection</p>
                        <h2 id="home-collection-title">One kingdom.<br><em>Many connections.</em></h2>
                    </div>
                </div>
                <div class="home-collection-grid">
                    <a class="home-collection-item" href="explorer-family.php">
                        <div class="home-collection-image"><img src="images/families.jpg" alt="families" loading="lazy"
                                width="1254" height="1254"></div>
                        <div class="home-collection-label"><span class="home-collection-number">01</span>
                            <h3>Families</h3><span class="home-collection-arrow" aria-hidden="true">&#8599;</span>
                        </div>
                        <p>Begin with the broader relationships that bring plants together.</p>
                    </a>
                    <a class="home-collection-item" href="explorer-genus.php">
                        <div class="home-collection-image"><img src="images/ferndark.jpg" alt="genus." loading="lazy"
                                width="1024" height="1536"></div>
                        <div class="home-collection-label"><span class="home-collection-number">02</span>
                            <h3>Genera</h3><span class="home-collection-arrow" aria-hidden="true">&#8599;</span>
                        </div>
                        <p>Look closer at groups of plants with shared characteristics.</p>
                    </a>
                    <a class="home-collection-item" href="explorer-species.php">
                        <div class="home-collection-image"><img src="images/species.jpg" alt="a flower" loading="lazy"
                                width="1254" height="1254"></div>
                        <div class="home-collection-label"><span class="home-collection-number">03</span>
                            <h3>Species</h3><span class="home-collection-arrow" aria-hidden="true">&#8599;</span>
                        </div>
                        <p>Discover the distinctive details that give each plant identity.</p>
                    </a>
                </div>
            </div>
        </section>

        <!-- last section part -->
        <section class="home-participate home-content-width" aria-labelledby="home-participate-title">
            <div class="home-participate-copy">
                <p class="home-eyebrow">A shared field notebook</p>
                <h2 id="home-participate-title">Your curiosity<br><em>belongs here.</em></h2>
                <p>You do not need to be an expert to start paying attention. Whether you are meeting a plant for the
                    first time or perhaps a second time, there is a place for your discovery in WikiPlant!
                </p>
                <div class="home-actions">
                    <a class="home-solid-link" href="contribute.php">Contribute a plant <span
                            aria-hidden="true">&#8599;</span></a>
                    <a class="home-text-link" href="identify.php">Identify a plant <span
                            aria-hidden="true">&#8594;</span></a>
                </div>
            </div>
            <ol class="home-field-steps">
                <li><span class="home-step-number" aria-hidden="true">01</span>
                    <div>
                        <h3>Notice something new.</h3>
                        <p>Take a moment to observe the plants around you.</p>
                    </div>
                </li>
                <li><span class="home-step-number" aria-hidden="true">02</span>
                    <div>
                        <h3>Capture the details.</h3>
                        <p>Photograph the leaves, flowers, and features that catch your eye.</p>
                    </div>
                </li>
                <li><span class="home-step-number" aria-hidden="true">03</span>
                    <div>
                        <h3>Share your observation.</h3>
                        <p>Add a plant record and become part of the community.</p>
                    </div>
                </li>
            </ol>
        </section>

        <aside class="home-project-note home-content-width" aria-label="Team demonstration">
            <div>
                <p class="home-eyebrow">Behind the project</p>
                <p>Get to know the people growing WikiPlant through this video!</p>
            </div>
            <a class="home-text-link" href="https://youtu.be/2st_r7BqXh4?si=a2CA2bM9iO3gzzOl" target="_blank"
                rel="noopener noreferrer">View
                team demonstration </a>
        </aside>
    </main>

    <!-- Footer -->
    <?php include __DIR__ . '/includes/footer.inc'; ?>
</body>

</html>

