<?php
/**
 * Shared success-status layout for public form-processing pages.
 * Set the variables below before including this file.
 *
 * Required: $statusPageTitle, $statusHeading, $statusMessage,
 *           $statusPrimaryUrl, $statusPrimaryLabel
 * Optional: $statusSecondaryUrl, $statusSecondaryLabel
 */

$statusEscape = static fn ($value): string => htmlspecialchars(
    (string) $value,
    ENT_QUOTES,
    'UTF-8'
);
$statusBodyClass = $statusBodyClass ?? 'contribution-page account-page account-enquiry';
$statusCssVersion = $statusCssVersion ?? 'account-paper-1';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="View the status of your WikiPlant form submission.">
    <meta name="author" content="WikiPlant Project Team">
    <title><?= $statusEscape($statusPageTitle) ?></title>
    <link rel="stylesheet" href="css/style.css?v=<?= urlencode($statusCssVersion) ?>">
    <meta name="keywords" content="WikiPlant, plants, biodiversity, form status page">
</head>
<body class="<?= $statusEscape($statusBodyClass) ?>">
    <?php include __DIR__ . '/header.inc'; ?>

    <main class="page_main contribution-main account-main" id="main-content">
        <div class="page-header account-intro">
            <h1><?= $statusEscape($statusHeading) ?></h1>
            <p><?= $statusEscape($statusMessage) ?></p>
            <div class="account-divider" aria-hidden="true"><span></span></div>
        </div>

        <div class="form-actions">
            <a href="<?= $statusEscape($statusPrimaryUrl) ?>" class="btn btn-submit"><?= $statusEscape($statusPrimaryLabel) ?></a>
            <?php if (!empty($statusSecondaryUrl) && !empty($statusSecondaryLabel)): ?>
                <a href="<?= $statusEscape($statusSecondaryUrl) ?>" class="btn btn-reset"><?= $statusEscape($statusSecondaryLabel) ?></a>
            <?php endif; ?>
        </div>
    </main>

    <?php include __DIR__ . '/footer.inc'; ?>
</body>
</html>
