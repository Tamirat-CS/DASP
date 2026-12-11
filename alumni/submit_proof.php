<?php
/**
 * Alumni Clearance Proof Submission Page — with AI advisory verification
 * Proposal FR-05, Section 7.4 Step 4, Section 7.6 & 7.7
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/verification_ai.php';
require_once dirname(__DIR__) . '/classes/User.php';
require_once dirname(__DIR__) . '/classes/DocumentRequest.php';
require_once dirname(__DIR__) . '/classes/ClearanceProof.php';

requireAuth(['Alumnus']);

$pdo          = getDbConnection();
$userModel    = new User($pdo);
$requestModel = new DocumentRequest($pdo);
$proofModel   = new ClearanceProof($pdo);

$alumniId   = (int)currentUserId();
$alumnus    = $userModel->findById($alumniId) ?? [];
$myRequests = $requestModel->getByAlumniId($alumniId);

$selectedRequestId = (int)($_GET['request_id'] ?? $_POST['request_id'] ?? 0);
if ($selectedRequestId === 0 && !empty($myRequests)) {
    $selectedRequestId = (int)$myRequests[0]['request_id'];
}

$selectedRequest = $selectedRequestId > 0
    ? $requestModel->findByIdForAlumni($selectedRequestId, $alumniId)
    : null;

$PROOF_CATEGORIES = [
    'Cost-Sharing Payment Receipt',
    'University Clearance Form',
    'Library & Dormitory Clearance',
    'Combined Clearance & Cost-Sharing Proof',
    'Other Official Clearance',
];

$errors           = [];
$descriptionInput = $selectedRequest['proof_description'] ?? '';
$categoryInput    = $selectedRequest['proof_category'] ?? '';
$referenceInput   = $selectedRequest['reference_number'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid security token. Please refresh and try again.';
    } elseif (!$selectedRequest) {
        $errors[] = 'Selected document request was not found or does not belong to your account.';
    } elseif (in_array($selectedRequest['current_status'], ['Released', 'Rejected'], true)) {
        $errors[] = 'Clearance proof cannot be modified for a ' . $selectedRequest['current_status'] . ' request.';
    } else {
        $descriptionInput = cleanInput($_POST['proof_description'] ?? '');
        $categoryInput    = cleanInput($_POST['proof_category'] ?? '');
        $referenceInput   = cleanInput($_POST['reference_number'] ?? '');

        if (!isValidLength($descriptionInput, 5, 2000)) {
            $errors[] = 'Please provide a clear description of your clearance proof (5–2000 characters).';
        }
        if (!in_array($categoryInput, $PROOF_CATEGORIES, true)) {
            $errors[] = 'Please select a valid clearance proof category.';
        }

        $savedFileRef = null;
        $origFilename = null;
        $destPath     = null;

        $proofUploadCheck = validateUploadedFile(
            $_FILES['proof_file'] ?? [],
            ClearanceProof::ALLOWED_MIME_TYPES,
            ClearanceProof::MAX_FILE_BYTES,
            'Clearance Proof File',
            false
        );

        if (!$proofUploadCheck['ok']) {
            $errors[] = $proofUploadCheck['error'];
        } elseif ($proofUploadCheck['ext'] !== null) {
            $savedFileRef = storeProtectedUpload(
                $_FILES['proof_file'],
                UPLOAD_PROOF_DIR,
                sprintf('proof_req%d', $selectedRequestId),
                (string)$proofUploadCheck['ext']
            );
            if ($savedFileRef === null) {
                $errors[] = 'Unable to save the uploaded proof file.';
            } else {
                $origFilename = basename((string)$_FILES['proof_file']['name']);
                $destPath     = UPLOAD_PROOF_DIR . DIRECTORY_SEPARATOR . $savedFileRef;
            }
        }

        if (empty($errors)) {
            // Determine file path for AI check (newly uploaded file, existing saved file, or null)
            $analysisPath = $destPath;
            if ($analysisPath === null && !empty($selectedRequest['file_reference'])) {
                $existingPath = UPLOAD_PROOF_DIR . DIRECTORY_SEPARATOR . basename((string)$selectedRequest['file_reference']);
                if (is_file($existingPath)) {
                    $analysisPath = $existingPath;
                }
            }

            $aiResult = analyzeClearanceOrCostSharingProof(
                $pdo,
                $analysisPath,
                $categoryInput,
                $referenceInput,
                $descriptionInput,
                $alumnus,
                $selectedRequestId
            );
            $fileHash = $aiResult['hash'] ?? ($selectedRequest['file_hash'] ?? null);
            $aiReport = json_encode([
                'generated_at'   => date('Y-m-d H:i:s'),
                'proof_analysis' => $aiResult,
                'advisory_note'  => 'AI engine is advisory only. Final verification is by Authorized Registrar Staff.',
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

            $oldFileRef = $selectedRequest['file_reference'] ?? null;
            $proofModel->submitProof(
                $selectedRequestId,
                $descriptionInput,
                $savedFileRef,
                $origFilename,
                $categoryInput,
                $referenceInput !== '' ? $referenceInput : null,
                $fileHash,
                $aiReport
            );

            // Clean up replaced old proof file if a new file was uploaded
            if ($savedFileRef !== null && !empty($oldFileRef) && $oldFileRef !== $savedFileRef) {
                $oldPath = UPLOAD_PROOF_DIR . DIRECTORY_SEPARATOR . basename((string)$oldFileRef);
                if (is_file($oldPath)) {
                    @unlink($oldPath);
                }
            }

            setFlashMessage(
                'success',
                'Clearance proof submitted for Request #' . $selectedRequestId . '. AI pre-check is attached. Authorized Registrar Staff will review it.'
            );
            header('Location: ' . BASE_URL . '/alumni/track_requests.php');
            exit;
        }
    }
}

$pageTitle = 'Submit Clearance Proof - DASP';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="page-header page-header-blue">
    <div class="page-header-icon">&#128196;</div>
    <div>
        <h1>Submit Clearance Proof</h1>
        <p>Upload your clearance documents (cost-sharing payment receipt, university clearance form, library/dormitory clearance) for Authorized Registrar Staff review. AI pre-check is advisory only.</p>
    </div>
</div>

<?php if (empty($myRequests)): ?>
    <div class="card card-empty">
        <div class="card-empty-icon">&#128466;</div>
        <p>You do not have any document requests yet. Please submit a request first.</p>
        <p style="margin-top: 12px;">
            <a href="<?= BASE_URL ?>/alumni/request_document.php" class="btn btn-primary">Request Academic Document</a>
        </p>
    </div>
<?php else: ?>
    <div class="grid-2">
        <div class="card">
            <h2 class="card-title-blue">Clearance Proof Form</h2>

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
                <label for="select_request">Select Your Document Request</label>
                <select id="select_request" name="request_id" class="form-control" onchange="this.form.submit()">
                    <?php foreach ($myRequests as $req): ?>
                        <option value="<?= (int)$req['request_id'] ?>" <?= (int)$req['request_id'] === $selectedRequestId ? 'selected' : '' ?>>
                            #<?= (int)$req['request_id'] ?> &mdash; <?= e($req['requested_document_type']) ?> (<?= e($req['current_status']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>

            <?php if ($selectedRequest): ?>
                <form method="post" action="?request_id=<?= (int)$selectedRequest['request_id'] ?>" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
                    <input type="hidden" name="request_id" value="<?= (int)$selectedRequest['request_id'] ?>">

                    <div class="form-group">
                        <label for="proof_category">Clearance Proof Category <span class="required">*</span></label>
                        <select id="proof_category" name="proof_category" class="form-control" required>
                            <option value="">-- Select Category --</option>
                            <?php foreach ($PROOF_CATEGORIES as $cat): ?>
                                <option value="<?= e($cat) ?>" <?= $categoryInput === $cat ? 'selected' : '' ?>>
                                    <?= e($cat) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="form-hint">Select the type of clearance or cost-sharing receipt you are submitting.</span>
                    </div>

                    <div class="form-group">
                        <label for="reference_number">Receipt / Clearance Reference Number (Optional)</label>
                        <input type="text" id="reference_number" name="reference_number" class="form-control"
                               placeholder="e.g., RCPT-2026-00123 or WKU-CLR-2026-0041"
                               value="<?= e($referenceInput) ?>" maxlength="100">
                        <span class="form-hint">Enter the official receipt or clearance slip reference number if printed on the document.</span>
                    </div>

                    <div class="form-group">
                        <label for="proof_description">Clearance Proof Description <span class="required">*</span></label>
                        <textarea id="proof_description" name="proof_description" rows="4" class="form-control"
                                  placeholder="Describe completed university obligations (e.g., Library cleared, Dormitory cleared, Cost-sharing receipt ref no.)..."
                                  required><?= e($descriptionInput) ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="proof_file">Upload Scanned Clearance Proof (PDF, JPG, PNG &mdash; Max 5 MB)</label>
                        <input type="file" id="proof_file" name="proof_file" class="form-control"
                               accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
                        <?php if (!empty($selectedRequest['original_filename'])): ?>
                            <span class="form-hint">
                                Currently uploaded: <strong><?= e($selectedRequest['original_filename']) ?></strong>
                                (uploading a new file replaces it).
                            </span>
                        <?php endif; ?>
                        <div id="proofPreviewBox" class="upload-preview-box"></div>
                    </div>

                    <div class="alert alert-info ai-notice">
                        <strong>AI Document Pre-Check:</strong> When submitted, our advisory verification engine checks
                        document integrity, SHA-256 duplicate fingerprints, and cross-checks your receipt reference and graduate
                        details against university records. Official approval decisions remain exclusively with Authorized Registrar Staff.
                    </div>

                    <div class="wizard-actions">
                        <button type="submit" class="btn btn-primary">Submit Clearance Proof</button>
                        <a href="<?= BASE_URL ?>/alumni/track_requests.php" class="btn btn-secondary">&larr; Back to Tracking</a>
                    </div>
                </form>
            <?php endif; ?>
        </div>

        <div class="card">
            <h2 class="card-title-blue">Selected Request Summary</h2>
            <?php if ($selectedRequest): ?>
                <ul class="info-list">
                    <li><strong>Request ID:</strong> #<?= (int)$selectedRequest['request_id'] ?></li>
                    <li><strong>Document Type:</strong> <?= e($selectedRequest['requested_document_type']) ?></li>
                    <li><strong>Submitted On:</strong> <?= e($selectedRequest['submission_date']) ?></li>
                    <li>
                        <strong>Request Status:</strong>
                        <span class="badge badge-<?= strtolower(str_replace([' ', '/'], ['-', '-'], $selectedRequest['current_status'])) ?>">
                            <?= e($selectedRequest['current_status']) ?>
                        </span>
                    </li>
                    <li>
                        <strong>Proof Review Result:</strong>
                        <?= !empty($selectedRequest['review_result']) ? e($selectedRequest['review_result']) : 'Not submitted yet' ?>
                    </li>
                    <?php if (!empty($selectedRequest['proof_category'])): ?>
                        <li><strong>Proof Category:</strong> <?= e($selectedRequest['proof_category']) ?></li>
                    <?php endif; ?>
                    <?php if (!empty($selectedRequest['reference_number'])): ?>
                        <li><strong>Reference No.:</strong> <code><?= e($selectedRequest['reference_number']) ?></code></li>
                    <?php endif; ?>
                </ul>

                <?php
                $existingProof = $proofModel->findByRequestId($selectedRequestId);
                if ($existingProof && !empty($existingProof['ai_analysis_report'])):
                    $aiData = @json_decode($existingProof['ai_analysis_report'], true);
                ?>
                    <hr style="margin:16px 0; border-color:#e0e8f0;">
                    <h3 style="font-size:.95rem;color:#14365d;margin:0 0 10px;">AI Document Pre-Check Report</h3>
                    <?php renderAiReportBadges($aiData['proof_analysis'] ?? $aiData); ?>
                    <p style="font-size:0.75rem;color:#64748b;margin-top:8px;">
                        Generated: <?= e((string)($aiData['generated_at'] ?? '—')) ?> &bull; Advisory only.
                    </p>
                <?php endif; ?>
            <?php else: ?>
                <p style="color: var(--text-muted);">No request selected.</p>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
