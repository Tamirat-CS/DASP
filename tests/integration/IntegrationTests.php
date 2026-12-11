<?php
/**
 * Integration Tests (Proposal Section 6.5)
 * Checks server-side OOP classes + MySQL database together inside a rolled-back transaction.
 * Run: C:\xampp\php\php.exe tests/integration/IntegrationTests.php
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/verification_ai.php';
require_once dirname(__DIR__, 2) . '/classes/User.php';
require_once dirname(__DIR__, 2) . '/classes/GraduateRecord.php';
require_once dirname(__DIR__, 2) . '/classes/DocumentRequest.php';
require_once dirname(__DIR__, 2) . '/classes/ClearanceProof.php';
require_once dirname(__DIR__, 2) . '/classes/StaffDecision.php';
require_once dirname(__DIR__, 2) . '/classes/DocumentRelease.php';
require_once dirname(__DIR__, 2) . '/classes/AlumniStatus.php';
require_once dirname(__DIR__, 2) . '/classes/AlumniEngagement.php';

$pdo = getDbConnection();
$passed = 0;
$failed = 0;

function checkInt(bool $cond, string $label): void
{
    global $passed, $failed;
    if ($cond) {
        echo "[PASS] $label\n";
        $passed++;
    } else {
        echo "[FAIL] $label\n";
        $failed++;
    }
}

$pdo->beginTransaction();
try {
    $gradModel = new GraduateRecord($pdo);
    $userModel = new User($pdo);
    $reqModel = new DocumentRequest($pdo);
    $proofModel = new ClearanceProof($pdo);
    $decisionModel = new StaffDecision($pdo);
    $releaseModel = new DocumentRelease($pdo);
    $statusModel = new AlumniStatus($pdo);
    $engModel = new AlumniEngagement($pdo);

    // 1. Match unclaimed sample graduate record WKU/CS/1004/16 (Mulugeta Tesfaye)
    $match = $gradModel->findMatchingUnclaimedRecord('WKU/CS/1004/16', 'Mulugeta Tesfaye', 2024);
    checkInt($match !== null && $match['approved_graduate_id'] === 'WKU/CS/1004/16', 'GraduateRecord matches unclaimed approved record');

    // 2. Register alumnus linked to matched record with full profile fields & AI report
    $aiAcademic = analyzeAcademicAndDatabaseMatch($pdo, [
        'graduate_identifier' => 'WKU/CS/1004/16',
        'full_name'           => 'Mulugeta Tesfaye',
        'department'          => 'Computer Science',
        'study_mode'          => 'Regular',
        'graduation_year'     => '2024',
        'cgpa'                => '3.85',
    ]);
    $uid = $userModel->registerAlumnus([
        'full_name'              => 'Mulugeta Tesfaye',
        'gender'                 => 'Male',
        'nationality'            => 'Ethiopian',
        'national_id_number'     => 'ETH-NID-9900112233',
        'national_id_pdf'        => 'nid_test_sample.pdf',
        'nid_file_hash'          => str_repeat('a', 64),
        'photo_reference'        => 'photo_test_sample.jpg',
        'photo_file_hash'        => str_repeat('b', 64),
        'graduate_identifier'    => 'WKU/CS/1004/16',
        'department'             => 'Computer Science',
        'program_details'        => 'BSc in Computer Science',
        'study_mode'             => 'Regular',
        'graduation_year'        => '2024',
        'cgpa'                   => '3.85',
        'phone'                  => '+251911111222',
        'email'                  => 'mulugeta.test@alumni.wku.edu.et',
        'contact_address'        => 'Wolkite',
        'has_disability'         => 'Yes',
        'disability_description' => 'Requires ground-floor document collection counter.',
        'ai_verification_report' => json_encode(['academic_db_match' => $aiAcademic]),
        'username'               => 'mulugeta.test',
        'password'               => 'Dasp@2026',
    ], $match['approved_graduate_id']);
    $createdUser = $userModel->findById($uid);
    checkInt(
        $createdUser !== null
        && $createdUser['account_status'] === 'Matched'
        && $createdUser['national_id_number'] === 'ETH-NID-9900112233'
        && $createdUser['has_disability'] === 'Yes'
        && !empty($createdUser['ai_verification_report'])
        && (float)$createdUser['cgpa'] === 3.85,
        'User registered with Matched status, National ID, CGPA, disability details, and AI report'
    );

    // 3. Submit document request
    $reqId = $reqModel->create($uid, 'Original Degree Document', 'Integration test request');
    $req = $reqModel->findByIdForAlumni($reqId, $uid);
    checkInt($req !== null && $req['current_status'] === 'Pending', 'DocumentRequest created with Pending status');

    // 4. Submit clearance proof with AI pre-check metadata
    $proofAi = analyzeClearanceOrCostSharingProof(
        $pdo,
        null,
        'Cost-Sharing Payment Receipt',
        'CS-2026-888',
        'Integration test cost-sharing and clearance receipt reference',
        $createdUser,
        $reqId
    );
    $proofModel->submitProof(
        $reqId,
        'Integration test clearance reference',
        null,
        null,
        'Cost-Sharing Payment Receipt',
        'CS-2026-888',
        null,
        json_encode(['proof_analysis' => $proofAi])
    );
    $proof = $proofModel->findByRequestId($reqId);
    checkInt(
        $proof !== null
        && $proof['review_result'] === 'Pending Review'
        && $proof['proof_category'] === 'Cost-Sharing Payment Receipt'
        && !empty($proof['ai_analysis_report']),
        'ClearanceProof stored with Pending Review, category, and AI analysis report'
    );

    // 5. Staff review proof, update request status, record staff decision & release
    $staffId = 4; // Sample registrar.staff
    $proofModel->recordReview($reqId, 'Verified', $staffId);
    $reqModel->updateStatus($reqId, 'Approved');
    $decisionModel->record($staffId, $reqId, 'Verified clearance and approved degree document');
    $releaseModel->upsertRelease($reqId, 'Collected / Released', $staffId, 'Collected in test');
    $reqModel->updateStatus($reqId, 'Released');

    $finalReq = $reqModel->findByIdForAlumni($reqId, $uid);
    $decisions = $decisionModel->getByRequestId($reqId);
    checkInt(
        $finalReq['current_status'] === 'Released'
        && $finalReq['review_result'] === 'Verified'
        && $finalReq['release_status'] === 'Collected / Released'
        && count($decisions) >= 1,
        'Full DB lifecycle (Proof -> Staff Decision -> Release) persisted consistently'
    );

    // 6. Alumni status & engagement persistence
    $statusModel->upsertStatus($uid, 'Continuing Education', 'MSc in Computer Science');
    $st = $statusModel->findByAlumniId($uid);
    checkInt($st !== null && $st['status_category'] === 'Continuing Education', 'AlumniStatus persisted');

    $engId = $engModel->createAlumniEngagement($uid, 'Workshop', 'Cloud fundamentals sharing', 'Workshops', 'Interested');
    $engModel->updateParticipationStatus($engId, 'Approved');
    $myEng = $engModel->getByAlumniId($uid);
    checkInt(count($myEng) === 1 && $myEng[0]['participation_status'] === 'Approved', 'AlumniEngagement created and coordinated');
} finally {
    // Always roll back so test data never pollutes the live sample DB
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
}

echo "\nIntegration Tests Summary: $passed passed, $failed failed.\n";
exit($failed > 0 ? 1 : 0);
