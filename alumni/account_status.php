<?php
/**
 * Approved Account Checking Result & Verified Profile Page
 * Proposal FR-02 & Section 7.4 Step 2
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/verification_ai.php';
require_once dirname(__DIR__) . '/classes/User.php';

requireAuth(['Alumnus']);

$pdo = getDbConnection();
$userModel = new User($pdo);
$alumni = $userModel->findById((int)currentUserId());

// Allow alumnus to securely view their own uploaded photo or National ID PDF
if (isset($_GET['view_doc'])) {
    $doc = (string)$_GET['view_doc'];
    if ($doc === 'photo' && !empty($alumni['photo_reference'])) {
        streamProtectedFile(UPLOAD_PROFILE_DIR, (string)$alumni['photo_reference'], 'alumni_photo');
    } elseif ($doc === 'national_id' && !empty($alumni['national_id_pdf'])) {
        streamProtectedFile(UPLOAD_PROFILE_DIR, (string)$alumni['national_id_pdf'], 'national_id.pdf');
    }
    http_response_code(404);
    exit('Document not available.');
}

$isMatched = ($alumni['account_status'] === 'Matched' && !empty($alumni['approved_graduate_id']));

$pageTitle = 'Account Verification Result - DASP';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="page-header">
    <h1>Approved Graduate Record &amp; Profile Verification</h1>
    <p>Detailed verification status of your submitted identity, academic profile, and graduate record check (FR-02).</p>
</div>

<div class="grid-2">
    <div class="card">
        <h2>Submitted Alumni Profile &amp; Identity</h2>

        <div class="profile-header-box">
            <div class="profile-avatar">
                <?php if (!empty($alumni['photo_reference'])): ?>
                    <img src="?view_doc=photo" alt="Alumnus Photo">
                <?php else: ?>
                    <span><?= e(strtoupper(substr($alumni['full_name'], 0, 2))) ?></span>
                <?php endif; ?>
            </div>
            <div>
                <h3 style="margin-bottom: 4px;"><?= e($alumni['full_name']) ?></h3>
                <span class="badge badge-<?= strtolower(str_replace(' ', '-', $alumni['account_status'])) ?>">
                    <?= e($alumni['account_status']) ?>
                </span>
            </div>
        </div>

        <ul class="info-list">
            <li><strong>Gender / Nationality:</strong> <?= e($alumni['gender'] ?? 'N/A') ?> &bull; <?= e($alumni['nationality'] ?? 'N/A') ?></li>
            <li><strong>National ID Number:</strong> <code><?= e($alumni['national_id_number'] ?? 'Not provided') ?></code></li>
            <li>
                <strong>National ID PDF:</strong>
                <?php if (!empty($alumni['national_id_pdf'])): ?>
                    <a href="?view_doc=national_id" target="_blank" class="btn btn-secondary btn-sm">View Uploaded National ID (PDF)</a>
                <?php else: ?>
                    <em>Not uploaded</em>
                <?php endif; ?>
            </li>
            <li><strong>Submitted Graduate ID:</strong> <code><?= e($alumni['graduate_identifier'] ?? 'Not provided') ?></code></li>
            <li><strong>Department &amp; Program:</strong> <?= e($alumni['department'] ?? 'N/A') ?> &mdash; <?= e($alumni['program_details'] ?? 'Not provided') ?> (<?= e($alumni['study_mode'] ?? 'Regular') ?>)</li>
            <li><strong>Graduation Year &amp; CGPA:</strong> <?= e((string)($alumni['graduation_year'] ?? 'N/A')) ?> &bull; CGPA: <strong><?= $alumni['cgpa'] !== null ? e(number_format((float)$alumni['cgpa'], 2)) : 'N/A' ?></strong></li>
            <li><strong>Email &amp; Phone:</strong> <?= e($alumni['email']) ?> &bull; <?= e($alumni['phone'] ?? 'Not provided') ?></li>
            <li><strong>Address:</strong> <?= e($alumni['contact_address'] ?? 'Not provided') ?></li>
            <li>
                <strong>Disability:</strong> <?= e($alumni['has_disability'] ?? 'No') ?>
                <?php if (($alumni['has_disability'] ?? 'No') === 'Yes' && !empty($alumni['disability_description'])): ?>
                    <br><small style="color: var(--text-muted);">Details: <?= e($alumni['disability_description']) ?></small>
                <?php endif; ?>
            </li>
        </ul>
    </div>

    <div class="card">
        <h2>Approved Graduate Record Reference</h2>
        <?php if ($isMatched): ?>
            <div class="alert alert-success">
                Your account is <strong>Matched</strong> to an approved graduate record. You are eligible to submit
                requests for an Original Degree Document or Official Transcript.
            </div>
            <ul class="info-list">
                <li><strong>Approved Graduate Identifier:</strong> <code><?= e($alumni['approved_graduate_id']) ?></code></li>
                <li><strong>Program:</strong> <?= e($alumni['matched_program']) ?> (<?= e($alumni['matched_study_mode']) ?>)</li>
                <li><strong>Department:</strong> <?= e($alumni['matched_department']) ?></li>
                <li><strong>Graduation Year:</strong> <?= e((string)$alumni['matched_year']) ?></li>
                <li><strong>Official Reference CGPA:</strong> <?= $alumni['matched_cgpa'] !== null ? e(number_format((float)$alumni['matched_cgpa'], 2)) : 'N/A' ?></li>
                <li><strong>GCR Reference:</strong> <?= e($alumni['gcr_reference']) ?></li>
                <li><strong>Record Source:</strong> <?= e($alumni['record_source']) ?></li>
            </ul>
            <p style="margin-top: 16px;">
                <a href="<?= BASE_URL ?>/alumni/request_document.php" class="btn btn-primary">Request Academic Document</a>
            </p>
        <?php else: ?>
            <div class="alert alert-warning">
                Your account could not yet be automatically matched to an unclaimed approved graduate record.
                Authorized Registrar Staff will inspect your profile, National ID PDF, photo, and academic details
                to verify and link your record manually.
            </div>
            <p>
                Please ensure your full name, graduate identifier, CGPA, and graduation year match official university
                records. Check back here after registrar staff review.
            </p>
        <?php endif; ?>

        <?php
        $aiRegData = !empty($alumni['ai_verification_report'])
            ? @json_decode((string)$alumni['ai_verification_report'], true)
            : null;
        if (is_array($aiRegData)):
        ?>
            <hr style="margin:18px 0;border-color:#e2e8f0;">
            <div style="background:#f8fafc;border:1px solid #dbe2ea;border-radius:8px;padding:14px 16px;">
                <h3 style="font-size:1rem;color:#14365d;margin:0 0 6px;">AI Document &amp; Database Pre-Check</h3>
                <p style="font-size:.8rem;color:#64748b;margin-bottom:12px;">
                    Advisory signal comparing your National ID PDF, 3x4 photo, and CGPA with graduate records. Final decisions remain with Authorized Registrar Staff.
                </p>

                <?php if (!empty($aiRegData['national_id_pdf_analysis'])): ?>
                    <p style="font-size:.82rem;font-weight:700;color:#14365d;margin:0 0 5px;">National ID PDF Pre-Check</p>
                    <?php renderAiReportBadges($aiRegData['national_id_pdf_analysis']); ?>
                <?php endif; ?>

                <?php if (!empty($aiRegData['photo_analysis'])): ?>
                    <p style="font-size:.82rem;font-weight:700;color:#14365d;margin:12px 0 5px;">3x4 Photograph Pre-Check</p>
                    <?php renderAiReportBadges($aiRegData['photo_analysis']); ?>
                <?php endif; ?>

                <?php if (!empty($aiRegData['academic_db_match'])): ?>
                    <p style="font-size:.82rem;font-weight:700;color:#14365d;margin:12px 0 5px;">Academic &amp; CGPA Database Cross-Check</p>
                    <?php renderAiReportBadges($aiRegData['academic_db_match']); ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
