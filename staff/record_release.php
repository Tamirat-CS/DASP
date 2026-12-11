<?php
/**
 * Record Document Collection or Release (Authorized Registrar Staff)
 * Proposal FR-09, Section 7.3 (Document Release Record), Section 7.4 Step 7
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/activity_log.php';
require_once dirname(__DIR__) . '/classes/DocumentRequest.php';
require_once dirname(__DIR__) . '/classes/DocumentRelease.php';

requireAuth(['Authorized Registrar Staff']);

$pdo = getDbConnection();
$requestModel = new DocumentRequest($pdo);
$releaseModel = new DocumentRelease($pdo);

$allRequests = $requestModel->getAllRequests();
$selectedRequestId = (int)($_GET['request_id'] ?? $_POST['request_id'] ?? 0);
if ($selectedRequestId === 0 && !empty($allRequests)) {
    $selectedRequestId = (int)$allRequests[0]['request_id'];
}

$selectedRequest = $selectedRequestId > 0 ? $requestModel->findById($selectedRequestId) : null;
$existingRelease = $selectedRequestId > 0 ? $releaseModel->findByRequestId($selectedRequestId) : null;

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid security token.';
    } elseif (!$selectedRequest) {
        $errors[] = 'Selected document request not found.';
    } else {
        $releaseStatus = cleanInput($_POST['release_status'] ?? '');
        $releaseNotes = cleanInput($_POST['release_notes'] ?? '');

        if (!in_array($releaseStatus, DocumentRelease::ALLOWED_RELEASE_STATUSES, true)) {
            $errors[] = 'Invalid release status selected.';
        }
        if ($releaseNotes !== '' && !isValidLength($releaseNotes, 1, 255)) {
            $errors[] = 'Release notes must not exceed 255 characters.';
        }

        if (empty($errors)) {
            $pdo->beginTransaction();
            try {
                $staffId = (int)currentUserId();
                $releaseModel->upsertRelease($selectedRequestId, $releaseStatus, $staffId, $releaseNotes);

                $mappedReqStatus = $releaseStatus === 'Collected / Released'
                    ? 'Released'
                    : 'Ready for Collection';
                $requestModel->updateStatus($selectedRequestId, $mappedReqStatus);

                $logMsg = 'Document release recorded: ' . $releaseStatus;
                if ($releaseNotes !== '') {
                    $logMsg .= ' (' . $releaseNotes . ')';
                }
                recordStaffDecision($pdo, $staffId, $selectedRequestId, $logMsg);

                $pdo->commit();
                setFlashMessage(
                    'success',
                    'Release record saved for Request #' . $selectedRequestId . ' (' . $releaseStatus . ').'
                );
                header('Location: ' . BASE_URL . '/staff/record_release.php?request_id=' . $selectedRequestId);
                exit;
            } catch (Throwable $e) {
                $pdo->rollBack();
                error_log('Record release error: ' . $e->getMessage());
                $errors[] = 'Failed to record document release.';
            }
        }
    }
}

$allReleases = $releaseModel->getAllReleases();

$pageTitle = 'Record Document Release - DASP';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="page-header">
    <h1>Record Document Collection or Release</h1>
    <p>Record when an Original Degree Document or Official Transcript is ready for collection or handed over (FR-09).</p>
</div>

<div class="grid-2">
    <div class="card">
        <h2>Record Handover / Collection</h2>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (empty($allRequests)): ?>
            <p>No document requests available.</p>
        <?php else: ?>
            <form method="get" action="" class="form-group">
                <label for="rel_req_select">Select Request</label>
                <select id="rel_req_select" name="request_id" class="form-control" onchange="this.form.submit()">
                    <?php foreach ($allRequests as $req): ?>
                        <option value="<?= (int)$req['request_id'] ?>" <?= (int)$req['request_id'] === $selectedRequestId ? 'selected' : '' ?>>
                            #<?= (int)$req['request_id'] ?> &mdash; <?= e($req['full_name']) ?> (<?= e($req['requested_document_type']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>

            <?php if ($selectedRequest): ?>
                <form method="post" action="?request_id=<?= (int)$selectedRequest['request_id'] ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
                    <input type="hidden" name="request_id" value="<?= (int)$selectedRequest['request_id'] ?>">

                    <div class="form-group">
                        <label for="release_status">Release Status <span class="required">*</span></label>
                        <select id="release_status" name="release_status" class="form-control" required>
                            <?php foreach (DocumentRelease::ALLOWED_RELEASE_STATUSES as $rs): ?>
                                <option value="<?= e($rs) ?>" <?= ($existingRelease['release_status'] ?? '') === $rs ? 'selected' : '' ?>>
                                    <?= e($rs) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="release_notes">Handover / Collection Notes (Optional)</label>
                        <input type="text" id="release_notes" name="release_notes" class="form-control"
                               maxlength="255"
                               value="<?= e($existingRelease['release_notes'] ?? '') ?>"
                               placeholder="e.g., Collected in person with WKU ID / representative authorization.">
                    </div>

                    <button type="submit" class="btn btn-primary"
                            data-confirm="Confirm recording this document release status?">
                        Save Release Record
                    </button>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2>Recorded Document Releases</h2>
        <?php if (empty($allReleases)): ?>
            <p style="color: var(--text-muted);">No document release records recorded yet.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table>
                    <thead>
                    <tr>
                        <th>Req #</th>
                        <th>Alumnus</th>
                        <th>Document</th>
                        <th>Release Status</th>
                        <th>Recorded By &amp; Date</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($allReleases as $rel): ?>
                        <tr>
                            <td>#<?= (int)$rel['request_id'] ?></td>
                            <td><?= e($rel['alumnus_name']) ?></td>
                            <td><?= e($rel['requested_document_type']) ?></td>
                            <td><?= e($rel['release_status']) ?></td>
                            <td>
                                <?= e($rel['authorized_staff_name']) ?><br>
                                <small><?= e($rel['release_date']) ?></small>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
