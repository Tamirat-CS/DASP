<?php
/**
 * Update Request Status & Record Review Decisions
 * Proposal FR-07, Section 7.4 Step 5, Section 7.7
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/activity_log.php';
require_once dirname(__DIR__) . '/classes/DocumentRequest.php';
require_once dirname(__DIR__) . '/classes/ClearanceProof.php';
require_once dirname(__DIR__) . '/classes/StaffDecision.php';

requireAuth(['Authorized Registrar Staff']);

$pdo = getDbConnection();
$requestModel = new DocumentRequest($pdo);
$proofModel = new ClearanceProof($pdo);
$decisionModel = new StaffDecision($pdo);

$allRequests = $requestModel->getAllRequests();
$selectedRequestId = (int)($_GET['request_id'] ?? $_POST['request_id'] ?? 0);
if ($selectedRequestId === 0 && !empty($allRequests)) {
    $selectedRequestId = (int)$allRequests[0]['request_id'];
}

$selectedRequest = $selectedRequestId > 0 ? $requestModel->findById($selectedRequestId) : null;
$selectedProof = $selectedRequestId > 0 ? $proofModel->findByRequestId($selectedRequestId) : null;
$decisionHistory = $selectedRequestId > 0 ? $decisionModel->getByRequestId($selectedRequestId) : [];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid security token. Please refresh and try again.';
    } elseif (!$selectedRequest) {
        $errors[] = 'Selected document request not found.';
    } else {
        $newStatus = cleanInput($_POST['current_status'] ?? '');
        $decisionAction = cleanInput($_POST['decision_action'] ?? '');

        if (!in_array($newStatus, DocumentRequest::ALLOWED_STATUSES, true)) {
            $errors[] = 'Invalid request status selected.';
        }
        if (!isValidLength($decisionAction, 3, 255)) {
            $errors[] = 'Please enter a review decision / action note (3-255 characters).';
        }
        if (
            in_array($newStatus, ['Approved', 'Ready for Collection', 'Released'], true)
            && (!$selectedProof || ($selectedProof['review_result'] ?? '') !== 'Verified')
        ) {
            $errors[] = 'Clearance proof must be reviewed and marked "Verified" before setting status to ' . $newStatus . ' (Proposal FR-05, FR-06).';
        }

        if (empty($errors)) {
            $pdo->beginTransaction();
            try {
                $staffId = (int)currentUserId();
                $requestModel->updateStatus($selectedRequestId, $newStatus);
                recordStaffDecision(
                    $pdo,
                    $staffId,
                    $selectedRequestId,
                    'Status updated to [' . $newStatus . ']: ' . $decisionAction
                );
                $pdo->commit();

                setFlashMessage(
                    'success',
                    'Request #' . $selectedRequestId . ' status updated to ' . $newStatus . ' and decision recorded.'
                );
                header('Location: ' . BASE_URL . '/staff/update_request_status.php?request_id=' . $selectedRequestId);
                exit;
            } catch (Throwable $e) {
                $pdo->rollBack();
                error_log('Update status error: ' . $e->getMessage());
                $errors[] = 'Failed to update request status.';
            }
        }
    }
}

$pageTitle = 'Update Request Status - DASP';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="page-header">
    <h1>Update Request Status &amp; Record Decision</h1>
    <p>Update academic document request status and log official staff decisions under university rules (FR-07).</p>
</div>

<?php if (empty($allRequests)): ?>
    <div class="card"><p>No document requests found.</p></div>
<?php else: ?>
    <div class="grid-2">
        <div class="card">
            <h2>Select &amp; Update Request</h2>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="get" action="" class="form-group">
                <label for="req_select">Document Request</label>
                <select id="req_select" name="request_id" class="form-control" onchange="this.form.submit()">
                    <?php foreach ($allRequests as $req): ?>
                        <option value="<?= (int)$req['request_id'] ?>" <?= (int)$req['request_id'] === $selectedRequestId ? 'selected' : '' ?>>
                            #<?= (int)$req['request_id'] ?> &mdash; <?= e($req['full_name']) ?> (<?= e($req['requested_document_type']) ?>: <?= e($req['current_status']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>

            <?php if ($selectedRequest): ?>
                <ul class="info-list" style="margin-bottom: 16px;">
                    <li><strong>Alumnus:</strong> <?= e($selectedRequest['full_name']) ?> (<code><?= e($selectedRequest['graduate_identifier'] ?? 'N/A') ?></code>)</li>
                    <li><strong>Matched Record ID:</strong> <?= e($selectedRequest['approved_graduate_id'] ?? 'Unmatched') ?></li>
                    <li><strong>Clearance Proof Result:</strong> <?= $selectedProof ? e($selectedProof['review_result']) : 'Not submitted yet' ?></li>
                </ul>

                <form method="post" action="?request_id=<?= (int)$selectedRequest['request_id'] ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
                    <input type="hidden" name="request_id" value="<?= (int)$selectedRequest['request_id'] ?>">

                    <div class="form-group">
                        <label for="current_status">New Request Status <span class="required">*</span></label>
                        <select id="current_status" name="current_status" class="form-control" required>
                            <?php foreach (DocumentRequest::ALLOWED_STATUSES as $st): ?>
                                <option value="<?= e($st) ?>" <?= $selectedRequest['current_status'] === $st ? 'selected' : '' ?>>
                                    <?= e($st) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="decision_action">Staff Decision / Review Action <span class="required">*</span></label>
                        <input type="text" id="decision_action" name="decision_action" class="form-control"
                               maxlength="255" placeholder="e.g., Clearance verified; approved for transcript preparation." required>
                    </div>

                    <button type="submit" class="btn btn-primary">Save Status &amp; Decision</button>
                    <a href="<?= BASE_URL ?>/staff/record_release.php?request_id=<?= (int)$selectedRequest['request_id'] ?>" class="btn btn-gold">
                        Record Release &rarr;
                    </a>
                </form>
            <?php endif; ?>
        </div>

        <div class="card">
            <h2>Decision History for Request #<?= $selectedRequestId ?></h2>
            <?php if (empty($decisionHistory)): ?>
                <p style="color: var(--text-muted);">No decisions recorded yet for this request.</p>
            <?php else: ?>
                <ul class="info-list">
                    <?php foreach ($decisionHistory as $dec): ?>
                        <li>
                            <strong><?= e($dec['decision_action']) ?></strong><br>
                            <small style="color: var(--text-muted);">
                                Staff: <?= e($dec['staff_name']) ?> &bull; <?= e(substr($dec['decision_date'], 0, 19)) ?>
                            </small>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
