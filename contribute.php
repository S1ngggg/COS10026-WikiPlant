<?php
/** Displays the authenticated plant contribution form. */
require_once __DIR__ . '/includes/session.php';
requireActiveMemberSession();
// A contribution must always be linked to the authenticated member who submitted it.
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$contributionValues = $_SESSION['contribution_form_values'] ?? [];
$contributionError = $_SESSION['contribution_form_error'] ?? '';
unset($_SESSION['contribution_form_values'], $_SESSION['contribution_form_error']);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description"
          content="Submit plant observations to support biodiversity monitoring and conservation research.">
    <meta name="author" content="Bryan">
    <title>WikiPlant | Contribute</title>
    <link rel="stylesheet" href="css/style.css">
    <meta name="keywords" content="WikiPlant, plants, biodiversity, contribute">
</head>

<body class="contribution-page">

    <?php include __DIR__ . '/includes/header.inc'; ?>

    <main class="page_main contribution-main">

        <div class="page-header">
            <h1>Submit a Contribution</h1>
            <p>
                Share a plant observation to help document biodiversity
                and support conservation research.
            </p>
            <p class="hint">
                Fields marked with <span class="req">*</span> are required.
            </p>
        </div>

        <?php if ($contributionError !== ''): ?>
            <p class="admin-message account-form-message" role="alert">
                <?= htmlspecialchars($contributionError, ENT_QUOTES, 'UTF-8') ?>
            </p>
        <?php endif; ?>

        <form action="contribute_process.php"
              method="post"
              enctype="multipart/form-data"
              class="record-form">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
            >

            <fieldset>
                <legend>Contributor Information</legend>

                <div class="field-group">
                    <label for="fullname">
                        Name of the Contributor <span class="req">*</span>
                    </label>

                    <input type="text"
                            id="fullname"
                            name="fullname"
                            value="<?= htmlspecialchars($contributionValues['fullname'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                            maxlength="25"
                            title="Maximum 25 characters."
                            required>
                </div>
            </fieldset>

            <fieldset>
                <legend>Plant Information</legend>

                <div class="field-row contribution-field-row">

                    <div class="field-group">
                        <label for="plantname">
                            Plant's Name <span class="req">*</span>
                        </label>

                        <input type="text"
                               id="plantname"
                               name="plantname"
                               value="<?= htmlspecialchars($contributionValues['plantname'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                               maxlength="25"
                               title="Maximum 25 characters."
                               required>
                    </div>

                    <div class="field-group">
                        <label for="plant-category">
                            Plant Category <span class="req">*</span>
                        </label>

                        <select id="plant-category"
                                name="plant_category"
                                required>

                            <option value="" <?= empty($contributionValues['plant_category']) ? 'selected' : '' ?> disabled>
                                -- Select a category --
                            </option>

                            <option value="Species" <?= ($contributionValues['plant_category'] ?? '') === 'Species' ? 'selected' : '' ?>>Species</option>
                            <option value="Families" <?= ($contributionValues['plant_category'] ?? '') === 'Families' ? 'selected' : '' ?>>Families</option>
                            <option value="Genera" <?= ($contributionValues['plant_category'] ?? '') === 'Genera' ? 'selected' : '' ?>>Genera</option>
                            <option value="Others" <?= ($contributionValues['plant_category'] ?? '') === 'Others' ? 'selected' : '' ?>>Others</option>
                        </select>
                    </div>

                </div>

                <div class="field-group" id="other-category-group">
                    <label for="other-category">
                        If Other, please specify <span class="req" aria-hidden="true">*</span>
                    </label>

                    <input type="text"
                           id="other-category"
                           name="other_category"
                           value="<?= htmlspecialchars($contributionValues['other_category'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                           maxlength="25"
                           aria-describedby="other-category-help"
                           title="Maximum 25 characters.">
                    <small id="other-category-help">Required only when Others is selected.</small>
                </div>

                <div class="field-group">
                    <label for="family">Family <span class="field-optional">(optional)</span></label>
                    <input type="text"
                           id="family"
                           name="family"
                           value="<?= htmlspecialchars($contributionValues['family'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                           maxlength="50"
                           placeholder="Example: Rosaceae">
                </div>

                <div class="field-group">
                    <label for="genus">Genus <span class="field-optional">(optional)</span></label>
                    <input type="text"
                           id="genus"
                           name="genus"
                           value="<?= htmlspecialchars($contributionValues['genus'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                           maxlength="50"
                           placeholder="Example: Rosa">
                </div>

                <div class="field-group">
                    <label for="scientific-name">Scientific name <span class="field-optional">(optional)</span></label>
                    <input type="text"
                           id="scientific-name"
                           name="scientific_name"
                           value="<?= htmlspecialchars($contributionValues['scientific_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                           maxlength="100"
                           placeholder="Example: Rosa canina">
                    <p class="hint">If you are not sure, leave these classification fields blank. An administrator can complete them during review.</p>
                </div>

            </fieldset>

            <fieldset>
                <legend>Photo and Observations</legend>

                <div class="field-group">
                    <label for="photo">
                        Plant Photo <span class="req">*</span>
                    </label>

                    <input type="file"
                           id="photo"
                           name="photo"
                           accept=".jpg,.jpeg,.png,.gif,.webp"
                           required>

                    <p class="hint">
                        Upload a clear photograph where the plant is easy to see.
                    </p>
                </div>

                <div class="field-group">
                    <label for="comments">
                        Comments / Observations <span class="req">*</span>
                    </label>

                    <textarea id="comments"
                              name="comments"
                              rows="6"
                              maxlength="500"
                              placeholder="Describe any useful observations about the plant."
                              required><?= htmlspecialchars($contributionValues['comments'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>

                    <p class="hint">
                        Maximum 500 characters.
                    </p>
                </div>

                <div class="field-group">
                    <label for="observation-location">
                        Where was this plant observed? <span class="req">*</span>
                    </label>
                    <input type="text"
                           id="observation-location"
                           name="observation_location"
                           value="<?= htmlspecialchars($contributionValues['observation_location'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                           maxlength="150"
                           placeholder="Example: Kuching, Sarawak / university campus garden"
                           required>
                    <p class="hint">Enter an approximate place only. Do not enter a home address or GPS coordinates.</p>
                </div>

            </fieldset>

            <fieldset>
                <legend>Confirmation</legend>

                <div class="field-group contribution-confirmation">

                    <input type="checkbox"
                           id="accuracy"
                           name="accuracy"
                           value="confirmed"
                           <?= ($contributionValues['accuracy'] ?? '') === 'confirmed' ? 'checked' : '' ?>
                           required>

                    <label for="accuracy">
                        I confirm that the information provided is accurate
                        <span class="req">*</span>
                    </label>

                </div>
            </fieldset>

            <div class="contribution-actions">

                <button type="submit" class="btn">
                    Submit Contribution
                </button>

                <button type="reset" class="btn btn-outline">
                    Reset Form
                </button>

            </div>

        </form>

    </main>

    <?php include __DIR__ . '/includes/footer.inc'; ?>

    <script>
        (function () {
            const category = document.getElementById('plant-category');
            const otherGroup = document.getElementById('other-category-group');
            const otherInput = document.getElementById('other-category');
            const form = category ? category.form : null;

            if (!category || !otherGroup || !otherInput) {
                return;
            }

            function syncOtherCategoryField() {
                const isOther = category.value === 'Others';
                otherGroup.hidden = !isOther;
                otherInput.required = isOther;
                otherInput.disabled = !isOther;
                otherInput.setAttribute('aria-required', isOther ? 'true' : 'false');
            }

            category.addEventListener('change', syncOtherCategoryField);
            if (form) {
                form.addEventListener('reset', function () {
                    window.setTimeout(syncOtherCategoryField, 0);
                });
            }
            syncOtherCategoryField();
        }());
    </script>

</body>
</html>
