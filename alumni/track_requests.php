<?php
/**
 * Alumni Request Tracking Page
 * Proposal FR-08 ("view the status of their own requests"), Section 7.6 (Privacy)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/classes/DocumentRequest.php';
require_once dirname(__DIR__) . '/classes/StaffDecision.php';

requireAuth(['Alumnus']);

$pdo = getDbConnection();
$requestModel = new DocumentRequest($pdo);
$decisionModel = new StaffDecision($pdo);

$alumniId = (int)currentUserId();
$myRequests = $requestModel->getByAlumniId($alumniId);

$decisionsByRequest = [];
foreach ($myRequests as $req) {
    $reqId = (int)$req['request_id'];
    $decisionsByRequest[$reqId] = $decisionModel->getByRequestId($reqId);
}

$pageTitle = 'Track My Requests - DASP';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="page-header">
    <h1>Track My Academic Document Requests</h1>
    <p>View the latest status, clearance proof review result, staff decisions, and release details for your own requests (FR-08).</p>
</div>

<?php if (empty($myRequests)): ?>
    <div class="card">
        <p>You have not submitted any document requests yet.</p>
        <p style="margin-top: 12px;">
            <a href="<?= BASE_URL ?>/alumni/request_document.php" class="btn btn-primary">Request Academic Document</a>
        </p>
    </div>
<?php else: ?>
    <?php foreach ($myRequests as $req): ?>
        <?php $reqId = (int)$req['request_id']; ?>
        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; margin-bottom: 14px;">
                <div>
                    <h2 style="margin-bottom: 4px;">
                        Request #<?= $reqId ?> &mdash; <?= e($req['requested_document_type']) ?>
                    </h2>
                    <small style="color: var(--text-muted);">Submitted: <?= e($req['submission_date']) ?></small>
                </div>
                <div>
                    <span class="badge badge-<?= strtolower(str_replace(' ', '-', $req['current_status'])) ?>">
                        <?= e($req['current_status']) ?>
                    </span>
                </div>
            </div>

            <?php
            $stages = ['Pending', 'Under Review', 'Approved', 'Ready for Collection', 'Released'];
            $currentIdx = array_search($req['current_status'], $stages, true);
            ?>
            <?php if ($req['current_status'] === 'Rejected'): ?>
                <div class="alert alert-error" style="margin-bottom: 14px;">
                    This request was marked as <strong>Rejected</strong>. Please review the staff decision notes below.
                </div>
            <?php else: ?>
                <div class="status-tracker" aria-label="Request progress">
                    <?php foreach ($stages as $idx => $stageName): ?>
                        <?php
                        $cls = '';
                        if ($currentIdx !== false) {
                            if ($idx < $currentIdx) {
                                $cls = 'done';
                            } elseif ($idx === $currentIdx) {
                                $cls = 'current';
                            }
                        }
                        ?>
                        <div class="tracker-step <?= $cls ?>">
                            <span class="tracker-dot"><?= $idx + 1 ?></span>
                            <span class="tracker-text"><?= e($stageName) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="grid-2">
                <div>
                    <h3>Clearance Proof &amp; Release</h3>
                    <ul class="info-list">
                        <li>
                            <strong>Proof Status:</strong>
                            <?= $req['proof_review_result'] ? e($req['proof_review_result']) : 'Not submitted yet' ?>
                        </li>
                        <li>
                            <strong>Proof Submitted:</strong>
                            <?= $req['proof_submitted_at'] ? e($req['proof_submitted_at']) : 'N/A' ?>
                        </li>
                        <li>
                            <strong>Document Release:</strong>
                            <?php if (!empty($req['release_status'])): ?>
                                <?= e($req['release_status']) ?> (<?= e($req['release_date']) ?>)
                            <?php else: ?>
                                Not recorded yet
                            <?php endif; ?>
                        </li>
                    </ul>

                    <?php if (!in_array($req['current_status'], ['Released', 'Rejected'], true)): ?>
                        <p style="margin-top: 12px;">
                            <a href="<?= BASE_URL ?>/alumni/submit_proof.php?request_id=<?= $reqId ?>" class="btn btn-secondary btn-sm">
                                <?= $req['proof_review_result'] ? 'Update / Resubmit Proof' : 'Submit Clearance Proof' ?>
                            </a>
                        </p>
                    <?php endif; ?>
                </div>

                <div>
                    <h3>Staff Review &amp; Decision History</h3>
                    <?php if (empty($decisionsByRequest[$reqId])): ?>
                        <p style="color: var(--text-muted);">No staff review actions recorded yet.</p>
                    <?php else: ?>
                        <ul class="info-list">
                            <?php foreach ($decisionsByRequest[$reqId] as $dec): ?>
                                <li>
                                    <strong><?= e($dec['decision_action']) ?></strong><br>
                                    <small style="color: var(--text-muted);">
                                        By <?= e($dec['staff_name']) ?> on <?= e(substr($dec['decision_date'], 0, 19)) ?>
                                    </small>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
