<?php
/**
 * Review Document Requests (Authorized Registrar Staff)
 * Proposal FR-06, Section 7.2 & 7.4 Step 5
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/classes/DocumentRequest.php';

requireAuth(['Authorized Registrar Staff']);

$pdo = getDbConnection();
$requestModel = new DocumentRequest($pdo);

$statusFilter = cleanInput($_GET['status'] ?? '');
if ($statusFilter !== '' && !in_array($statusFilter, DocumentRequest::ALLOWED_STATUSES, true)) {
    $statusFilter = '';
}

$requests = $requestModel->getAllRequests($statusFilter !== '' ? $statusFilter : null);

$pageTitle = 'Review Document Requests - DASP';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="page-header">
    <h1>Review Academic Document Requests</h1>
    <p>Inspect incoming graduate document requests, review clearance proofs, update status, and record release (FR-06, FR-07, FR-09).</p>
</div>

<div class="card">
    <form method="get" action="" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap; margin-bottom: 18px;">
        <label for="status_filter" style="font-weight: 600;">Filter by Status:</label>
        <select id="status_filter" name="status" class="form-control" style="max-width: 240px;">
            <option value="">All Statuses</option>
            <?php foreach (DocumentRequest::ALLOWED_STATUSES as $st): ?>
                <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>>
                    <?= e($st) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Apply Filter</button>
        <?php if ($statusFilter !== ''): ?>
            <a href="<?= BASE_URL ?>/staff/review_requests.php" class="btn btn-secondary btn-sm">Reset</a>
        <?php endif; ?>
    </form>

    <?php if (empty($requests)): ?>
        <p>No document requests match the selected filter.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Alumnus &amp; Graduate ID</th>
                    <th>Document Type</th>
                    <th>Submitted</th>
                    <th>Clearance Proof</th>
                    <th>Request Status</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($requests as $req): ?>
                    <?php $reqId = (int)$req['request_id']; ?>
                    <tr>
                        <td>#<?= $reqId ?></td>
                        <td>
                            <strong><?= e($req['full_name']) ?></strong><br>
                            <small><code><?= e($req['graduate_identifier'] ?? 'N/A') ?></code></small>
                        </td>
                        <td><?= e($req['requested_document_type']) ?></td>
                        <td><?= e($req['submission_date']) ?></td>
                        <td>
                            <?php if ($req['proof_review_result']): ?>
                                <span class="badge badge-<?= strtolower(str_replace(' ', '-', $req['proof_review_result'])) ?>">
                                    <?= e($req['proof_review_result']) ?>
                                </span>
                            <?php else: ?>
                                <em>Not submitted</em>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge badge-<?= strtolower(str_replace(' ', '-', $req['current_status'])) ?>">
                                <?= e($req['current_status']) ?>
                            </span>
                        </td>
                        <td style="white-space: nowrap;">
                            <a href="<?= BASE_URL ?>/staff/review_proof.php?request_id=<?= $reqId ?>" class="btn btn-secondary btn-sm">Proof</a>
                            <a href="<?= BASE_URL ?>/staff/update_request_status.php?request_id=<?= $reqId ?>" class="btn btn-primary btn-sm">Status</a>
                            <a href="<?= BASE_URL ?>/staff/record_release.php?request_id=<?= $reqId ?>" class="btn btn-gold btn-sm">Release</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
