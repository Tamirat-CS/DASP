<?php
/**
 * Shared Presentation Layer Header
 * Proposal Section 7.1 (Presentation layer)
 */

declare(strict_types=1);

require_once __DIR__ . '/validation.php';

$pageTitle = $pageTitle ?? 'Wolkite University - Digital Alumni Services Portal (DASP)';
$role = $_SESSION['role'] ?? null;
$fullName = $_SESSION['full_name'] ?? null;
$flashMessages = consumeFlashMessages();
$currentScript = basename((string)($_SERVER['PHP_SELF'] ?? ''));

$navClass = static function (string $targetFile, string $extraClass = '') use ($currentScript): string {
    $classes = [];
    if ($extraClass !== '') {
        $classes[] = $extraClass;
    }
    if ($currentScript === $targetFile) {
        $classes[] = 'active';
    }
    if (empty($classes)) {
        return '';
    }
    $attr = ' class="' . e(implode(' ', $classes)) . '"';
    if ($currentScript === $targetFile) {
        $attr .= ' aria-current="page"';
    }
    return $attr;
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <div class="brand">
            <a href="<?= BASE_URL ?>/index.php" class="brand-link">
                <img src="<?= BASE_URL ?>/assets/img/wku-logo.png"
                     alt="WKU Seal" class="brand-logo"
                     onerror="this.style.display='none';this.nextElementSibling.style.display='inline-flex'">
                <span class="brand-badge" style="display:none">WKU</span>
                <span>
                    <strong>Digital Alumni Services Portal (DASP)</strong>
                    <small>Wolkite University | Registrar &amp; Alumni Services</small>
                </span>
            </a>
        </div>
        <button type="button" class="nav-toggle" aria-label="Toggle navigation" onclick="toggleMobileNav()">Menu</button>
        <nav id="mainNav" class="main-nav">
            <?php if ($role === 'Alumnus'): ?>
                <a href="<?= BASE_URL ?>/alumni/dashboard.php"<?= $navClass('dashboard.php') ?>>Dashboard</a>
                <a href="<?= BASE_URL ?>/alumni/account_status.php"<?= $navClass('account_status.php') ?>>Account Check</a>
                <a href="<?= BASE_URL ?>/alumni/request_document.php"<?= $navClass('request_document.php') ?>>Request Document</a>
                <?php if (file_exists(dirname(__DIR__) . '/alumni/submit_proof.php')): ?>
                    <a href="<?= BASE_URL ?>/alumni/submit_proof.php"<?= $navClass('submit_proof.php') ?>>Submit Proof</a>
                <?php endif; ?>
                <?php if (file_exists(dirname(__DIR__) . '/alumni/track_requests.php')): ?>
                    <a href="<?= BASE_URL ?>/alumni/track_requests.php"<?= $navClass('track_requests.php') ?>>Track Requests</a>
                <?php endif; ?>
                <?php if (file_exists(dirname(__DIR__) . '/alumni/update_status.php')): ?>
                    <a href="<?= BASE_URL ?>/alumni/update_status.php"<?= $navClass('update_status.php') ?>>My Status</a>
                    <a href="<?= BASE_URL ?>/alumni/events_programs.php"<?= $navClass('events_programs.php') ?>>Events</a>
                    <a href="<?= BASE_URL ?>/alumni/engagement.php"<?= $navClass('engagement.php') ?>>Engagement</a>
                <?php endif; ?>
                <a href="<?= BASE_URL ?>/auth/logout.php" class="nav-logout">Sign Out (<?= e($fullName) ?>)</a>
            <?php elseif ($role === 'Authorized Registrar Staff'): ?>
                <a href="<?= BASE_URL ?>/staff/dashboard.php"<?= $navClass('dashboard.php') ?>>Staff Dashboard</a>
                <a href="<?= BASE_URL ?>/staff/check_alumni_records.php"<?= $navClass('check_alumni_records.php') ?>>Check Records</a>
                <?php if (file_exists(dirname(__DIR__) . '/staff/review_requests.php')): ?>
                    <a href="<?= BASE_URL ?>/staff/review_requests.php"<?= $navClass('review_requests.php') ?>>Review Requests</a>
                    <a href="<?= BASE_URL ?>/staff/review_proof.php"<?= $navClass('review_proof.php') ?>>Review Proof</a>
                    <a href="<?= BASE_URL ?>/staff/update_request_status.php"<?= $navClass('update_request_status.php') ?>>Update Status</a>
                    <a href="<?= BASE_URL ?>/staff/record_release.php"<?= $navClass('record_release.php') ?>>Record Release</a>
                <?php endif; ?>
                <?php if (file_exists(dirname(__DIR__) . '/staff/manage_alumni_status.php')): ?>
                    <a href="<?= BASE_URL ?>/staff/manage_alumni_status.php"<?= $navClass('manage_alumni_status.php') ?>>Alumni Status</a>
                    <a href="<?= BASE_URL ?>/staff/manage_engagement.php"<?= $navClass('manage_engagement.php') ?>>Engagement</a>
                <?php endif; ?>
                <a href="<?= BASE_URL ?>/auth/logout.php" class="nav-logout">Sign Out (<?= e($fullName) ?>)</a>
            <?php elseif ($role === 'System Administrator'): ?>
                <a href="<?= BASE_URL ?>/admin/dashboard.php"<?= $navClass('dashboard.php') ?>>Admin Dashboard</a>
                <?php if (file_exists(dirname(__DIR__) . '/admin/manage_access.php')): ?>
                    <a href="<?= BASE_URL ?>/admin/manage_access.php"<?= $navClass('manage_access.php') ?>>Manage Access</a>
                <?php endif; ?>
                <a href="<?= BASE_URL ?>/auth/logout.php" class="nav-logout">Sign Out (<?= e($fullName) ?>)</a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/index.php"<?= $navClass('index.php') ?>>Home</a>
                <a href="<?= BASE_URL ?>/auth/login.php"<?= $navClass('login.php') ?>>Sign In</a>
                <a href="<?= BASE_URL ?>/auth/register.php"<?= $navClass('register.php', 'nav-cta') ?>>Alumni Register</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="container main-content">
    <?php foreach ($flashMessages as $flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible" role="alert">
            <span><?= e($flash['message']) ?></span>
            <button type="button" class="alert-dismiss" aria-label="Dismiss alert">&times;</button>
        </div>
    <?php endforeach; ?>
