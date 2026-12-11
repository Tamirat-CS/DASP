<?php
/**
 * Request Academic Document Page
 * Proposal FR-03 (Original Degree Document), FR-04 (Official Transcript)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/classes/User.php';
require_once dirname(__DIR__) . '/classes/DocumentRequest.php';

requireAuth(['Alumnus']);

$pdo = getDbConnection();
$userModel = new User($pdo);
$requestModel = new DocumentRequest($pdo);

$alumni = $userModel->findById((int)currentUserId());
$isMatched = ($alumni['account_status'] === 'Matched' && !empty($alumni['approved_graduate_id']));

$errors = [];
$selectedType = '';
$notes = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$isMatched) {
        $errors[] = 'Only confirmed (matched) alumni may submit document requests.';
    } elseif (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid security token. Please refresh and try again.';
    } else {
        $selectedType = cleanInput($_POST['requested_document_type'] ?? '');
        $notes = cleanInput($_POST['request_notes'] ?? '');

        if (!in_array($selectedType, DocumentRequest::ALLOWED_TYPES, true)) {
            $errors[] = 'Please select a valid document type (Original Degree Document or Official Transcript).';
        }
        if ($notes !== '' && !isValidLength($notes, 1, 1000)) {
            $errors[] = 'Request notes cannot exceed 1000 characters.';
        }

        // Prevent duplicate open request for the same document type
        if (empty($errors)) {
            $currentReqs = $requestModel->getByAlumniId((int)$alumni['user_id']);
            foreach ($currentReqs as $existingReq) {
                if (
                    $existingReq['requested_document_type'] === $selectedType
                    && in_array($existingReq['current_status'], ['Pending', 'Under Review', 'Approved', 'Ready for Collection'], true)
                ) {
                    $errors[] = 'You already have an active "' . $selectedType . '" request (#' . (int)$existingReq['request_id'] . ' - ' . $existingReq['current_status'] . ').';
                    break;
                }
            }
        }

        if (empty($errors)) {
            $newRequestId = $requestModel->create((int)$alumni['user_id'], $selectedType, $notes);
            setFlashMessage(
                'success',
                'Document request #' . $newRequestId . ' (' . $selectedType . ') submitted. Next step: submit required clearance proof once available.'
            );
            header('Location: ' . BASE_URL . '/alumni/dashboard.php');
            exit;
        }
    }
}

$existingRequests = $requestModel->getByAlumniId((int)$alumni['user_id']);

$pageTitle = 'Request Academic Document - DASP';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="page-header">
    <h1>Request Academic Document</h1>
    <p>Submit a request for an Original Degree Document (FR-03) or Official Transcript (FR-04).</p>
</div>

<?php if (!$isMatched): ?>
    <div class="card">
        <div class="alert alert-warning">
            Your account status is currently <strong><?= e($alumni['account_status']) ?></strong>.
            Per Proposal Section 7.5 (FR-03, FR-04), only confirmed alumni whose details match an approved graduate
            record can submit academic document requests.
        </div>
        <a href="<?= BASE_URL ?>/alumni/account_status.php" class="btn btn-secondary">View Account Check Details</a>
    </div>
<?php else: ?>
    <div class="grid-2">
        <div class="card">
            <h2>New Document Request</h2>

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
                    <label for="requested_document_type">Requested Document Type <span class="required">*</span></label>
                    <select id="requested_document_type" name="requested_document_type" class="form-control" required>
                        <option value="">-- Select Document Type --</option>
                        <?php foreach (DocumentRequest::ALLOWED_TYPES as $docType): ?>
                            <option value="<?= e($docType) ?>" <?= $selectedType === $docType ? 'selected' : '' ?>>
                                <?= e($docType) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="request_notes">Purpose / Additional Notes (Optional)</label>
                    <textarea id="request_notes" name="request_notes" rows="4" class="form-control"
                              placeholder="Optional note for the registrar office (e.g., scholarship, employment)..."><?= e($notes) ?></textarea>
                </div>

                <div class="alert alert-info">
                    Confirmed Graduate ID: <strong><?= e($alumni['approved_graduate_id']) ?></strong>.
                    Note: Original degree documents are not delivered online and require staff review of clearance proof.
                </div>

                <button type="submit" class="btn btn-primary">Submit Document Request</button>
            </form>
        </div>

        <div class="card">
            <h2>Your Submitted Requests</h2>
            <?php if (empty($existingRequests)): ?>
                <p>No requests submitted yet.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                        <tr>
                            <th>ID</th>
                            <th>Document</th>
                            <th>Status</th>
                            <th>Submitted</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($existingRequests as $req): ?>
                            <tr>
                                <td>#<?= (int)$req['request_id'] ?></td>
                                <td><?= e($req['requested_document_type']) ?></td>
                                <td>
                                    <span class="badge badge-<?= strtolower(str_replace(' ', '-', $req['current_status'])) ?>">
                                        <?= e($req['current_status']) ?>
                                    </span>
                                </td>
                                <td><?= e($req['submission_date']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
