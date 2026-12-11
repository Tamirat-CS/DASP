<?php
/**
 * Alumni Employment / Education Status Tracking Page
 * Proposal FR-10, Section 5.2 (records and displays alumni-reported status only)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/classes/AlumniStatus.php';

requireAuth(['Alumnus']);

$pdo = getDbConnection();
$statusModel = new AlumniStatus($pdo);

$alumniId = (int)currentUserId();
$currentStatus = $statusModel->findByAlumniId($alumniId);

$selectedCategory = $currentStatus['status_category'] ?? '';
$optionalDetails = $currentStatus['optional_details'] ?? '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid security token. Please refresh and try again.';
    } else {
        $selectedCategory = cleanInput($_POST['status_category'] ?? '');
        $optionalDetails = cleanInput($_POST['optional_details'] ?? '');

        if (!in_array($selectedCategory, AlumniStatus::ALLOWED_CATEGORIES, true)) {
            $errors[] = 'Please select a valid status category.';
        }
        if ($optionalDetails !== '' && !isValidLength($optionalDetails, 1, 2000)) {
            $errors[] = 'Optional details must not exceed 2000 characters.';
        }

        if (empty($errors)) {
            $statusModel->upsertStatus($alumniId, $selectedCategory, $optionalDetails);
            setFlashMessage('success', 'Your alumni status (' . $selectedCategory . ') has been saved.');
            header('Location: ' . BASE_URL . '/alumni/update_status.php');
            exit;
        }
    }
}

$pageTitle = 'Update Alumni Status - DASP';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="page-header">
    <h1>My Employment &amp; Education Status</h1>
    <p>Record and update your current status to help Wolkite University follow graduate outcomes (FR-10).</p>
</div>

<div class="grid-2">
    <div class="card">
        <h2>Update Status</h2>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="">
            <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">

            <div class="form-group">
                <label for="status_category">Current Status Category <span class="required">*</span></label>
                <select id="status_category" name="status_category" class="form-control" required>
                    <option value="">-- Select Status --</option>
                    <?php foreach (AlumniStatus::ALLOWED_CATEGORIES as $cat): ?>
                        <option value="<?= e($cat) ?>" <?= $selectedCategory === $cat ? 'selected' : '' ?>>
                            <?= e($cat) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="optional_details">Optional Details (Role, Organization, University, or Notes)</label>
                <textarea id="optional_details" name="optional_details" rows="4" class="form-control"
                          placeholder="Optional: organization name, job title, postgraduate institution, or career interests..."><?= e($optionalDetails) ?></textarea>
            </div>

            <div class="alert alert-info">
                Note (Proposal Section 5.2): This portal records and displays alumni-reported status and does not
                provide job placement, recruitment, or employment-guarantee services.
            </div>

            <button type="submit" class="btn btn-primary">Save My Status</button>
        </form>
    </div>

    <div class="card">
        <h2>Current Recorded Status</h2>
        <?php if ($currentStatus): ?>
            <ul class="info-list">
                <li><strong>Status Category:</strong> <?= e($currentStatus['status_category']) ?></li>
                <li>
                    <strong>Optional Details:</strong><br>
                    <?= $currentStatus['optional_details'] ? nl2br(e($currentStatus['optional_details'])) : '<em>None provided</em>' ?>
                </li>
                <li><strong>Last Updated Date:</strong> <?= e($currentStatus['last_updated_date']) ?></li>
            </ul>
        <?php else: ?>
            <p style="color: var(--text-muted);">You have not recorded your employment or education status yet.</p>
        <?php endif; ?>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
