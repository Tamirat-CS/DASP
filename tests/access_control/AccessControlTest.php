<?php
/**
 * Access Control & Privacy Tests (Proposal Section 6.5 & 7.6)
 * Ensures role isolation, private request tracking, and protected upload storage.
 * Run: C:\xampp\php\php.exe tests/access_control/AccessControlTest.php
 */

declare(strict_types=1);

$baseUrl = 'http://localhost/DASP';
$passed = 0;
$failed = 0;

function acHttp(string $url, string $cookieFile, array $postData = null): array
{
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    curl_setopt($ch, CURLOPT_HEADER, true);
    if ($postData !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
    }
    $raw = curl_exec($ch);
    $info = curl_getinfo($ch);
    curl_close($ch);
    $headerSize = $info['header_size'] ?? 0;
    return [
        'status'  => (int)($info['http_code'] ?? 0),
        'headers' => substr((string)$raw, 0, $headerSize),
        'body'    => substr((string)$raw, $headerSize),
    ];
}

function acLogin(string $baseUrl, string $cookieFile, string $user, string $pass): bool
{
    $p = acHttp($baseUrl . '/auth/login.php', $cookieFile);
    if (!preg_match('/name="csrf_token"\s+value="([^"]+)"/', $p['body'], $m)) {
        return false;
    }
    $r = acHttp($baseUrl . '/auth/login.php', $cookieFile, [
        'csrf_token' => $m[1],
        'identifier' => $user,
        'password'   => $pass,
    ]);
    return $r['status'] === 302;
}

function assertAc(bool $cond, string $name): void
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

$tmp = sys_get_temp_dir();

// 1. Direct upload directories denied
$guestCookie = $tmp . DIRECTORY_SEPARATOR . 'dasp_ac_guest.txt';
@unlink($guestCookie);
$uploadCheck = acHttp($baseUrl . '/uploads/clearance_proof/.htaccess', $guestCookie);
assertAc($uploadCheck['status'] === 403, 'Direct access to uploads/clearance_proof/ returns HTTP 403');
$profileUploadCheck = acHttp($baseUrl . '/uploads/alumni_profiles/.htaccess', $guestCookie);
assertAc($profileUploadCheck['status'] === 403, 'Direct access to uploads/alumni_profiles/ returns HTTP 403');

// 2. Unauthenticated user redirected to login for all protected areas
foreach (['/alumni/dashboard.php', '/staff/dashboard.php', '/admin/dashboard.php'] as $url) {
    $r = acHttp($baseUrl . $url, $guestCookie);
    assertAc($r['status'] === 302 && stripos($r['headers'], '/auth/login.php') !== false, "Guest blocked from $url");
}
@unlink($guestCookie);

// 3. Alumnus blocked from Staff and Admin routes + cannot view Request #2 (Dawit) or Unmatched request submission
$alumCookie = $tmp . DIRECTORY_SEPARATOR . 'dasp_ac_alum.txt';
@unlink($alumCookie);
acLogin($baseUrl, $alumCookie, 'abebe.bikila', 'Dasp@2026');
foreach ([
    '/staff/dashboard.php',
    '/staff/check_alumni_records.php',
    '/staff/review_requests.php',
    '/staff/review_proof.php',
    '/staff/update_request_status.php',
    '/staff/record_release.php',
    '/staff/manage_alumni_status.php',
    '/staff/manage_engagement.php',
    '/admin/dashboard.php',
    '/admin/manage_access.php',
] as $url) {
    $r = acHttp($baseUrl . $url, $alumCookie);
    assertAc($r['status'] === 302 && stripos($r['headers'], '/alumni/dashboard.php') !== false, "Alumnus blocked from $url");
}
$track = acHttp($baseUrl . '/alumni/track_requests.php', $alumCookie);
assertAc(
    strpos($track['body'], 'Request #1') !== false && strpos($track['body'], 'Request #2') === false,
    'Alumnus track_requests isolates own requests only (FR-08)'
);
$otherProof = acHttp($baseUrl . '/alumni/submit_proof.php?request_id=2', $alumCookie);
assertAc(
    strpos($otherProof['body'], 'Request #2') === false,
    'Alumnus cannot open another graduate request #2 in submit_proof.php'
);
@unlink($alumCookie);

// 4. Unmatched alumnus cannot access document request form
$unmatchedCookie = $tmp . DIRECTORY_SEPARATOR . 'dasp_ac_unmatched.txt';
@unlink($unmatchedCookie);
acLogin($baseUrl, $unmatchedCookie, 'hana.tadesse', 'Dasp@2026');
$unmatchedReq = acHttp($baseUrl . '/alumni/request_document.php', $unmatchedCookie);
assertAc(
    strpos($unmatchedReq['body'], 'only confirmed alumni') !== false,
    'Unmatched alumnus blocked from submitting document requests'
);
@unlink($unmatchedCookie);

// 5. Staff blocked from Admin and Alumni routes; Admin blocked from Staff and Alumni routes
$staffCookie = $tmp . DIRECTORY_SEPARATOR . 'dasp_ac_staff.txt';
@unlink($staffCookie);
acLogin($baseUrl, $staffCookie, 'registrar.staff', 'Dasp@2026');
$staffToAdmin = acHttp($baseUrl . '/admin/manage_access.php', $staffCookie);
assertAc($staffToAdmin['status'] === 302, 'Registrar Staff blocked from admin/manage_access.php');
@unlink($staffCookie);

$adminCookie = $tmp . DIRECTORY_SEPARATOR . 'dasp_ac_admin.txt';
@unlink($adminCookie);
acLogin($baseUrl, $adminCookie, 'sys.admin', 'Dasp@2026');
$adminToStaff = acHttp($baseUrl . '/staff/review_requests.php', $adminCookie);
assertAc($adminToStaff['status'] === 302, 'System Administrator blocked from staff/review_requests.php (Sec 7.2)');
@unlink($adminCookie);

echo "\nAccess Control Tests Summary: $passed passed, $failed failed.\n";
exit($failed > 0 ? 1 : 0);
