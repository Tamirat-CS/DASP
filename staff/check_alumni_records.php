<?php
/**
 * Check Alumni Details Against Approved Graduate Records
 * Proposal FR-02 & Section 7.4 Step 2 ("staff review unmatched records")
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/verification_ai.php';
require_once dirname(__DIR__) . '/classes/User.php';
require_once dirname(__DIR__) . '/classes/GraduateRecord.php';

requireAuth(['Authorized Registrar Staff']);

$pdo = getDbConnection();
$userModel = new User($pdo);
$gradModel = new GraduateRecord($pdo);

// Securely stream alumni profile photo or National ID PDF ONLY to Authorized Registrar Staff
if (isset($_GET['view_doc'], $_GET['user_id'])) {
    $targetId = (int)$_GET['user_id'];
    $targetUser = $userModel->findById($targetId);
    $doc = (string)$_GET['view_doc'];

    if ($targetUser && $targetUser['role'] === 'Alumnus') {
        if ($doc === 'photo' && !empty($targetUser['photo_reference'])) {
            streamProtectedFile(UPLOAD_PROFILE_DIR, (string)$targetUser['photo_reference'], 'alumnus_' . $targetId . '_photo');
        } elseif ($doc === 'national_id' && !empty($targetUser['national_id_pdf'])) {
            streamProtectedFile(UPLOAD_PROFILE_DIR, (string)$targetUser['national_id_pdf'], 'alumnus_' . $targetId . '_national_id.pdf');
        }
    }
    http_response_code(404);
    exit('Alumnus identity file not available.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlashMessage('error', 'Invalid security token.');
        header('Location: ' . BASE_URL . '/staff/check_alumni_records.php');
        exit;
    }

    $alumnusUserId = (int)($_POST['user_id'] ?? 0);
    $approvedGraduateId = cleanInput($_POST['approved_graduate_id'] ?? '');

    if ($alumnusUserId <= 0 || $approvedGraduateId === '') {
        setFlashMessage('error', 'Please select an approved graduate record to link.');
    } else {
        $record = $gradModel->findById($approvedGraduateId);
        if (!$record) {
            setFlashMessage('error', 'Selected approved graduate record does not exist.');
        } elseif (!empty($record['linked_user_id']) && (int)$record['linked_user_id'] !== $alumnusUserId) {
            setFlashMessage('error', 'That approved graduate record is already linked to another user account.');
        } else {
            $userModel->linkToApprovedRecord($alumnusUserId, $approvedGraduateId);
            setFlashMessage('success', 'Alumnus account successfully verified and linked to ' . $approvedGraduateId . '.');
        }
    }

    header('Location: ' . BASE_URL . '/staff/check_alumni_records.php?inspect_id=' . $alumnusUserId);
    exit;
}

$inspectId = (int)($_GET['inspect_id'] ?? 0);
$inspectedAlumnus = $inspectId > 0 ? $userModel->findById($inspectId) : null;
if ($inspectedAlumnus && $inspectedAlumnus['role'] !== 'Alumnus') {
    $inspectedAlumnus = null;
}

$searchQuery = cleanInput($_GET['q'] ?? '');
$statusFilter = cleanInput($_GET['status'] ?? '');
if (!in_array($statusFilter, ['Matched', 'Unmatched', 'Suspended'], true)) {
    $statusFilter = '';
}

$alumniList = $userModel->getAllAlumniWithRecords();
if ($searchQuery !== '' || $statusFilter !== '') {
    $alumniList = array_values(array_filter($alumniList, static function (array $row) use ($searchQuery, $statusFilter): bool {
        if ($statusFilter !== '' && ($row['account_status'] ?? '') !== $statusFilter) {
            return false;
        }
        if ($searchQuery !== '') {
            $haystack = strtolower(
                ($row['full_name'] ?? '') . ' ' .
                ($row['graduate_identifier'] ?? '') . ' ' .
                ($row['national_id_number'] ?? '') . ' ' .
                ($row['department'] ?? '') . ' ' .
                ($row['email'] ?? '')
            );
            if (strpos($haystack, strtolower($searchQuery)) === false) {
                return false;
            }
        }
        return true;
    }));
}

$candidateOfficialRecord = null;
if ($inspectedAlumnus) {
    if (!empty($inspectedAlumnus['approved_graduate_id'])) {
        $candidateOfficialRecord = $gradModel->findById((string)$inspectedAlumnus['approved_graduate_id']);
    } elseif (!empty($inspectedAlumnus['graduate_identifier'])) {
        $candidateOfficialRecord = $gradModel->findById((string)$inspectedAlumnus['graduate_identifier']);
    }
}

$unclaimedRecords = $gradModel->getUnclaimedRecords();
$allApprovedRecords = $gradModel->getAllRecords();

$pageTitle = 'Check Alumni Records - DASP';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="page-header">
    <h1>Check Alumni Against Approved Graduate Records</h1>
    <p>Inspect full alumnus identity documents (National ID PDF, photo, CGPA, disability, contact) and verify against approved graduate records (FR-02).</p>
</div>

<?php if ($inspectedAlumnus): ?>
    <div class="card" style="border-left: 4px solid var(--wku-gold);">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 14px;">
            <h2 style="margin-bottom: 0;">Detailed Alumnus Inspection: <?= e($inspectedAlumnus['full_name']) ?></h2>
            <a href="<?= BASE_URL ?>/staff/check_alumni_records.php" class="btn btn-secondary btn-sm">Close Inspection</a>
        </div>

        <div class="grid-2">
            <div>
                <div class="profile-header-box">
                    <div class="profile-avatar">
                        <?php if (!empty($inspectedAlumnus['photo_reference'])): ?>
                            <img src="?view_doc=photo&user_id=<?= (int)$inspectedAlumnus['user_id'] ?>" alt="Alumnus Photo">
                        <?php else: ?>
                            <span><?= e(strtoupper(substr($inspectedAlumnus['full_name'], 0, 2))) ?></span>
                        <?php endif; ?>
                    </div>
                    <div>
                        <p><strong>Graduate ID:</strong> <code><?= e($inspectedAlumnus['graduate_identifier'] ?? 'N/A') ?></code></p>
                        <p><strong>Status:</strong>
                            <span class="badge badge-<?= strtolower(str_replace(' ', '-', $inspectedAlumnus['account_status'])) ?>">
                                <?= e($inspectedAlumnus['account_status']) ?>
                            </span>
                        </p>
                    </div>
                </div>

                <ul class="info-list">
                    <li><strong>Gender / Nationality:</strong> <?= e($inspectedAlumnus['gender'] ?? 'N/A') ?> &bull; <?= e($inspectedAlumnus['nationality'] ?? 'N/A') ?></li>
                    <li><strong>National ID Number:</strong> <code><?= e($inspectedAlumnus['national_id_number'] ?? 'N/A') ?></code></li>
                    <li>
                        <strong>National ID PDF:</strong>
                        <?php if (!empty($inspectedAlumnus['national_id_pdf'])): ?>
                            <a href="?view_doc=national_id&user_id=<?= (int)$inspectedAlumnus['user_id'] ?>" target="_blank" class="btn btn-primary btn-sm">
                                Open National ID PDF
                            </a>
                            <div class="inline-preview-wrap">
                                <iframe src="?view_doc=national_id&user_id=<?= (int)$inspectedAlumnus['user_id'] ?>"
                                        class="inline-doc-frame" title="National ID PDF Preview"></iframe>
                            </div>
                        <?php else: ?>
                            <em>No PDF uploaded</em>
                        <?php endif; ?>
                    </li>
                    <li><strong>Phone / Email:</strong> <?= e($inspectedAlumnus['phone'] ?? 'N/A') ?> &bull; <?= e($inspectedAlumnus['email']) ?></li>
                    <li><strong>Address:</strong> <?= e($inspectedAlumnus['contact_address'] ?? 'N/A') ?></li>
                    <li>
                        <strong>Disability:</strong> <?= e($inspectedAlumnus['has_disability'] ?? 'No') ?>
                        <?php if (($inspectedAlumnus['has_disability'] ?? 'No') === 'Yes' && !empty($inspectedAlumnus['disability_description'])): ?>
                            &mdash; <?= e($inspectedAlumnus['disability_description']) ?>
                        <?php endif; ?>
                    </li>
                </ul>
            </div>

            <div>
                <h3>Academic Information &amp; Side-by-Side DB Comparison</h3>
                <?php if ($candidateOfficialRecord): ?>
                    <div class="table-responsive" style="margin-bottom: 14px;">
                        <table class="compare-table">
                            <thead>
                            <tr>
                                <th>Field</th>
                                <th>Alumnus Submitted</th>
                                <th>Official Record (<code><?= e($candidateOfficialRecord['approved_graduate_id']) ?></code>)</th>
                                <th>Match</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php
                            $subCgpa = $inspectedAlumnus['cgpa'] !== null ? number_format((float)$inspectedAlumnus['cgpa'], 2) : 'N/A';
                            $offCgpa = $candidateOfficialRecord['cgpa'] !== null ? number_format((float)$candidateOfficialRecord['cgpa'], 2) : 'N/A';
                            $compareRows = [
                                [
                                    'Full Name',
                                    (string)$inspectedAlumnus['full_name'],
                                    (string)$candidateOfficialRecord['full_name'],
                                    strcasecmp(trim((string)$inspectedAlumnus['full_name']), trim((string)$candidateOfficialRecord['full_name'])) === 0,
                                ],
                                [
                                    'Graduate ID',
                                    (string)($inspectedAlumnus['graduate_identifier'] ?? 'N/A'),
                                    (string)$candidateOfficialRecord['approved_graduate_id'],
                                    strcasecmp(trim((string)($inspectedAlumnus['graduate_identifier'] ?? '')), trim((string)$candidateOfficialRecord['approved_graduate_id'])) === 0,
                                ],
                                [
                                    'Department',
                                    (string)($inspectedAlumnus['department'] ?? 'N/A'),
                                    (string)$candidateOfficialRecord['department'],
                                    stripos((string)$candidateOfficialRecord['department'], (string)($inspectedAlumnus['department'] ?? '')) !== false,
                                ],
                                [
                                    'Program & Mode',
                                    ($inspectedAlumnus['program_details'] ?? 'N/A') . ' (' . ($inspectedAlumnus['study_mode'] ?? 'Regular') . ')',
                                    $candidateOfficialRecord['program_name'] . ' (' . $candidateOfficialRecord['study_mode'] . ')',
                                    strcasecmp((string)($inspectedAlumnus['study_mode'] ?? ''), (string)$candidateOfficialRecord['study_mode']) === 0
                                        && stripos((string)$candidateOfficialRecord['program_name'], (string)($inspectedAlumnus['program_details'] ?? '')) !== false,
                                ],
                                [
                                    'Graduation Year',
                                    (string)($inspectedAlumnus['graduation_year'] ?? 'N/A'),
                                    (string)$candidateOfficialRecord['graduation_year'],
                                    (int)($inspectedAlumnus['graduation_year'] ?? 0) === (int)$candidateOfficialRecord['graduation_year'],
                                ],
                                [
                                    'CGPA',
                                    $subCgpa,
                                    $offCgpa,
                                    $subCgpa !== 'N/A' && $offCgpa !== 'N/A' && abs((float)$subCgpa - (float)$offCgpa) <= 0.01,
                                ],
                            ];
                            foreach ($compareRows as [$label, $subVal, $offVal, $isEq]):
                            ?>
                                <tr>
                                    <td><strong><?= e($label) ?></strong></td>
                                    <td><?= e($subVal) ?></td>
                                    <td><?= e($offVal) ?></td>
                                    <td>
                                        <span class="badge <?= $isEq ? 'badge-verified' : 'badge-rejected' ?>">
                                            <?= $isEq ? 'Match' : 'Differs' ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <ul class="info-list" style="margin-bottom: 14px;">
                        <li><strong>Department:</strong> <?= e($inspectedAlumnus['department'] ?? 'N/A') ?></li>
                        <li><strong>Program &amp; Study Mode:</strong> <?= e($inspectedAlumnus['program_details'] ?? 'N/A') ?> (<?= e($inspectedAlumnus['study_mode'] ?? 'Regular') ?>)</li>
                        <li><strong>Graduation Year:</strong> <?= e((string)($inspectedAlumnus['graduation_year'] ?? 'N/A')) ?></li>
                        <li><strong>Submitted CGPA:</strong> <strong><?= $inspectedAlumnus['cgpa'] !== null ? e(number_format((float)$inspectedAlumnus['cgpa'], 2)) : 'N/A' ?></strong></li>
                        <li><strong>Candidate Official Record:</strong> <em>No matching Approved Graduate Record found by ID</em></li>
                    </ul>
                <?php endif; ?>

                <?php if ($inspectedAlumnus['account_status'] === 'Unmatched' && !empty($unclaimedRecords)): ?>
                    <form method="post" action="">
                        <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
                        <input type="hidden" name="user_id" value="<?= (int)$inspectedAlumnus['user_id'] ?>">
                        <div class="form-group">
                            <label for="inspect_match_id">Link to Approved Graduate Record</label>
                            <select id="inspect_match_id" name="approved_graduate_id" class="form-control" required>
                                <option value="">-- Select Approved Record --</option>
                                <?php foreach ($unclaimedRecords as $rec): ?>
                                    <option value="<?= e($rec['approved_graduate_id']) ?>">
                                        <?= e($rec['approved_graduate_id']) ?> &mdash; <?= e($rec['full_name']) ?> (CGPA: <?= e((string)$rec['cgpa']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary"
                                data-confirm="Confirm verifying this alumnus and linking the selected approved graduate record?">
                            Verify &amp; Match Account
                        </button>
                    </form>
                <?php endif; ?>

                <?php
                // ── AI Verification Report Panel ─────────────────────────────
                if (!empty($inspectedAlumnus['ai_verification_report'])):
                    $aiRaw = @json_decode($inspectedAlumnus['ai_verification_report'], true);
                ?>
                    <hr style="margin:18px 0;border-color:#e0e8f0;">
                    <div style="background:#f4f8ff;border-radius:10px;padding:16px 18px;">
                        <h4 style="color:#14365d;margin:0 0 12px;font-size:.93rem;">
                            &#129302; AI Document Pre-Check Report
                            <span style="font-weight:400;font-size:.78rem;color:#888;">
                                &mdash; Advisory only. All decisions by Authorized Registrar Staff.
                            </span>
                        </h4>

                        <?php if (!empty($aiRaw['national_id_pdf_analysis'])): ?>
                            <p style="font-size:.8rem;font-weight:700;color:#14365d;margin:0 0 5px;">&#128196; National ID PDF Analysis</p>
                            <?php renderAiReportBadges($aiRaw['national_id_pdf_analysis']); ?>
                        <?php endif; ?>

                        <?php if (!empty($aiRaw['photo_analysis'])): ?>
                            <p style="font-size:.8rem;font-weight:700;color:#14365d;margin:12px 0 5px;">&#128247; Photo (3x4) Analysis</p>
                            <?php renderAiReportBadges($aiRaw['photo_analysis']); ?>
                        <?php endif; ?>

                        <?php if (!empty($aiRaw['academic_db_match'])): ?>
                            <p style="font-size:.8rem;font-weight:700;color:#14365d;margin:12px 0 5px;">&#127979; Academic & Database Match</p>
                            <?php renderAiReportBadges($aiRaw['academic_db_match']); ?>
                        <?php endif; ?>

                        <p style="font-size:.72rem;color:#888;margin-top:10px;">
                            Generated: <?= e($aiRaw['generated_at'] ?? '—') ?>
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:14px;">
        <h2 style="margin-bottom:0;">Registered Alumni Accounts (<?= count($alumniList) ?>)</h2>
    </div>
    <form method="get" action="" class="filter-bar">
        <input type="text" name="q" class="form-control" style="max-width:290px;"
               placeholder="Search name, Graduate ID, NID, dept..."
               value="<?= e($searchQuery) ?>">
        <select name="status" class="form-control" style="max-width:180px;">
            <option value="">All Statuses</option>
            <?php foreach (['Unmatched', 'Matched', 'Suspended'] as $stOpt): ?>
                <option value="<?= e($stOpt) ?>" <?= $statusFilter === $stOpt ? 'selected' : '' ?>><?= e($stOpt) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Search / Filter</button>
        <?php if ($searchQuery !== '' || $statusFilter !== ''): ?>
            <a href="<?= BASE_URL ?>/staff/check_alumni_records.php" class="btn btn-secondary btn-sm">Reset</a>
        <?php endif; ?>
    </form>
    <?php if (empty($alumniList)): ?>
        <p style="color:var(--text-muted);">No alumni accounts match your current search or status filter.</p>
    <?php else: ?>
    <div class="table-responsive">
        <table>
            <thead>
            <tr>
                <th>Alumnus &amp; Identity</th>
                <th>Academic Details &amp; CGPA</th>
                <th>Contact &amp; Disability</th>
                <th>Status</th>
                <th>Staff Verification Action</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($alumniList as $alumnus): ?>
                <tr>
                    <td>
                        <strong><?= e($alumnus['full_name']) ?></strong><br>
                        <small>NID: <code><?= e($alumnus['national_id_number'] ?? 'N/A') ?></code></small><br>
                        <small><?= e($alumnus['nationality'] ?? 'N/A') ?></small>
                    </td>
                    <td>
                        ID: <code><?= e($alumnus['graduate_identifier'] ?? 'N/A') ?></code><br>
                        <?= e($alumnus['program_details'] ?? 'N/A') ?> (<?= e($alumnus['study_mode'] ?? 'Regular') ?>, <?= e((string)($alumnus['graduation_year'] ?? '-')) ?>)<br>
                        <small>CGPA: <strong><?= $alumnus['cgpa'] !== null ? e(number_format((float)$alumnus['cgpa'], 2)) : 'N/A' ?></strong></small>
                    </td>
                    <td>
                        <?= e($alumnus['phone'] ?? 'N/A') ?><br>
                        <small><?= e($alumnus['email']) ?></small><br>
                        <small>Disability: <?= e($alumnus['has_disability'] ?? 'No') ?></small>
                    </td>
                    <td>
                        <span class="badge badge-<?= strtolower(str_replace(' ', '-', $alumnus['account_status'])) ?>">
                            <?= e($alumnus['account_status']) ?>
                        </span>
                        <?php $aiSum = getAiVerificationSummary($alumnus['ai_verification_report'] ?? null); ?>
                        <?php if ($aiSum): ?>
                            <br><span class="badge badge-<?= e($aiSum['badge_class']) ?>" style="margin-top:4px;font-size:.72rem;">
                                <?= e($aiSum['label']) ?>
                            </span>
                        <?php endif; ?>
                        <?php if ($alumnus['approved_graduate_id']): ?>
                            <br><small><code><?= e($alumnus['approved_graduate_id']) ?></code></small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="?inspect_id=<?= (int)$alumnus['user_id'] ?>" class="btn btn-secondary btn-sm">Inspect Profile</a>
                        <?php if ($alumnus['account_status'] === 'Unmatched' && !empty($unclaimedRecords)): ?>
                            <form method="post" action="" style="display: flex; gap: 6px; flex-wrap: wrap; align-items: center; margin-top: 6px;">
                                <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
                                <input type="hidden" name="user_id" value="<?= (int)$alumnus['user_id'] ?>">
                                <select name="approved_graduate_id" class="form-control" style="max-width: 190px;" required>
                                    <option value="">-- Match Record --</option>
                                    <?php foreach ($unclaimedRecords as $rec): ?>
                                        <option value="<?= e($rec['approved_graduate_id']) ?>">
                                            <?= e($rec['approved_graduate_id']) ?> - <?= e($rec['full_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-primary btn-sm"
                                        data-confirm="Confirm linking this alumnus account to the selected approved graduate record?">
                                    Match
                                </button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<div class="card">
    <h2>Approved Graduate Record Reference List</h2>
    <div class="table-responsive">
        <table>
            <thead>
            <tr>
                <th>Approved Graduate ID</th>
                <th>Full Name</th>
                <th>Program Information</th>
                <th>CGPA</th>
                <th>GCR Reference</th>
                <th>Record Source</th>
                <th>Linked Account</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($allApprovedRecords as $rec): ?>
                <tr>
                    <td><code><?= e($rec['approved_graduate_id']) ?></code></td>
                    <td><?= e($rec['full_name']) ?></td>
                    <td><?= e($rec['program_name']) ?> (<?= e($rec['study_mode']) ?>, <?= e((string)$rec['graduation_year']) ?>)</td>
                    <td><?= $rec['cgpa'] !== null ? e(number_format((float)$rec['cgpa'], 2)) : 'N/A' ?></td>
                    <td><?= e($rec['gcr_reference']) ?></td>
                    <td><?= e($rec['record_source']) ?></td>
                    <td><?= $rec['linked_account_name'] ? e($rec['linked_account_name']) : '<em>Unclaimed</em>' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
