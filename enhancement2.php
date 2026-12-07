<?php
/** Describes the PHP and MySQL enhancements implemented for Assignment 2. */
require_once __DIR__ . '/includes/session.php';

$pageTitle = 'Enhancements - WikiPlant';
$bodyClass = 'enhancement-page';
$cssVersion = 'enhancement2-20261207';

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
    <meta name="keywords" content="WikiPlant, plants, biodiversity, enhancement2">
</head>

<body class="<?= enhancement_escape($bodyClass) ?>">

<?php include __DIR__ . '/includes/header.inc'; ?>

<main id="main-content" class="enhancement2-layout">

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
                authenticated users to search the plant database,
                and the team to verify important web pages systematically.
            </p>

            <p>
                <strong>Assessment scope:</strong>
                WikiPlant presents two group enhancements:
                Plants Management Module and Web UI Testing
                using Selenium IDE. Plant Identification is
                presented separately as an individual enhancement.
                Anti-Spam Protection, contribution management and activity logging are additional supporting features.
            </p>
        </div>

        <!-- Enhancement 1 -->
        <article class="enhancement-card">

            <span class="enhancement-number">Group Enhancement 01</span>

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
                The module uses the MySQL <code>plant</code> table
                and the existing administration system.
            </p>

            <ol>
                <li>Create the plant table and define its fields.</li>
                <li>Restrict management access to authenticated administrators.</li>
                <li>Provide management forms through the protected Plants &amp; Contribution Management module.</li>
                <li>Implement CRUD operations in <code>plant_contribution_management.php</code>.</li>
                <li>Use prepared statements to modify database records securely.</li>
            </ol>

            <h3>Key Functions</h3>

            <ul>
                <li>Create new plant records.</li>
                <li>View existing plant information.</li>
                <li>Edit plant details.</li>
                <li>Delete plant records.</li>
            </ul>


            <figure class="enhancement-evidence">
                <button type="button"
        class="enhancement-preview-trigger"
        popovertarget="preview-plants-management"
        aria-label="Enlarge Plants Management Module">
    <img src="images/enhancements2/enhancement2-plants-management.png"
                         alt="Plant creation form and CRUD management controls"
                         loading="lazy">
</button>
                <figcaption>Figure 1: Plant creation form, existing plant records and CRUD management controls.</figcaption>
            </figure>
<p class="enhancement-action">Available from the Admin Dashboard after signing in.</p>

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
                Selenium IDE is an external browser-based testing tool.
                No additional testing dependencies are required
                inside the WikiPlant website.
            </p>

            <ol>
                <li>Start Apache and MySQL using XAMPP.</li>
                <li>Install Selenium IDE and open the testing project.</li>
                <li>Record or create test cases using commands and locators.</li>
                <li>Add assertions and waits to verify expected behaviour.</li>
                <li>Run the complete test suite and review execution logs.</li>
            </ol>

            <h3>Testing Results</h3>

            <div class="enhancement-test-results">
                <div>
                    <strong>20</strong>
                    <span>Total Tests</span>
                </div>
                <div>
                    <strong>20</strong>
                    <span>Passed</span>
                </div>
                <div>
                    <strong>0</strong>
                    <span>Failed</span>
                </div>
                <div>
                    <strong>100%</strong>
                    <span>Pass Rate</span>
                </div>
            </div>

            <p>
                On 7 December 2026, all 20 Selenium IDE regression
                test cases passed in an isolated QA environment
                after synchronising the latest website source code.
                The TC15 username generator was corrected to comply
                with the server-side username validation rules.
            </p>

            <h3>Supplementary Functional Verification</h3>

            <ul>
                <li>Admin authentication and access control: 19/19 passed.</li>
                <li>User CRUD and server-side validation: 21/21 passed.</li>
                <li>Plants Management CRUD: 18/18 passed.</li>
                <li>Anti-Spam Protection: 28/28 passed.</li>
            </ul>

            <p>
                Together with the 20 Selenium IDE test cases,
                106 functional verification checks passed.
                Supplementary checks were performed using PowerShell,
                HTTP requests and MySQL database queries.
            </p>

            <p>
                The QA database contained 13 tables.
                All 99 column definitions matched the main database.
                Anti-spam restriction expiry was verified by
                simulating an expired restriction in the QA database.
                These results apply to the tested scenarios.
            </p>

            <p>
                The test suite covers authentication, navigation,
                form validation, plant identification, comments,
                enquiries, user management and contribution management.
            </p>

            <figure class="enhancement-evidence">
                <button type="button"
        class="enhancement-preview-trigger"
        popovertarget="preview-selenium-results"
        aria-label="Enlarge Selenium IDE Testing Results">
    <img src="images/enhancements2/enhancement2-selenium-results.png"
                         alt="Selenium IDE showing all 20 test cases passing"
                         loading="lazy">
</button>
                <figcaption>Figure 2: Earlier Selenium IDE regression results from 6 December 2026 (historical test evidence).</figcaption>
            </figure>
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
                The essential requirements store and display submitted data. This feature adds a searchable plant reference. Logged-in users and administrators can search the plant table by common name, scientific name, plant name, family or genus and view matching records with photo, scientific name, family, genus, category and observations.
            </p>


            <h3>Implementation</h3>

            <p>
                The feature is implemented in <code>identify.php</code>.
                A programmer needs to complete the following steps.
            </p>

            <p>
                <strong>Step 1:</strong> Create the <code>plant</code> table
                and seed it with the website species
                (<code>wikiplant_db.sql</code>).
            </p>

            <p>
                <strong>Step 2:</strong> Load <code>includes/session.php</code>
                and redirect to <code>login.php</code> unless a user or
                administrator session exists.
            </p>

            <p>
                <strong>Step 3:</strong> Add a GET search form and validate the
                keyword: it must be text, trimmed, not empty and at most
                100 characters.
            </p>

            <p>
                <strong>Step 4:</strong> Connect with mysqli, wrap the keyword with <code>%</code> for a partial match and run one prepared statement that applies <code>LIKE</code> to
                scientific name, common name, plant name, family and genus,
                limited to 30 rows.
            </p>

            <p>
                <strong>Step 5:</strong> Bind the result columns, loop through
                the rows and escape every value with
                <code>htmlspecialchars</code>. Missing optional details are
                hidden, existing descriptions are used when comments are empty,
                and a "No plants found" message is shown when nothing matches.
            </p>



            <figure class="enhancement-evidence">
                <button type="button"
        class="enhancement-preview-trigger"
        popovertarget="preview-plant-identification"
        aria-label="Enlarge Plant Identification">
    <img src="images/enhancements2/enhancement2-plant-identification.png"
                         alt="Plant database search result for Rosa canina"
                         loading="lazy">
</button>
                <figcaption>Figure 3: Plant identification search result for Rosa canina, including botanical classification and observations.</figcaption>
            </figure>
<p class="enhancement-action">
                <a href="identify.php">
                    Open Plant Identification
                </a>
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
                <code>includes/enquiry_rate_limit.inc</code>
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



            <figure class="enhancement-evidence">
                <button type="button"
                        class="enhancement-preview-trigger"
                        popovertarget="preview-anti-spam"
                        aria-label="Enlarge Anti-Spam Protection">
                    <img src="images/enhancements2/enhancement2-anti-spam.png"
                         alt="Enquiry submission limit reached with a ten-minute waiting period"
                         loading="lazy">
                </button>
                <figcaption>
                    Figure 4: Anti-Spam Protection displaying a temporary
                    enquiry submission restriction after the submission
                    limit has been reached.
                </figcaption>
            </figure>
<p class="enhancement-action">
                <a href="enquiry.php">
                    Open Enquiry Form
                </a>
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



            <figure class="enhancement-evidence">
                <button type="button"
        class="enhancement-preview-trigger"
        popovertarget="preview-contribution-management"
        aria-label="Enlarge Contribution Management">
    <img src="images/enhancements2/enhancement2-contribution-management.png"
                         alt="Contribution records and administrative review statuses"
                         loading="lazy">
</button>
                <figcaption>Figure 5: Contribution management interface showing submitted records, review statuses and filtering controls.</figcaption>
            </figure>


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

<div id="preview-anti-spam"
     class="enhancement-preview"
     popover="auto"
     role="dialog"
     aria-label="Anti-Spam Protection">

    <div class="enhancement-preview-header">
        <strong>Anti-Spam Protection</strong>

        <button type="button"
                class="enhancement-preview-close"
                popovertarget="preview-anti-spam"
                popovertargetaction="hide"
                aria-label="Close image preview">
            &#215;
        </button>
    </div>

    <img src="images/enhancements2/enhancement2-anti-spam.png"
         alt="WikiPlant temporary enquiry submission restriction">
</div>


<div id="preview-plants-management"
     class="enhancement-preview"
     popover="auto"
     role="dialog"
     aria-label="Plants Management Module">

    <div class="enhancement-preview-header">
        <strong>Plants Management Module</strong>

        <button type="button"
                class="enhancement-preview-close"
                popovertarget="preview-plants-management"
                popovertargetaction="hide"
                aria-label="Close image preview">
            &#215;
        </button>
    </div>

    <img src="images/enhancements2/enhancement2-plants-management.png"
         alt="Plants Management Module">
</div>

<div id="preview-selenium-results"
     class="enhancement-preview"
     popover="auto"
     role="dialog"
     aria-label="Selenium IDE Testing Results">

    <div class="enhancement-preview-header">
        <strong>Selenium IDE Testing Results</strong>

        <button type="button"
                class="enhancement-preview-close"
                popovertarget="preview-selenium-results"
                popovertargetaction="hide"
                aria-label="Close image preview">
            &#215;
        </button>
    </div>

    <img src="images/enhancements2/enhancement2-selenium-results.png"
         alt="Selenium IDE Testing Results">
</div>

<div id="preview-plant-identification"
     class="enhancement-preview"
     popover="auto"
     role="dialog"
     aria-label="Plant Identification">

    <div class="enhancement-preview-header">
        <strong>Plant Identification</strong>

        <button type="button"
                class="enhancement-preview-close"
                popovertarget="preview-plant-identification"
                popovertargetaction="hide"
                aria-label="Close image preview">
            &#215;
        </button>
    </div>

    <img src="images/enhancements2/enhancement2-plant-identification.png"
         alt="Plant Identification">
</div>

<div id="preview-contribution-management"
     class="enhancement-preview"
     popover="auto"
     role="dialog"
     aria-label="Contribution Management">

    <div class="enhancement-preview-header">
        <strong>Contribution Management</strong>

        <button type="button"
                class="enhancement-preview-close"
                popovertarget="preview-contribution-management"
                popovertargetaction="hide"
                aria-label="Close image preview">
            &#215;
        </button>
    </div>

    <img src="images/enhancements2/enhancement2-contribution-management.png"
         alt="Contribution Management">
</div>


<?php include __DIR__ . '/includes/footer.inc'; ?>

</body>
</html>

