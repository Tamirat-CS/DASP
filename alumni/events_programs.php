<?php
/**
 * University Events & Academic Programs Page
 * Proposal FR-11 ("view university events and academic programs, including workshops,
 * seminars, and technology events, and express interest in participating")
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/classes/AlumniEngagement.php';

requireAuth(['Alumnus']);

$pdo = getDbConnection();
$engagementModel = new AlumniEngagement($pdo);
$alumniId = (int)currentUserId();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlashMessage('error', 'Invalid security token.');
        header('Location: ' . BASE_URL . '/alumni/events_programs.php');
        exit;
    }

    $eventId = (int)($_POST['event_id'] ?? 0);
    $event = $engagementModel->findPublishedEventById($eventId);

    if (!$event) {
        setFlashMessage('error', 'Selected event or program was not found.');
    } else {
        $engagementModel->createAlumniEngagement(
            $alumniId,
            $event['activity_type'],
            'Interested in: ' . $event['event_or_program_details'],
            $event['contribution'],
            'Interested'
        );
        setFlashMessage('success', 'Your interest in "' . $event['activity_type'] . '" has been recorded.');
    }

    header('Location: ' . BASE_URL . '/alumni/events_programs.php');
    exit;
}

$publishedEvents = $engagementModel->getPublishedEvents();
$myEngagements = $engagementModel->getByAlumniId($alumniId);

$pageTitle = 'University Events & Academic Programs - DASP';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="page-header">
    <h1>University Events &amp; Academic Programs</h1>
    <p>Explore Wolkite University workshops, seminars, academic programs, and technology events and express interest in participating (FR-11).</p>
</div>

<div class="card">
    <h2>Upcoming &amp; Published University Events</h2>
    <?php if (empty($publishedEvents)): ?>
        <p style="color: var(--text-muted);">No university events or academic programs are currently published.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead>
                <tr>
                    <th>Activity Type</th>
                    <th>Event or Program Details</th>
                    <th>Focus / Contribution</th>
                    <th>Action</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($publishedEvents as $ev): ?>
                    <tr>
                        <td><strong><?= e($ev['activity_type']) ?></strong></td>
                        <td><?= nl2br(e($ev['event_or_program_details'])) ?></td>
                        <td><?= e($ev['contribution']) ?></td>
                        <td>
                            <form method="post" action="">
                                <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
                                <input type="hidden" name="event_id" value="<?= (int)$ev['engagement_id'] ?>">
                                <button type="submit" class="btn btn-primary btn-sm">Express Interest</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <h2>My Event &amp; Program Interests</h2>
    <?php if (empty($myEngagements)): ?>
        <p style="color: var(--text-muted);">You have not expressed interest in any events or activities yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead>
                <tr>
                    <th>Activity Type</th>
                    <th>Details</th>
                    <th>Contribution</th>
                    <th>Participation Status</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($myEngagements as $item): ?>
                    <tr>
                        <td><?= e($item['activity_type']) ?></td>
                        <td><?= nl2br(e($item['event_or_program_details'])) ?></td>
                        <td><?= e($item['contribution']) ?></td>
                        <td><?= e($item['participation_status']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
