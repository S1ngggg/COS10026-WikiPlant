<?php
/** Describes the PHP and MySQL enhancements implemented for Assignment 2. */
require_once __DIR__ . '/includes/session.php';

$pageTitle = 'Enhancements - WikiPlant';
$bodyClass = 'enhancement-page';
$cssVersion = 'enhancement2-1';

function enhancement_escape($value): string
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
        content="Explore the additional PHP and MySQL enhancements implemented in WikiPlant."
    >

    <meta name="author" content="WikiPlant Project Team">
    <title><?= enhancement_escape($pageTitle) ?></title>

    <link
        rel="stylesheet"
        href="css/style.css?v=<?= urlencode($cssVersion) ?>"
    >
</head>

<body class="<?= enhancement_escape($bodyClass) ?>">

<?php include __DIR__ . '/includes/header.inc'; ?>

<main id="main-content">

    <section class="page-header">
        <div class="wrap">
            <span class="kicker">Assignment 2</span>

            <h1>Website Enhancements</h1>

            <p>
                This page presents the additional PHP and MySQL features
                implemented in WikiPlant to improve plant information
                management, searching, identification and reliability.
            </p>
        </div>
    </section>

    <section class="wrap enhancement-content">

        <div class="enhancement-introduction">
            <h2>Overview</h2>

            <p>
                In addition to the essential requirements of Assignment 2,
                WikiPlant includes additional database-driven features.
                These enhancements extend the website's functionality
                by allowing administrators to manage plant information,
                visitors to search the plant database more conveniently,
                and the team to verify important web pages systematically.
            </p>

            <p>
                <strong>Assessment scope:</strong>
                WikiPlant presents two group enhancements:
                Plants Management Module and Web UI Testing
                using Selenium IDE. Plant Identification is
                presented separately as an individual enhancement.
                Plants Search and Anti-Spam Protection are
                additional supporting features, together with contribution management and activity logging.
            </p>
        </div>

        <!-- Enhancement 1 -->
        <article class="enhancement-card">

            <span class="enhancement-number">Enhancement 01</span>

            <h2>Plants Management Module</h2>

            <p class="enhancement-category">
                Group Enhancement 1 - Plants Management Module
            </p>

            <h3>How it goes beyond the specified requirements</h3>

            <p>
                The essential requirements provide administrators with
                pages to view submitted registration, contribution and
                enquiry records. The Plants Management Module extends
                these capabilities by allowing administrators to manage
                the plant information stored in the website database.
            </p>

            <p>
                Administrators can add new plant records, view existing
                records, edit plant information and delete records.
                This provides a more complete way to maintain the
                WikiPlant plant collection instead of only viewing
                database information.
            </p>

            <h3>Implementation</h3>

            <p>
                The module uses the existing MySQL <code>plant</code>
                table, which stores plant IDs, names, categories, photos, comments and existing botanical information.
            </p>

            <p>
                The Plant and Contribution Management module is accessed through <code>view_contribute.php</code> and implemented in <code>plant_contribution_management.php</code>. It handles Create, View, Edit and Delete operations.
                Prepared statements are used for database modification,
                while administrator session authentication restricts
                access to authorised administrators.
            </p>

        </article>

        <!-- Enhancement 2 -->
        <article class="enhancement-card">

            <span class="enhancement-number">Supporting feature</span>

            <h2>Plants Search Feature</h2>

            <p class="enhancement-category">
                Supporting feature - not submitted as one of the two assessed group enhancements
            </p>

            <h3>How it goes beyond the specified requirements</h3>

            <p>
                The Plants Search Feature allows public visitors to
                search the WikiPlant database without logging in.
                Users can find plant information by entering a keyword
                and selecting a search category.
            </p>

            <p>
                The search supports common names, scientific names,
                plant families and genera. This makes it easier for
                visitors to locate relevant plant records without
                manually browsing every category.
            </p>

            <h3>Implementation</h3>

            <p>
                The feature is implemented in <code>explorer.php</code>
                using PHP and MySQL. The search form sends the keyword
                and selected category through a GET request.
            </p>

            <p>
                PHP processes the search request and retrieves matching
                records from the existing <code>plant</code> table.
                Prepared statements are used to handle search keywords,
                and the results display plant names, available classification details, observations or descriptions, and images.
            </p>

        </article>

        <article class="enhancement-card">

            <span class="enhancement-number">Group Enhancement 02</span>

            <h2>Web UI Testing Tool - Selenium IDE</h2>

            <p class="enhancement-category">
                Group Enhancement 2 - Web UI Testing Tool
            </p>

            <h3>How it goes beyond the specified requirements</h3>

            <p>
                This enhancement provides repeatable automated checks for
                key WikiPlant user-interface workflows. Instead of relying
                only on manual checking, the team can replay the same browser
                checks and identify regressions early.
            </p>

            <h3>Implementation</h3>

            <p>
                The team uses Selenium IDE as an external record-and-playback
                testing tool. It records browser interactions without adding
                JavaScript, Node.js packages or test-source files to the
                WikiPlant website folder.
            </p>

            <p>
                After Apache and MySQL are started in XAMPP, Selenium IDE can
                record and replay key workflows such as administrator login,
                protected-page access and plant database search. The team will
                demonstrate this process in its Web UI Testing tutorial video.
            </p>

        </article>

        <!-- Assessed enhancement 2 -->
        <article class="enhancement-card">

            <span class="enhancement-number">Individual Enhancement 01</span>
            <h2>Plant Identification Database Search</h2>

            <p class="enhancement-category">
                Individual Enhancement - Plant Identification
            </p>

            <h3>How it goes beyond the specified requirements</h3>

            <p>
                This feature extends the Identify page by allowing
                authenticated users to search for existing plant
                information in the WikiPlant database.
            </p>

            <p>
                Users can search by plant name or other supported keywords. The results help users review stored plant information, including categories, photos and observations, where available.
            </p>

            <h3>Implementation</h3>

            <p>
                The feature is implemented in <code>identify.php</code>.
                PHP checks the user's login session before allowing
                access to the page.
            </p>

            <p>
                When a user submits a keyword, PHP executes a prepared
                MySQL query against the <code>plant</code> table and
                displays matching plant names, categories, other categories, photos and observations when available. Existing descriptions are used when comments are empty. Missing optional details are hidden.
            </p>

        </article>

        <!-- Supporting protection feature -->
        <article class="enhancement-card">

            <span class="enhancement-number">Supporting feature</span>

            <h2>Anti-Spam Protection</h2>

            <p class="enhancement-category">
                Supporting feature - not submitted as one of the two assessed group enhancements
            </p>

            <h3>How it goes beyond the specified requirements</h3>

            <p>
                This feature protects the WikiPlant enquiry system
                against repeated submissions by temporarily restricting
                visitors who exceed the submission limit.
            </p>

            <p>
                Visitors can submit up to five enquiries within
                a ten-minute period. Further submissions are temporarily
                blocked for ten minutes.
            </p>

            <h3>Implementation</h3>

            <p>
                The feature is implemented through
                <code>includes/enquiry_rate_limit.inc.php</code>
                and integrated into <code>enquiry_process.php</code>.
            </p>

            <p>
                PHP uses a hashed IP address to identify submission
                activity. MySQL transactions, row locking and prepared
                statements are used to manage submission records and
                enforce the rate limit.
            </p>

            <p>
                When the submission limit is exceeded, the system
                displays a temporary access restriction page with
                HTTP status code 429.
            </p>

        </article>
        <!-- Supporting contribution management feature -->
        <article class="enhancement-card">

            <span class="enhancement-number">Supporting feature</span>

            <h2>Plant Contribution Management</h2>

            <p class="enhancement-category">
                Supporting feature - Contribution Review and Activity Logging
            </p>

            <h3>How it goes beyond the specified requirements</h3>

            <p>
                The essential requirements allow administrators to view
                submitted contribution records. This feature extends
                the contribution process by allowing administrators
                to review, approve or reject plant submissions.
            </p>

            <p>
                Approved contributions are added to the plant database,
                while rejected contributions remain unpublished.
                Administrative activity records provide greater
                accountability and help administrators track changes.
            </p>

            <h3>Implementation</h3>

            <p>
                The feature is implemented in
                <code>plant_contribution_management.php</code>
                using the MySQL <code>contribute</code> and
                <code>plant</code> tables.
            </p>

            <p>
                Administrator session authentication and CSRF
                token validation protect contribution review operations.
                Prepared statements, database transactions and row
                locking maintain data consistency and prevent
                repeated approval of reviewed submissions.
            </p>

            <p>
                Approval and rejection actions are recorded in the
                <code>admin_activity_log</code> table through
                <code>includes/admin_activity_logger.php</code>.
                Administrators can review these records on
                <code>activity_log.php</code>.
            </p>

        </article>

        <div class="enhancement-conclusion">

            <h2>Conclusion</h2>

            <p>
                These enhancements improve WikiPlant by providing
                additional plant management, searching, automated testing,
                identification, contribution management, activity logging and spam protection capabilities. They make the website
                more useful for administrators and visitors while
                improving the functionality, accessibility and
                reliability of the existing PHP and MySQL system.
            </p>

        </div>

    </section>

</main>

<?php include __DIR__ . '/includes/footer.inc'; ?>

</body>
</html>

