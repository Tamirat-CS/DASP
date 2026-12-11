<?php
/**
 * System End-to-End HTTP Tests (Proposal Section 6.5)
 * Verifies all pages across Alumnus, Authorized Registrar Staff, and System Administrator over Apache HTTP.
 * Run: C:\xampp\php\php.exe tests/system/SystemWorkflowTest.php
 */

declare(strict_types=1);

$baseUrl = 'http://localhost/DASP';
$passed = 0;
$failed = 0;

function httpReq(string $url, string $cookieFile, array $postData = null): array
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
    $headers = substr((string)$raw, 0, $headerSize);
    $body = substr((string)$raw, $headerSize);
    return [
        'status'  => (int)($info['http_code'] ?? 0),
        'headers' => $headers,
        'body'    => $body,
    ];
}

function loginAs(string $baseUrl, string $cookieFile, string $username, string $password): bool
{
    $loginPage = httpReq($baseUrl . '/auth/login.php', $cookieFile);
    if (!preg_match('/name="csrf_token"\s+value="([^"]+)"/', $loginPage['body'], $m)) {
        return false;
    }
    $res = httpReq($baseUrl . '/auth/login.php', $cookieFile, [
        'csrf_token' => $m[1],
        'identifier' => $username,
        'password'   => $password,
    ]);
    return $res['status'] === 302;
}

function assertSys(bool $cond, string $name): void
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

$cookieDir = sys_get_temp_dir();

// Alumnus routes
$alumCookie = $cookieDir . DIRECTORY_SEPARATOR . 'dasp_sys_alum.txt';
@unlink($alumCookie);
assertSys(loginAs($baseUrl, $alumCookie, 'abebe.bikila', 'Dasp@2026'), 'Alumnus login succeeds');
foreach ([
    '/alumni/dashboard.php',
    '/alumni/account_status.php',
    '/alumni/request_document.php',
    '/alumni/submit_proof.php',
    '/alumni/track_requests.php',
    '/alumni/update_status.php',
    '/alumni/events_programs.php',
    '/alumni/engagement.php',
] as $path) {
    $r = httpReq($baseUrl . $path, $alumCookie);
    assertSys($r['status'] === 200, "Alumnus route $path returns HTTP 200");
}
@unlink($alumCookie);

// Staff routes
$staffCookie = $cookieDir . DIRECTORY_SEPARATOR . 'dasp_sys_staff.txt';
@unlink($staffCookie);
assertSys(loginAs($baseUrl, $staffCookie, 'registrar.staff', 'Dasp@2026'), 'Staff login succeeds');
foreach ([
    '/staff/dashboard.php',
    '/staff/check_alumni_records.php',
    '/staff/review_requests.php',
    '/staff/review_proof.php',
    '/staff/update_request_status.php',
    '/staff/record_release.php',
    '/staff/manage_alumni_status.php',
    '/staff/manage_engagement.php',
] as $path) {
    $r = httpReq($baseUrl . $path, $staffCookie);
    assertSys($r['status'] === 200, "Staff route $path returns HTTP 200");
}
@unlink($staffCookie);

// Admin routes
$adminCookie = $cookieDir . DIRECTORY_SEPARATOR . 'dasp_sys_admin.txt';
@unlink($adminCookie);
assertSys(loginAs($baseUrl, $adminCookie, 'sys.admin', 'Dasp@2026'), 'Admin login succeeds');
foreach (['/admin/dashboard.php', '/admin/manage_access.php'] as $path) {
    $r = httpReq($baseUrl . $path, $adminCookie);
    assertSys($r['status'] === 200, "Admin route $path returns HTTP 200");
}
@unlink($adminCookie);

echo "\nSystem Tests Summary: $passed passed, $failed failed.\n";
exit($failed > 0 ? 1 : 0);
