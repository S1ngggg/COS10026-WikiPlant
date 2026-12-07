<?php
/** Displays community observations and records visitor comments. */
require_once __DIR__ . '/includes/session.php';
requireActiveMemberSession();
require_once __DIR__ . '/includes/db_connect.inc';

function contributor_escape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$commentError = '';
$commentSuccess = isset($_GET['comment']) && $_GET['comment'] === 'sent';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_comment') {
    $token = $_POST['csrf_token'] ?? '';
    $name = is_string($_POST['commenter_name'] ?? null) ? trim($_POST['commenter_name']) : '';
    $comment = is_string($_POST['comment_text'] ?? null) ? trim($_POST['comment_text']) : '';
    $observation = is_string($_POST['observation_name'] ?? null) ? trim($_POST['observation_name']) : '';
    $rawContributionId = $_POST['contribute_id'] ?? '';
    $contributionId = is_string($rawContributionId) ? filter_var($rawContributionId, FILTER_VALIDATE_INT) : false;

    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        $commentError = 'Your form session has expired. Please try again.';
    } elseif (!preg_match("/\\A[\\p{L}][\\p{L} .'-]{1,79}\\z/u", $name)) {
        $commentError = 'Please enter a valid name.';
    } elseif (!mb_check_encoding($comment, 'UTF-8') || mb_strlen($comment, 'UTF-8') < 2 || mb_strlen($comment, 'UTF-8') > 500) {
        $commentError = 'A comment must contain between 2 and 500 characters.';
    } elseif ($contributionId === false || $contributionId < 1) {
        $commentError = 'The selected observation is invalid.';
    } else {
        $contributionId = ($contributionId !== false && $contributionId > 0) ? $contributionId : 0;
        $ownerUserId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;
        try {
            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO `comment`
    (`contribute_id`, `user_id`, `observation_name`,
     `commenter_name`, `comment_text`)
 SELECT contribute_id, NULLIF(?, 0), plant_name, ?, ?
 FROM `contribute`
 WHERE contribute_id = ? AND status = 'approved'"
            );

            if (!$stmt) {
                throw new RuntimeException('Unable to prepare comment.');
            }

            try {
                if (!mysqli_stmt_bind_param($stmt, 'issi', $ownerUserId, $name, $comment, $contributionId)
                    || !mysqli_stmt_execute($stmt)
                    || mysqli_stmt_affected_rows($stmt) !== 1) {
                    throw new RuntimeException('Unable to save comment.');
                }
            } finally {
                mysqli_stmt_close($stmt);
            }

            header('Location: contributor.php?comment=sent#recent-observations');
            exit;

        } catch (Throwable $exception) {
            error_log('Comment submission failed: ' . $exception->getMessage());
            $commentError = 'We could not save your comment. Please refresh the page and try again.';
        }
    }
}
/** Load approved community records for both public sections. */
$observations = [];
$contributors = [];
$observationLoadError = false;

try {
    $result = mysqli_query(
        $conn,
        "SELECT contribute_id, user_id, contributor_name,
                plant_name, scientific_name, photo_path,
                comments, submitted_at
         FROM `contribute`
         WHERE status = 'approved'
         ORDER BY submitted_at DESC, contribute_id DESC"
    );

    while ($row = mysqli_fetch_assoc($result)) {
        $observations[] = $row;

        // Use the account ID to avoid duplicate contributor cards.
        $key = !empty($row['user_id'])
            ? 'user-' . $row['user_id']
            : 'record-' . $row['contribute_id'];

        if (!isset($contributors[$key])) {
            $contributors[$key] = $row;
        }
    }

    mysqli_free_result($result);

} catch (Throwable $exception) {
    error_log('Contributor feed failed: ' . $exception->getMessage());

    $observations = [];
    $contributors = [];
    $observationLoadError = true;
}

/** Return a verified local contribution image path. */
function contributor_photo($path): string
{
    $path = (string) $path;

    if (!preg_match(
        '~\Aimages/contributions/[A-Za-z0-9_-]+\.(?:jpg|jpeg|png|webp|gif)\z~i',
        $path
    )) {
        return '';
    }

    return is_file(__DIR__ . '/' . $path) ? $path : '';
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description"
          content="Meet the WikiPlant community and explore approved plant observations from Malaysia.">
    <meta name="keywords" content="WikiPlant, contributors, plants, biodiversity, citizen science">
    <meta name="author" content="Bryan">
    <title>Community contributors | WikiPlant</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body class="contributor-page">

    <?php include __DIR__ . '/includes/header.inc'; ?>

    <!-- Main Content -->
    <main id="main" class="page_main">

        <!-- Page Introduction -->
        <section class="page-intro" aria-labelledby="page-title">

            <p class="eyebrow">PEOPLE &middot; PLANTS &middot; PLACE</p>

            <h1 id="page-title">Community contributions</h1>

            <p class="intro-copy">
                Local observations help build a richer picture of Malaysia's
                plant life. Explore approved records from the WikiPlant community
                and learn how to share an observation responsibly.
            </p>

            <div class="intro-actions">

                <a class="intro-button" href="contribute.php">
                    Share an observation
                    <span aria-hidden="true">&rarr;</span>
                </a>

                <a class="text-link" href="#recent-observations">
                    Browse field notes
                    <span aria-hidden="true">&darr;</span>
                </a>

            </div>

        </section>

        <!-- Main Content Grid -->
        <div class="content_grid">

            <!-- Main Content Area -->
            <div class="main_content_area">

                <!-- About Section -->
                <section class="content_section about-section"
                         aria-labelledby="about-title">

                    <div class="section-kicker">
                        A shared field guide
                    </div>

                    <h2 id="about-title">
                        Science grows through shared observations
                    </h2>

                    <p>
                        WikiPlant uses a citizen science approach to invite
                        people to document plants they encounter in forests,
                        parks, gardens and other landscapes.
                    </p>

                    <p>
                        A clear photograph paired with a date, place and
                        habitat note gives researchers useful context for
                        reviewing an observation.
                    </p>

                    <p class="callout-note">
                        <strong>Respect the plant and its habitat.</strong>
                        Photograph plants in place, avoid collecting or
                        damaging them, and do not share precise locations
                        for sensitive species.
                    </p>

                </section>

                <!-- Recent Observations -->
                <section id="recent-observations"
                         class="content_section observation-section"
                         aria-labelledby="observations-title">

                    <div class="section-heading">
                        <div>
                            <div class="section-kicker">From the field</div>
                            <h2 id="observations-title">
                                Recent plant observations
                            </h2>
                        </div>
                    </div>

                    <div class="contribution_feed">

                        <?php if ($commentSuccess): ?>
                            <p class="member-message" role="status">Your comment has been saved. Thank you for contributing to the discussion.</p>
                        <?php elseif ($commentError !== ''): ?>
                            <p class="member-message member-error" role="alert"><?= contributor_escape($commentError) ?></p>
                        <?php endif; ?>

                                                <?php if ($observationLoadError): ?>
                            <p role="alert">
                                Observations are temporarily unavailable.
                                Please try again later.
                            </p>
                        <?php elseif (!$observations): ?>
                            <p>
                                No approved observations yet.
                                <a href="contribute.php">
                                    Share an observation
                                </a>.
                            </p>
                        <?php endif; ?>

                        <?php foreach ($observations as $record): ?>
                            <?php
                            $id = (int) $record['contribute_id'];
                            $photo = contributor_photo($record['photo_path']);
                            ?>

                            <article class="feed_card"
                                     id="observation-<?= $id ?>">

                                <figure class="feed_img_box">

                                    <?php if ($photo !== ''): ?>
                                        <img
                                            src="<?= contributor_escape($photo) ?>"
                                            alt="<?= contributor_escape($record['plant_name']) ?>"
                                            class="feed_img"
                                            loading="lazy">
                                    <?php else: ?>
                                        <p>Photo unavailable</p>
                                    <?php endif; ?>

                                    <figcaption>Contributor photo</figcaption>
                                </figure>

                                <div class="feed_info">

                                    <p class="record-type">
                                        COMMUNITY OBSERVATION
                                    </p>

                                    <h3>
                                        <?= contributor_escape($record['plant_name']) ?>

                                        <?php if (!empty($record['scientific_name'])): ?>
                                            <i>
                                                (<?= contributor_escape($record['scientific_name']) ?>)
                                            </i>
                                        <?php endif; ?>
                                    </h3>

                                    <p class="feed_meta">
                                        <span>Contributor</span>
                                        <?= contributor_escape($record['contributor_name']) ?>

                                        <span>Date</span>
                                        <?= contributor_escape(date(
                                            'j F Y',
                                            strtotime($record['submitted_at'])
                                        )) ?>
                                    </p>

                                    <p class="feed_desc">
                                        <?= nl2br(contributor_escape($record['comments'])) ?>
                                    </p>

                                </div>

                                <details class="observation-comments">
                                    <summary>Write a comment</summary>

                                    <p class="comment-form-note">
                                        Your comment will be saved in
                                        WikiPlant's community comment records.
                                    </p>

                                    <form class="observation-comment-form"
                                          action="contributor.php#recent-observations"
                                          method="post">

                                        <input type="hidden"
                                               name="action"
                                               value="save_comment">

                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?= contributor_escape($_SESSION['csrf_token']) ?>">

                                        <input type="hidden"
                                               name="contribute_id"
                                               value="<?= $id ?>">

                                        <input type="hidden"
                                               name="observation_name"
                                               value="<?= contributor_escape($record['plant_name']) ?>">

                                        <div class="comment-field">
                                            <label for="comment-name-<?= $id ?>">
                                                Your name
                                            </label>

                                            <input
                                                id="comment-name-<?= $id ?>"
                                                name="commenter_name"
                                                type="text"
                                                minlength="2"
                                                maxlength="80"
                                                autocomplete="name"
                                                required>
                                        </div>

                                        <div class="comment-field">
                                            <label for="comment-<?= $id ?>">
                                                Comment
                                            </label>

                                            <textarea
                                                id="comment-<?= $id ?>"
                                                name="comment_text"
                                                rows="3"
                                                minlength="2"
                                                maxlength="500"
                                                placeholder="Share a helpful thought about this observation."
                                                required></textarea>
                                        </div>

                                        <button class="comment-submit"
                                                type="submit">
                                            Send comment
                                        </button>

                                    </form>
                                </details>

                            </article>

                        <?php endforeach; ?>

                    </div>

                </section>

            </div>

            <!-- Sidebar -->
            <aside class="sidebar" aria-label="Contribution information">

                <!-- Join WikiPlant -->
                <section class="sidebar_box green_box"
                         aria-labelledby="join-title">

                    <p class="section-kicker">
                        Have a plant observation?
                    </p>

                    <h2 id="join-title">
                        Add your voice to the field guide.
                    </h2>

                    <p>
                        Share a clear photo and a few details about what
                        you observed. Your record can help others learn
                        about Malaysia's plant diversity.
                    </p>

                    <a href="contribute.php" class="brutal_btn">
                        Open contribution form
                        <span aria-hidden="true">&rarr;</span>
                    </a>

                    <p class="login-note">
                        New to WikiPlant?
                        <a href="register.php">Create an account</a>
                        before contributing.
                    </p>

                </section>

                <!-- Before You Submit -->
                <section class="sidebar_box white_box"
                         aria-labelledby="quick-guidelines-title">

                    <h2 id="quick-guidelines-title">
                        Before you submit
                    </h2>

                    <ul class="styled_ul">
                        <li>Use clear, relevant photographs.</li>
                        <li>Include the plant name if known.</li>
                        <li>Describe the habitat and observation date.</li>
                        <li>Do not disturb the plant or its surroundings.</li>
                    </ul>

                </section>

                <!-- How Contributions Help -->
                <section class="content_section guidance-section"
                         aria-labelledby="guidance-title">

                    <div class="section-kicker">
                        A useful record
                    </div>

                    <h2 id="guidance-title">
                        How contributions help
                    </h2>

                    <p>
                        Good observations are specific, respectful and easy
                        for another person to review. Before submitting a
                        record:
                    </p>

                    <ol class="steps-list">

                        <li>
                            <span>01</span>
                            <div>
                                <strong>Observe without disturbance</strong>
                                <p>
                                    Leave the plant and its habitat as you
                                    found them.
                                </p>
                            </div>
                        </li>

                        <li>
                            <span>02</span>
                            <div>
                                <strong>Photograph useful details</strong>
                                <p>
                                    Capture the whole plant, then close views
                                    of leaves, flowers or fruit.
                                </p>
                            </div>
                        </li>

                        <li>
                            <span>03</span>
                            <div>
                                <strong>Add field context</strong>
                                <p>
                                    Record the date, a suitable location and
                                    the habitat where it was growing.
                                </p>
                            </div>
                        </li>

                        <li>
                            <span>04</span>
                            <div>
                                <strong>Review before submitting</strong>
                                <p>
                                    Check that your information is accurate
                                    and your photograph is clear before
                                    submitting the observation.
                                </p>
                            </div>
                        </li>

                    </ol>

                </section>

            </aside>

        </div>

        <!-- Contributors -->
        <section class="content_section people-section"
                 aria-labelledby="people-title">

            <div class="section-heading">
                <div>
                    <div class="section-kicker">
                        The people behind the records
                    </div>
                    <h2 id="people-title">Meet the contributors</h2>
                </div>
            </div>

            <p class="people-intro">
                Every careful observation adds another perspective
                to the field guide. Select a contributor to see a
                latest approved plant record.
            </p>

            <div class="contributor_cards">

                                <?php if ($observationLoadError): ?>
                    <p role="alert">
                        Contributor records are temporarily unavailable.
                    </p>
                <?php elseif (!$contributors): ?>
                    <p>No approved contributors yet.</p>
                <?php endif; ?>

                <?php foreach ($contributors as $record): ?>
                    <?php
                    $id = (int) $record['contribute_id'];
                    $cardId = 'contributor-card-' . $id;
                    $name = $record['contributor_name'];
                    $photo = contributor_photo($record['photo_path']);
                    $initial = mb_strtoupper(
                        mb_substr($name, 0, 1, 'UTF-8'),
                        'UTF-8'
                    );
                    ?>

                    <article class="contributor_card">

                        <input class="contributor-card-toggle"
                               type="checkbox"
                               id="<?= $cardId ?>"
                               aria-label="View contribution by <?= contributor_escape($name) ?>">

                        <label class="contributor-card-front"
                               for="<?= $cardId ?>">

                            <span class="contributor_avatar"
                                  aria-hidden="true">
                                <?= contributor_escape($initial) ?>
                            </span>

                            <span class="profile-copy">

                                <span class="contributor-name">
                                    <?= contributor_escape($name) ?>
                                </span>

                                <span class="contributor-role">
                                    Community Contributor
                                </span>

                                <span class="badge">
                                    Plant Observer
                                </span>

                                <span class="flip-prompt">
                                    Tap to view plant contribution
                                    <span aria-hidden="true">&#8634;</span>
                                </span>

                            </span>

                        </label>

                        <div class="contributor-card-back">

                            <?php if ($photo !== ''): ?>
                                <div class="photo-zoom">
                                    <img
                                        src="<?= contributor_escape($photo) ?>"
                                        alt="<?= contributor_escape($record['plant_name']) ?>"
                                        loading="lazy">
                                </div>
                            <?php endif; ?>

                            <div class="contribution-copy">

                                <span class="contribution-label">
                                    Latest approved contribution
                                </span>

                                <h3>
                                    <?= contributor_escape($record['plant_name']) ?>
                                </h3>

                                <?php if (!empty($record['scientific_name'])): ?>
                                    <p>
                                        <i><?= contributor_escape($record['scientific_name']) ?></i>
                                    </p>
                                <?php endif; ?>

                                <p class="contribution-note">
                                    <?= contributor_escape($record['comments']) ?>
                                </p>

                                <label class="flip-return"
                                       for="<?= $cardId ?>">
                                    &#8634; Back to contributor
                                </label>

                                <a href="#observation-<?= $id ?>">
                                    View observation
                                </a>

                            </div>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        </section>

    </main>

    <?php include __DIR__ . '/includes/footer.inc'; ?>

</body>
</html>

