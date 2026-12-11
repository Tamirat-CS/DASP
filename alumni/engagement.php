<?php
/**
 * Alumni Engagement Activities Page
 * Proposal FR-12 ("motivational talks, professional experience sharing,
 * career advice, and mentorship for current students")
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/classes/AlumniEngagement.php';

requireAuth(['Alumnus']);

$pdo = getDbConnection();
$engagementModel = new AlumniEngagement($pdo);
$alumniId = (int)currentUserId();

$errors = [];
$activityType = '';
$contribution = '';
$details = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid security token. Please refresh and try again.';
    } else {
        $activityType = cleanInput($_POST['activity_type'] ?? '');
        $contribution = cleanInput($_POST['contribution'] ?? '');
        $details = cleanInput($_POST['event_or_program_details'] ?? '');

        if (!in_array($activityType, AlumniEngagement::ALLOWED_ACTIVITY_TYPES, true)) {
            $errors[] = 'Please select a valid activity type.';
        }
        if (!in_array($contribution, AlumniEngagement::ALLOWED_CONTRIBUTIONS, true)) {
            $errors[] = 'Please select a valid contribution area.';
        }
        if (!isValidLength($details, 10, 2000)) {
            $errors[] = 'Please describe your proposed contribution or topic (10-2000 characters).';
        }

        if (empty($errors)) {
            $engagementModel->createAlumniEngagement($alumniId, $activityType, $details, $contribution, 'Interested');
            setFlashMessage('success', 'Your engagement proposal (' . $contribution . ') has been submitted for university coordination.');
            header('Location: ' . BASE_URL . '/alumni/engagement.php');
            exit;
        }
    }
}

$myEngagements = $engagementModel->getByAlumniId($alumniId);

$pageTitle = 'Alumni Engagement - DASP';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="page-header">
    <h1>Alumni Engagement &amp; Student Mentorship</h1>
    <p>Contribute through motivational talks, professional experience sharing, career advice, workshops, and mentorship for current students (FR-12).</p>
</div>

<div class="grid-2">
    <div class="card">
        <h2>Offer to Contribute</h2>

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
                <label for="activity_type">Activity Type <span class="required">*</span></label>
                <select id="activity_type" name="activity_type" class="form-control" required>
                    <option value="">-- Select Activity Type --</option>
                    <?php foreach (AlumniEngagement::ALLOWED_ACTIVITY_TYPES as $type): ?>
                        <option value="<?= e($type) ?>" <?= $activityType === $type ? 'selected' : '' ?>>
                            <?= e($type) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="contribution">Contribution Area <span class="required">*</span></label>
                <select id="contribution" name="contribution" class="form-control" required>
                    <option value="">-- Select Contribution --</option>
                    <?php foreach (AlumniEngagement::ALLOWED_CONTRIBUTIONS as $c): ?>
                        <option value="<?= e($c) ?>" <?= $contribution === $c ? 'selected' : '' ?>>
                            <?= e($c) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="event_or_program_details">Topic, Experience, or Availability Details <span class="required">*</span></label>
                <textarea id="event_or_program_details" name="event_or_program_details" rows="4" class="form-control"
                          placeholder="Describe your talk topic, career journey sharing, mentorship area, or preferred schedule..."
                          required><?= e($details) ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary">Submit Engagement Offer</button>
        </form>
    </div>

    <div class="card">
        <h2>My Engagement Submissions</h2>
        <?php if (empty($myEngagements)): ?>
            <p style="color: var(--text-muted);">You have not submitted any engagement activities yet.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table>
                    <thead>
                    <tr>
                        <th>Activity</th>
                        <th>Contribution</th>
                        <th>Details</th>
                        <th>Status</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($myEngagements as $item): ?>
                        <tr>
                            <td><?= e($item['activity_type']) ?></td>
                            <td><?= e($item['contribution']) ?></td>
                            <td><?= nl2br(e($item['event_or_program_details'])) ?></td>
                            <td><?= e($item['participation_status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
