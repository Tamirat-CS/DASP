<?php
/**
 * Manage Alumni Engagement Activities & University Events
 * Proposal Specific Objective 6, FR-11, FR-12
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/classes/AlumniEngagement.php';

requireAuth(['Authorized Registrar Staff']);

$pdo = getDbConnection();
$engagementModel = new AlumniEngagement($pdo);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid security token.';
    } else {
        $action = cleanInput($_POST['action'] ?? '');

        if ($action === 'publish_event') {
            $activityType = cleanInput($_POST['activity_type'] ?? '');
            $contribution = cleanInput($_POST['contribution'] ?? '');
            $details = cleanInput($_POST['event_or_program_details'] ?? '');

            if (!in_array($activityType, AlumniEngagement::ALLOWED_ACTIVITY_TYPES, true)) {
                $errors[] = 'Please select a valid activity type.';
            }
            if (!in_array($contribution, AlumniEngagement::ALLOWED_CONTRIBUTIONS, true)) {
                $errors[] = 'Please select a valid contribution focus.';
            }
            if (!isValidLength($details, 10, 2000)) {
                $errors[] = 'Event or program details must be between 10 and 2000 characters.';
            }

            if (empty($errors)) {
                $engagementModel->createPublishedEvent($activityType, $details, $contribution);
                setFlashMessage('success', 'New university event / academic program published for alumni.');
                header('Location: ' . BASE_URL . '/staff/manage_engagement.php');
                exit;
            }
        } elseif ($action === 'update_participation') {
            $engagementId = (int)($_POST['engagement_id'] ?? 0);
            $newStatus = cleanInput($_POST['participation_status'] ?? '');

            if ($engagementId > 0 && in_array($newStatus, ['Interested', 'Approved', 'Completed', 'Cancelled'], true)) {
                $engagementModel->updateParticipationStatus($engagementId, $newStatus);
                setFlashMessage('success', 'Alumni engagement participation status updated to ' . $newStatus . '.');
                header('Location: ' . BASE_URL . '/staff/manage_engagement.php');
                exit;
            } else {
                $errors[] = 'Invalid participation status update request.';
            }
        }
    }
}

$publishedEvents = $engagementModel->getPublishedEvents();
$submissions = $engagementModel->getAllAlumniSubmissions();

$pageTitle = 'Manage Alumni Engagement - DASP';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="page-header">
    <h1>Manage Alumni Engagement &amp; University Events</h1>
    <p>Publish university events/academic programs and coordinate alumni engagement submissions (FR-11, FR-12).</p>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="grid-2">
    <div class="card">
        <h2>Publish University Event or Academic Program</h2>
        <form method="post" action="">
            <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
            <input type="hidden" name="action" value="publish_event">

            <div class="form-group">
                <label for="activity_type">Activity Type <span class="required">*</span></label>
                <select id="activity_type" name="activity_type" class="form-control" required>
                    <option value="">-- Select Activity Type --</option>
                    <?php foreach (AlumniEngagement::ALLOWED_ACTIVITY_TYPES as $type): ?>
                        <option value="<?= e($type) ?>"><?= e($type) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="contribution">Engagement Focus <span class="required">*</span></label>
                <select id="contribution" name="contribution" class="form-control" required>
                    <option value="">-- Select Focus --</option>
                    <?php foreach (AlumniEngagement::ALLOWED_CONTRIBUTIONS as $c): ?>
                        <option value="<?= e($c) ?>"><?= e($c) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="event_or_program_details">Event / Program Details <span class="required">*</span></label>
                <textarea id="event_or_program_details" name="event_or_program_details" rows="4" class="form-control"
                          placeholder="Title, date, venue, and description of the workshop, seminar, technology event, or academic program..." required></textarea>
            </div>

            <button type="submit" class="btn btn-primary">Publish Event / Program</button>
        </form>
    </div>

    <div class="card">
        <h2>Published Events &amp; Programs</h2>
        <?php if (empty($publishedEvents)): ?>
            <p style="color: var(--text-muted);">No events published yet.</p>
        <?php else: ?>
            <ul class="info-list">
                <?php foreach ($publishedEvents as $ev): ?>
                    <li>
                        <strong><?= e($ev['activity_type']) ?></strong> (<?= e($ev['contribution']) ?>)<br>
                        <span><?= nl2br(e($ev['event_or_program_details'])) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <h2>Alumni Participation &amp; Engagement Submissions</h2>
    <?php if (empty($submissions)): ?>
        <p style="color: var(--text-muted);">No alumni engagement submissions yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead>
                <tr>
                    <th>Alumnus</th>
                    <th>Activity &amp; Contribution</th>
                    <th>Details</th>
                    <th>Current Status</th>
                    <th>Coordinate Status</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($submissions as $sub): ?>
                    <tr>
                        <td>
                            <strong><?= e($sub['alumnus_name']) ?></strong><br>
                            <small><?= e($sub['email']) ?></small>
                        </td>
                        <td>
                            <?= e($sub['activity_type']) ?><br>
                            <small><?= e($sub['contribution']) ?></small>
                        </td>
                        <td><?= nl2br(e($sub['event_or_program_details'])) ?></td>
                        <td><strong><?= e($sub['participation_status']) ?></strong></td>
                        <td>
                            <form method="post" action="" style="display: flex; gap: 6px; align-items: center;">
                                <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
                                <input type="hidden" name="action" value="update_participation">
                                <input type="hidden" name="engagement_id" value="<?= (int)$sub['engagement_id'] ?>">
                                <select name="participation_status" class="form-control" style="max-width: 150px;">
                                    <?php foreach (['Interested', 'Approved', 'Completed', 'Cancelled'] as $st): ?>
                                        <option value="<?= e($st) ?>" <?= $sub['participation_status'] === $st ? 'selected' : '' ?>>
                                            <?= e($st) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-primary btn-sm">Update</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
