<?php
/**
 * Unit Tests (Proposal Section 6.5)
 * Checks validation functions, password hashing, and model domain rules.
 * Run: C:\xampp\php\php.exe tests/unit/UnitTests.php
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/validation.php';
require_once dirname(__DIR__, 2) . '/includes/verification_ai.php';
require_once dirname(__DIR__, 2) . '/classes/DocumentRequest.php';
require_once dirname(__DIR__, 2) . '/classes/ClearanceProof.php';
require_once dirname(__DIR__, 2) . '/classes/AlumniStatus.php';
require_once dirname(__DIR__, 2) . '/classes/AlumniEngagement.php';

$passed = 0;
$failed = 0;

function assertTrue(bool $cond, string $name): void
{
    global $passed, $failed;
    if ($cond) {
        echo "[PASS] $name\n";
        $passed++;
    } else {
        echo "[FAIL] $name\n";
        $failed++;
    }
}

// 1. Validation helpers
assertTrue(isValidEmail('abebe@alumni.wku.edu.et'), 'Valid email accepted');
assertTrue(!isValidEmail('invalid-email'), 'Invalid email rejected');
assertTrue(isValidUsername('abebe.bikila'), 'Valid username accepted');
assertTrue(!isValidUsername('ab'), 'Short username rejected');
assertTrue(isStrongPassword('Dasp@2026'), 'Strong password accepted');
assertTrue(!isStrongPassword('onlyletters'), 'Weak password without digits rejected');
assertTrue(isValidGraduationYear('2023'), 'Valid graduation year accepted');
assertTrue(!isValidGraduationYear('1990'), 'Out-of-range graduation year rejected');
assertTrue(isValidPhone('+251911223344'), 'Valid Ethiopian phone accepted');
assertTrue(!isValidPhone('abc123'), 'Invalid phone rejected');
assertTrue(isValidNationalId('ETH-NID-1002458901'), 'Valid National ID accepted');
assertTrue(!isValidNationalId('12'), 'Too-short National ID rejected');
assertTrue(isValidCgpa('3.74'), 'Valid CGPA accepted');
assertTrue(!isValidCgpa('4.50'), 'CGPA above 4.00 rejected');
assertTrue(isValidFullName('Mulugeta Tesfaye'), 'Valid full name accepted');
assertTrue(!isValidFullName('Mulugeta 123'), 'Full name with digits rejected');
assertTrue(!isValidFullName('Abebe'), 'Single-word full name rejected');
assertTrue(isValidGraduateId('WKU/CS/1004/16'), 'Valid Graduate ID accepted');
assertTrue(!isValidGraduateId('WKU CS!@#'), 'Invalid Graduate ID characters rejected');
assertTrue(e('<script>') === '&lt;script&gt;', 'HTML escaping sanitizes script tags');

// Fake PDF disguised as application/pdf header or corrupt text rejected by signature check
$fakePdf = tempnam(sys_get_temp_dir(), 'dasp_fake_pdf_');
file_put_contents($fakePdf, 'NOT_A_REAL_PDF_CONTENT_JUST_PLAIN_TEXT_OVER_64_BYTES_PADDING_TO_TEST_MAGIC_CHECK');
$fakePdfRes = validateUploadedFile(
    ['error' => UPLOAD_ERR_OK, 'size' => filesize($fakePdf), 'tmp_name' => $fakePdf, 'name' => 'fake.pdf'],
    ['application/pdf' => 'pdf'],
    5 * 1024 * 1024,
    'Test PDF'
);
@unlink($fakePdf);
assertTrue(!$fakePdfRes['ok'], 'Disguised non-PDF file rejected by upload signature validator');

// 2. Password hashing
$hash = password_hash('Dasp@2026', PASSWORD_DEFAULT);
assertTrue(password_verify('Dasp@2026', $hash), 'Password hash verifies correctly');

// 3. Domain constants alignment with Proposal Sections 7.3 & 7.5
assertTrue(
    DocumentRequest::ALLOWED_TYPES === ['Original Degree Document', 'Official Transcript'],
    'Document types match FR-03 and FR-04'
);
assertTrue(
    count(AlumniStatus::ALLOWED_CATEGORIES) === 5,
    'All 5 alumni status categories present (FR-10)'
);
assertTrue(
    in_array('Mentorship', AlumniEngagement::ALLOWED_CONTRIBUTIONS, true)
    && in_array('Talks', AlumniEngagement::ALLOWED_CONTRIBUTIONS, true),
    'Engagement contributions match FR-12'
);

// 4. Invalid argument rejection on models
$pdo = getDbConnection();
$reqModel = new DocumentRequest($pdo);
$threw = false;
try {
    $reqModel->create(1, 'Unauthorized Certificate');
} catch (InvalidArgumentException $ex) {
    $threw = true;
}
assertTrue($threw, 'DocumentRequest rejects invalid document types');

$statusModel = new AlumniStatus($pdo);
$threwStatus = false;
try {
    $statusModel->upsertStatus(1, 'Invalid Category');
} catch (InvalidArgumentException $ex) {
    $threwStatus = true;
}
assertTrue($threwStatus, 'AlumniStatus rejects invalid status category');

// 5. AI Advisory Document & Database Verification Engine
$aiMatch = analyzeAcademicAndDatabaseMatch($pdo, [
    'graduate_identifier' => 'WKU/CS/1004/16',
    'full_name'           => 'Mulugeta Tesfaye',
    'department'          => 'Computer Science',
    'study_mode'          => 'Regular',
    'graduation_year'     => '2024',
    'cgpa'                => '3.85',
]);
assertTrue(
    $aiMatch['score'] >= 90 && $aiMatch['status'] === 'Strong Database Match',
    'AI engine confirms matching CGPA and academic details against DB'
);

$aiMismatch = analyzeAcademicAndDatabaseMatch($pdo, [
    'graduate_identifier' => 'WKU/CS/1004/16',
    'full_name'           => 'Mulugeta Tesfaye',
    'department'          => 'Computer Science',
    'study_mode'          => 'Regular',
    'graduation_year'     => '2024',
    'cgpa'                => '3.10',
]);
$hasCgpaError = false;
foreach ($aiMismatch['checks'] as $chk) {
    if ($chk['label'] === 'CGPA Database Cross-Check' && $chk['level'] === 'error') {
        $hasCgpaError = true;
    }
}
assertTrue(
    $hasCgpaError && $aiMismatch['score'] < $aiMatch['score'],
    'AI engine flags CGPA discrepancy vs approved graduate DB record'
);

$tmpPdf = tempnam(sys_get_temp_dir(), 'dasp_pdf_') . '.pdf';
file_put_contents(
    $tmpPdf,
    "%PDF-1.4\n1 0 obj << /Type /Page >> endobj\nstream\n(ETH-NID-1002458901 Abebe Bikila) Tj\nendstream\n%%EOF"
);
$nidAi = analyzeNationalIdPdf($pdo, $tmpPdf, 'ETH-NID-1002458901', 'Abebe Bikila');
@unlink($tmpPdf);
assertTrue(
    $nidAi['score'] >= 75 && !empty($nidAi['hash']),
    'AI National ID PDF analyzer extracts text, matches ID & name, and computes SHA-256 hash'
);

// Already-claimed Graduate ID conflict detection (WKU/CS/1001/15 is claimed by abebe.bikila user_id=1)
$aiClaimedConflict = analyzeAcademicAndDatabaseMatch($pdo, [
    'graduate_identifier' => 'WKU/CS/1001/15',
    'full_name'           => 'Abebe Bikila',
    'department'          => 'Computer Science',
    'study_mode'          => 'Regular',
    'graduation_year'     => '2023',
    'cgpa'                => '3.74',
], 9999);
$hasClaimError = false;
foreach ($aiClaimedConflict['checks'] as $chk) {
    if ($chk['label'] === 'Duplicate Graduate Claim Check' && $chk['level'] === 'error') {
        $hasClaimError = true;
    }
}
assertTrue($hasClaimError, 'AI engine flags Graduate ID already linked to another user account');

// Duplicate clearance receipt reference check (WKU-CLR-2026-0041 belongs to Request #1)
$dupProofRefCheck = analyzeClearanceOrCostSharingProof(
    $pdo,
    null,
    'Cost-Sharing Payment Receipt',
    'WKU-CLR-2026-0041',
    'Testing duplicate reference number detection across requests.',
    ['full_name' => 'Dawit Mekonnen', 'graduate_identifier' => 'WKU/SE/1002/15'],
    2
);
$hasDupRefError = false;
foreach ($dupProofRefCheck['checks'] as $chk) {
    if ($chk['label'] === 'Duplicate Receipt Reference Check' && $chk['level'] === 'error') {
        $hasDupRefError = true;
    }
}
assertTrue($hasDupRefError, 'AI engine flags duplicate clearance/receipt reference number across requests');

echo "\nUnit Tests Summary: $passed passed, $failed failed.\n";
exit($failed > 0 ? 1 : 0);
