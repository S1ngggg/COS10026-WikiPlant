<?php
/** Renders a consistent, styled status page for public and protected routes. */

function renderSiteStatusPage(
    int $statusCode,
    string $heading,
    string $message,
    string $primaryUrl = 'index.php',
    string $primaryLabel = 'Back to Home'
): void {
    http_response_code($statusCode);
    $pageTitle = $heading . ' - WikiPlant';
    $bodyClass = 'contribution-page account-page account-enquiry status-page';
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="description" content="View request status and notifications from WikiPlant.">
        <meta name="author" content="WikiPlant Project Team">
        <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
        <link rel="stylesheet" href="css/style.css?v=account-paper-1">
        <meta name="keywords" content="WikiPlant, plants, biodiversity, status page">
</head>
    <body class="<?= htmlspecialchars($bodyClass, ENT_QUOTES, 'UTF-8') ?>">
        <?php include __DIR__ . '/header.inc'; ?>
        <main class="page_main contribution-main account-main" id="main-content">
            <section class="page-header account-intro" aria-labelledby="status-page-title">
                <p class="rate-limit-eyebrow">WikiPlant notice</p>
                <h1 id="status-page-title"><?= htmlspecialchars($heading, ENT_QUOTES, 'UTF-8') ?></h1>
                <p><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
                <div class="account-divider" aria-hidden="true"><span></span></div>
                <div class="form-actions">
                    <a href="<?= htmlspecialchars($primaryUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-submit"><?= htmlspecialchars($primaryLabel, ENT_QUOTES, 'UTF-8') ?></a>
                </div>
            </section>
        </main>
        <?php include __DIR__ . '/footer.inc'; ?>
    </body>
    </html>
    <?php
    exit;
}
