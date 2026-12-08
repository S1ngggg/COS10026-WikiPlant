<?php
/** Describes the PHP and MySQL enhancements implemented for Assignment 2. */
require_once __DIR__ . '/includes/session.php';

$pageTitle = 'Enhancements - WikiPlant';
$bodyClass = 'enhancement-page wp-enhancement-page';
$cssVersion = 'enhancement2-compact-v3';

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

<main id="main-content" class="wp-enhance">

    <section class="wp-enhance-hero">
        <span class="enhancement-number">Assignment 2</span>
        <h1>Website Enhancements</h1>
        <p>Additional functionality developed for WikiPlant using PHP,
           MySQL and automated web UI testing.</p>
    </section>

    <div class="wp-enhance-content">

        <section class="wp-overview">
            <h2>Overview</h2>
            <p>WikiPlant extends the essential assignment requirements
               through two group enhancements: Plants Management and
               Web UI Testing. Anti-Spam Protection and Contribution
               Management are supporting features.</p>
        </section>

        <article class="wp-feature">
            <div>
                <span class="enhancement-number">Group Enhancement 01</span>
                <h2>Plants Management Module</h2>

                <h3>How it goes beyond the specified requirements</h3>
                <p>Administrators can create, search, view, edit and
                   delete plant records rather than only viewing submitted
                   information.</p>

                <h3>Implementation</h3>
                <ol>
                    <li>Create the MySQL <code>plant</code> table.</li>
                    <li>Restrict management to authenticated administrators.</li>
                    <li>Implement CRUD forms and operations in
                        <code>plant_contribution_management.php</code>.</li>
                    <li>Validate submitted information and uploaded images.</li>
                    <li>Use prepared statements and transactions where required.</li>
                    <li>Maintain consistency between linked plant and
                        contribution records.</li>
                </ol>

                <p>Available from the Admin Dashboard after signing in.</p>
                <a class="wp-feature-link"
                   href="plant_contribution_management.php">
                    Open Plant Management (Admin)
                </a>
            </div>

            <div class="wp-feature-media">
                <figure class="enhancement-evidence">
                <button type="button"
        class="enhancement-preview-trigger"
        popovertarget="preview-plants-management"
        aria-label="Enlarge Plants Management Module">
    <img src="images/enhancements2/enhancement2-plants-management.png"
                         alt="Plant creation form and plant management controls"
                         loading="lazy">
<span class="wp-view-label">View screenshot</span></button>
                <figcaption>Figure 1: Historical Plants Management evidence showing plant creation, existing records and CRUD controls. The final form has since been expanded with botanical classification and location fields.</figcaption>
            </figure>
            </div>
        </article>

        <article class="wp-feature wp-selenium-feature">
            <div>
                <span class="enhancement-number">Group Enhancement 02</span>
                <h2>Web UI Testing Tool - Selenium IDE</h2>

                <h3>How it goes beyond the specified requirements</h3>
                <p>Selenium IDE provides repeatable browser tests for
                   important WikiPlant workflows and helps detect
                   regressions after website changes.</p>

                <h3>Implementation</h3>
                <ol>
                    <li>Start Apache and MySQL using XAMPP.</li>
                    <li>Prepare an isolated QA website and database.</li>
                    <li>Install Selenium IDE in Firefox and open the test project.</li>
                    <li>Record or create commands using suitable locators.</li>
                    <li>Add waits and assertions to verify expected outcomes.</li>
                    <li>Run the Default Suite and review execution logs.</li>
                </ol>

            </div>

            <div class="wp-feature-media">


                <h3>Final Testing Results</h3>

                <div class="wp-test-stats">
                    <div><strong>20</strong><span>Test cases</span></div>
                    <div><strong>20</strong><span>Passed</span></div>
                    <div><strong>0</strong><span>Failed</span></div>
                </div>

                <p>On 8 December 2026, all 20 Selenium IDE test cases
                   and the Default Suite completed successfully in the
                   isolated QA environment.</p>

                <figure class="enhancement-evidence">
                <button type="button"
        class="enhancement-preview-trigger"
        popovertarget="preview-selenium-results"
        aria-label="Enlarge Selenium IDE Testing Results">
    <img src="images/enhancements2/enhancement2-selenium-results.png"
                         alt="Selenium IDE showing 20 passed test cases and a successful Default Suite"
                         loading="lazy">
<span class="wp-view-label">View screenshot</span></button>
                <figcaption>Figure 2: Final Selenium IDE regression on 8 December 2026, showing all 20 test cases and the Default Suite passed.</figcaption>
            </figure>


            </div>
        <div class="wp-video-panel">
<h3>Selenium IDE Video Tutorial</h3>

                <p>This tutorial demonstrates how to record test cases,
                   add assertions, execute automated browser tests and
                   review regression testing results using WikiPlant.</p>

                <figure class="enhancement-evidence">
                    <video controls preload="metadata"
                           style="width: 100%; height: auto; border-radius: 8px;"
                           aria-label="Selenium IDE automated UI testing tutorial">
                        <source src="images/enhancements2/selenium-ide-tutorial.mp4"
                                type="video/mp4">
                        Your browser does not support video playback.
                    </video>
                    <figcaption>Selenium IDE Tutorial: Recording, assertions,
                        automated execution and regression testing.</figcaption>
                </figure>

                <a class="wp-feature-link"
                   href="images/enhancements2/selenium-ide-tutorial.mp4"
                   target="_blank" rel="noopener">
                    Open Full Tutorial Video
                </a>
</div>
<div class="wp-verification-panel">
<h3>Supplementary Verification</h3>
                <ul>
                    <li>PHP and INC syntax: 51/51 passed.</li>
                    <li>Database installation: 13 tables and 11 foreign keys.</li>
                    <li>Database integrity: 6/6 passed.</li>
                    <li>PHP initialization checks: passed.</li>
                    <li>Anti-spam restriction and natural expiry: passed.</li>
                    <li>User deletion and plant synchronization: passed.</li>
                </ul>

                <p>Earlier testing recorded 106 functional checks,
                   including 20 Selenium scenarios and 86 supplementary
                   checks. These are historical results.</p>

                <p>The results cover selected scenarios and do not
                   establish exhaustive security or browser compatibility.</p>
</div>
</article>

        <article class="wp-feature wp-support-feature">
            <div>
                <span class="enhancement-number">Supporting Feature</span>
                <h2>Anti-Spam Protection</h2>

                <h3>How it goes beyond the specified requirements</h3>
                <p>WikiPlant restricts repeated enquiry submissions.
                   Five valid submissions are allowed within a ten-minute
                   window. A further valid submission within that window
                   triggers a ten-minute website access restriction.</p>

                <h3>Implementation</h3>
                <ol>
                    <li>Identify submission activity using a hashed IP address.</li>
                    <li>Store counters and expiry times in
                        <code>enquiry_rate_limit</code>.</li>
                    <li>Manage limits using
                        <code>includes/enquiry_rate_limit.inc</code>
                        and <code>enquiry_process.php</code>.</li>
                    <li>Apply transactions, row locking and prepared statements.</li>
                    <li>Return HTTP 429 during the restriction and allow
                        normal access after expiry.</li>
                </ol>

                <h3>Verification</h3>
                <p>On 8 December 2026, HTTP 429 was observed during
                   the restriction. Normal access was restored after
                   the actual ten-minute timeout without a manual
                   database reset.</p>

                <p>Visitors sharing the same IP address may be affected
                   by the restriction.</p>

                <a class="wp-feature-link" href="enquiry.php">
                    Open Enquiry Form
                </a>
            </div>

            <div class="wp-feature-media">
                <figure class="enhancement-evidence">
                <button type="button"
                        class="enhancement-preview-trigger"
                        popovertarget="preview-anti-spam"
                        aria-label="Enlarge Anti-Spam Protection">
                    <img src="images/enhancements2/enhancement2-anti-spam.png"
                         alt="Temporary website restriction with a 10-minute notice"
                         loading="lazy">
                <span class="wp-view-label">View screenshot</span></button>
                <figcaption>Figure 3: Temporary website restriction following repeated valid enquiry submissions, showing the 10-minute HTTP 429 restriction notice.</figcaption>
            </figure>
            </div>
        </article>

        <article class="wp-feature wp-support-feature">
            <div>
                <span class="enhancement-number">Supporting Feature</span>
                <h2>Plant Contribution Management</h2>

                <h3>How it goes beyond the specified requirements</h3>
                <p>Administrators can review, approve and reject
                   submitted plant contributions. Approved contributions
                   enter the plant database, while rejected contributions
                   remain unpublished.</p>

                <h3>Implementation</h3>
                <ol>
                    <li>Store submissions in the <code>contribute</code> table.</li>
                    <li>Protect administrative actions using authentication
                        and CSRF validation.</li>
                    <li>Process contribution reviews in
                        <code>plant_contribution_management.php</code>.</li>
                    <li>Link approved contributions to plant records using
                        <code>source_contribute_id</code>.</li>
                    <li>Synchronize linked records during removal operations
                        and preserve verified plants when their contributor
                        account is deleted.</li>
                    <li>Record administrative actions through the activity logger.</li>
                </ol>

                <a class="wp-feature-link"
                   href="plant_contribution_management.php#contribution-management">
                    Open Contribution Management (Admin)
                </a>
            </div>

            <div class="wp-feature-media">
                <figure class="enhancement-evidence">
                <button type="button"
        class="enhancement-preview-trigger"
        popovertarget="preview-contribution-management"
        aria-label="Enlarge Contribution Management">
    <img src="images/enhancements2/enhancement2-contribution-management.png"
                         alt="Contribution records and administrator review controls"
                         loading="lazy">
<span class="wp-view-label">View screenshot</span></button>
                <figcaption>Figure 4: Historical Contribution Management evidence showing submitted records, review statuses and filtering controls. The final interface additionally supports removed-record status and public-visibility controls.</figcaption>
            </figure>
            </div>
        </article>

        <section class="wp-overview wp-conclusion">
            <h2>Conclusion</h2>
            <p>These enhancements extend WikiPlant with database
               management, contribution review, automated regression
               testing and anti-spam protection.
               The observed test results support the functionality of
               the tested workflows.</p>
        </section>

    </div>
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
         alt="Temporary website restriction with a 10-minute notice">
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
         alt="Plant creation form and plant management controls">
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
         alt="Selenium IDE showing 20 passed test cases and a successful Default Suite">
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
         alt="Contribution records and administrator review controls">
</div>


<?php include __DIR__ . '/includes/footer.inc'; ?>

</body>
</html>

