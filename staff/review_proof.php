<?php
/**
 * Review Submitted Clearance Proof (Authorized Registrar Staff Only)
 * Proposal FR-06 & Section 7.6 ("Uploaded clearance proof - viewable only by authorized staff")
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/activity_log.php';
require_once dirname(__DIR__) . '/includes/verification_ai.php';
require_once dirname(__DIR__) . '/classes/ClearanceProof.php';
require_once dirname(__DIR__) . '/classes/DocumentRequest.php';

requireAuth(['Authorized Registrar Staff']);

$pdo = getDbConnection();
$proofModel = new ClearanceProof($pdo);
$requestModel = new DocumentRequest($pdo);

// Securely stream uploaded clearance proof file ONLY to Authorized Registrar Staff
if (isset($_GET['view_file'], $_GET['request_id'])) {
    $reqId = (int)$_GET['request_id'];
    $proof = $proofModel->findByRequestId($reqId);

    if (!$proof || empty($proof['file_reference'])) {
        http_response_code(404);
        exit('Clearance proof file not found.');
    }

    streamProtectedFile(
        UPLOAD_PROOF_DIR,
        (string)$proof['file_reference'],
        (string)($proof['original_filename'] ?: $proof['file_reference'])
    );
}

$selectedRequestId = (int)($_GET['request_id'] ?? $_POST['request_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlashMessage('error', 'Invalid security token.');
        header('Location: ' . BASE_URL . '/staff/review_proof.php');
        exit;
    }

    $reqId = (int)($_POST['request_id'] ?? 0);
    $reviewResult = cleanInput($_POST['review_result'] ?? '');
    $reviewNote = cleanInput($_POST['review_note'] ?? '');

    $proof = $proofModel->findByRequestId($reqId);
    if (!$proof) {
        setFlashMessage('error', 'No clearance proof exists for Request #' . $reqId . '.');
    } elseif (!in_array($reviewResult, ClearanceProof::ALLOWED_REVIEW_RESULTS, true)) {
        setFlashMessage('error', 'Invalid proof review result selected.');
    } else {
        $pdo->beginTransaction();
        try {
            $staffId = (int)currentUserId();
            $proofModel->recordReview($reqId, $reviewResult, $staffId);

            $actionText = 'Clearance proof reviewed: ' . $reviewResult;
            if ($reviewNote !== '') {
                $actionText .= ' — ' . $reviewNote;
            }
            recordStaffDecision($pdo, $staffId, $reqId, $actionText);

            $pdo->commit();
            setFlashMessage('success', 'Clearance proof review recorded for Request #' . $reqId . ' (' . $reviewResult . ').');
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log('Proof review error: ' . $e->getMessage());
            setFlashMessage('error', 'Unable to save clearance proof review.');
        }
    }

    header('Location: ' . BASE_URL . '/staff/review_proof.php?request_id=' . $reqId);
    exit;
}

$allProofsRaw = $proofModel->getAllWithRequestDetails();
$resultFilter = cleanInput($_GET['review_result'] ?? '');
if ($resultFilter !== '' && !in_array($resultFilter, ClearanceProof::ALLOWED_REVIEW_RESULTS, true)) {
    $resultFilter = '';
}
$allProofs = $resultFilter !== ''
    ? array_values(array_filter($allProofsRaw, fn($p) => ($p['review_result'] ?? '') === $resultFilter))
    : $allProofsRaw;

$selectedProof = $selectedRequestId > 0 ? $proofModel->findByRequestId($selectedRequestId) : null;
$selectedRequest = $selectedRequestId > 0 ? $requestModel->findById($selectedRequestId) : null;

$pageTitle = 'Review Clearance Proof - DASP';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="page-header">
    <h1>Review Submitted Clearance Proof</h1>
    <p>Inspect alumni clearance proof descriptions and uploaded files (viewable only by Authorized Registrar Staff, FR-06).</p>
</div>

<?php if ($selectedRequest): ?>
    <div class="card">
        <h2>Inspecting Request #<?= (int)$selectedRequest['request_id'] ?> &mdash; <?= e($selectedRequest['full_name']) ?></h2>
        <div class="grid-2">
            <div>
                <ul class="info-list">
                    <li><strong>Graduate ID:</strong> <code><?= e($selectedRequest['graduate_identifier'] ?? 'N/A') ?></code></li>
                    <li><strong>Document Type:</strong> <?= e($selectedRequest['requested_document_type']) ?></li>
                    <li><strong>Current Request Status:</strong> <?= e($selectedRequest['current_status']) ?></li>
                </ul>

                <?php if ($selectedProof): ?>
                    <div style="margin-top: 14px;">
                        <p><strong>Proof Description:</strong></p>
                        <p style="background: #f8fafc; padding: 10px; border-radius: 6px; border: 1px solid var(--border-color);">
                            <?= nl2br(e($selectedProof['proof_description'])) ?>
                        </p>
                        <?php if (!empty($selectedProof['proof_category'])): ?>
                            <p style="margin-top:8px;">
                                <strong>Category:</strong> <?= e($selectedProof['proof_category']) ?>
                                <?php if (!empty($selectedProof['reference_number'])): ?>
                                    &bull; <strong>Reference No.:</strong> <code><?= e($selectedProof['reference_number']) ?></code>
                                <?php endif; ?>
                            </p>
                        <?php endif; ?>
                        <p style="margin-top: 10px;">
                            <strong>Uploaded File:</strong>
                            <?php if (!empty($selectedProof['file_reference'])): ?>
                                <?php $proofExt = strtolower(pathinfo((string)$selectedProof['file_reference'], PATHINFO_EXTENSION)); ?>
                                <a href="?view_file=1&request_id=<?= (int)$selectedRequest['request_id'] ?>" target="_blank" class="btn btn-secondary btn-sm">
                                    View Protected File (<?= e($selectedProof['original_filename'] ?: 'proof') ?>)
                                </a>
                                <div class="inline-preview-wrap">
                                    <?php if ($proofExt === 'pdf'): ?>
                                        <iframe src="?view_file=1&request_id=<?= (int)$selectedRequest['request_id'] ?>"
                                                class="inline-doc-frame" title="Clearance Proof PDF Preview"></iframe>
                                    <?php else: ?>
                                        <img src="?view_file=1&request_id=<?= (int)$selectedRequest['request_id'] ?>"
                                             alt="Clearance Proof Scan Preview" class="inline-img-preview">
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <em>No file uploaded (description only)</em>
                            <?php endif; ?>
                        </p>

                        <?php
                        // ── AI Proof Analysis Report Panel ───────────────────
                        if (!empty($selectedProof['ai_analysis_report'])):
                            $aiData = @json_decode($selectedProof['ai_analysis_report'], true);
                        ?>
                            <div style="background:#f4f8ff;border-radius:10px;padding:14px 16px;margin-top:14px;">
                                <h4 style="color:#14365d;margin:0 0 10px;font-size:.88rem;">
                                    &#129302; AI Document Pre-Check
                                    <span style="font-weight:400;font-size:.74rem;color:#888;"> &mdash; Advisory only</span>
                                </h4>
                                <?php renderAiReportBadges($aiData['proof_analysis'] ?? $aiData); ?>
                                <p style="font-size:.72rem;color:#888;margin-top:8px;">
                                    Generated: <?= e($aiData['generated_at'] ?? '—') ?>
                                </p>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning" style="margin-top: 14px;">
                        The alumnus has not submitted clearance proof for this request yet.
                    </div>
                <?php endif; ?>
            </div>

            <div>
                <?php if ($selectedProof): ?>
                    <h3>Record Proof Review Result</h3>
                    <form method="post" action="">
                        <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
                        <input type="hidden" name="request_id" value="<?= (int)$selectedRequest['request_id'] ?>">

                        <div class="form-group">
                            <label for="review_result">Review Result <span class="required">*</span></label>
                            <select id="review_result" name="review_result" class="form-control" required>
                                <?php foreach (ClearanceProof::ALLOWED_REVIEW_RESULTS as $res): ?>
                                    <option value="<?= e($res) ?>" <?= $selectedProof['review_result'] === $res ? 'selected' : '' ?>>
                                        <?= e($res) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="review_note">Staff Remark (Logged in Staff Decision)</label>
                            <input type="text" id="review_note" name="review_note" class="form-control"
                                   placeholder="Optional note on library/finance/cost-sharing verification...">
                        </div>

                        <button type="submit" class="btn btn-primary">Save Proof Review</button>
                        <a href="<?= BASE_URL ?>/staff/update_request_status.php?request_id=<?= (int)$selectedRequest['request_id'] ?>" class="btn btn-secondary">
                            Update Request Status &rarr;
                        </a>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:14px;">
        <h2 style="margin-bottom:0;">All Submitted Clearance Proofs (<?= count($allProofs) ?>)</h2>
    </div>
    <form method="get" action="" class="filter-bar">
        <?php if ($selectedRequestId > 0): ?>
            <input type="hidden" name="request_id" value="<?= $selectedRequestId ?>">
        <?php endif; ?>
        <label for="proof_filter" style="font-weight:600;">Filter by Proof Result:</label>
        <select id="proof_filter" name="review_result" class="form-control" style="max-width:220px;">
            <option value="">All Proof Results</option>
            <?php foreach (ClearanceProof::ALLOWED_REVIEW_RESULTS as $resOpt): ?>
                <option value="<?= e($resOpt) ?>" <?= $resultFilter === $resOpt ? 'selected' : '' ?>><?= e($resOpt) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Apply Filter</button>
        <?php if ($resultFilter !== ''): ?>
            <a href="<?= BASE_URL ?>/staff/review_proof.php" class="btn btn-secondary btn-sm">Reset</a>
        <?php endif; ?>
    </form>
    <?php if (empty($allProofs)): ?>
        <p>No clearance proofs match the selected filter.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead>
                <tr>
                    <th>Request ID</th>
                    <th>Alumnus</th>
                    <th>Document &amp; Category</th>
                    <th>Submitted</th>
                    <th>Attachment &amp; AI Signal</th>
                    <th>Review Result</th>
                    <th>Action</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($allProofs as $p): ?>
                    <?php
                    $rowAi = !empty($p['ai_analysis_report']) ? @json_decode((string)$p['ai_analysis_report'], true) : null;
                    $rowProofAi = is_array($rowAi) ? ($rowAi['proof_analysis'] ?? $rowAi) : null;
                    $rowScore = isset($rowProofAi['score']) ? (int)$rowProofAi['score'] : null;
                    ?>
                    <tr>
                        <td>#<?= (int)$p['request_id'] ?></td>
                        <td><?= e($p['alumnus_name']) ?></td>
                        <td>
                            <?= e($p['requested_document_type']) ?>
                            <?php if (!empty($p['proof_category'])): ?>
                                <br><small style="color: var(--text-muted);"><?= e($p['proof_category']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?= e($p['submission_date']) ?></td>
                        <td>
                            <?php if (!empty($p['file_reference'])): ?>
                                <a href="?view_file=1&request_id=<?= (int)$p['request_id'] ?>" target="_blank">View File</a>
                            <?php else: ?>
                                <em>None</em>
                            <?php endif; ?>
                            <?php if ($rowScore !== null): ?>
                                <br><span class="badge <?= $rowScore >= 75 ? 'badge-verified' : ($rowScore >= 45 ? 'badge-pending-review' : 'badge-rejected') ?>" style="font-size:.72rem;margin-top:4px;">
                                    AI: <?= $rowScore ?>%
                                </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge badge-<?= strtolower(str_replace(' ', '-', $p['review_result'])) ?>">
                                <?= e($p['review_result']) ?>
                            </span>
                        </td>
                        <td>
                            <a href="?request_id=<?= (int)$p['request_id'] ?>" class="btn btn-primary btn-sm">Review</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
