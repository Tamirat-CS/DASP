<?php
/**
 * System Administrator Dashboard
 * Proposal Section 7.2: "Manage technical access and system maintenance according to
 * approved university rules; does not make academic approval decisions."
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/classes/User.php';

requireAuth(['System Administrator']);

$pdo = getDbConnection();
$userModel = new User($pdo);
$allUsers = $userModel->getAllUsers();

$alumniCount = count(array_filter($allUsers, fn($u) => $u['role'] === 'Alumnus'));
$staffCount = count(array_filter($allUsers, fn($u) => $u['role'] === 'Authorized Registrar Staff'));
$suspendedCount = count(array_filter($allUsers, fn($u) => $u['account_status'] === 'Suspended'));

$pageTitle = 'Administrator Dashboard - DASP';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="dashboard-hero">
    <div class="dashboard-hero-content">
        <span class="hero-kicker" style="margin-bottom: 6px;">Wolkite University &bull; ICT System Administration</span>
        <h2>System Administrator Dashboard</h2>
        <p>Technical access control, account provisioning, password resets, and system maintenance (Proposal Section 7.2).</p>
    </div>
</div>

<div class="grid-3">
    <div class="card stat-card">
        <div class="stat-label">Registered Alumni Accounts</div>
        <div class="stat-value"><?= $alumniCount ?></div>
        <p><a href="<?= BASE_URL ?>/admin/manage_access.php">Manage User Access &rarr;</a></p>
    </div>

    <div class="card stat-card">
        <div class="stat-label">Authorized Registrar Staff</div>
        <div class="stat-value"><?= $staffCount ?></div>
        <p><a href="<?= BASE_URL ?>/admin/manage_access.php">Provision / Manage Staff &rarr;</a></p>
    </div>

    <div class="card stat-card">
        <div class="stat-label">Suspended Accounts</div>
        <div class="stat-value"><?= $suspendedCount ?></div>
        <p>Total portal accounts: <?= count($allUsers) ?></p>
    </div>
</div>

<div class="card">
    <h2>Governance &amp; Role Separation (Proposal Section 7.2)</h2>
    <p>
        The System Administrator manages technical account access, password resets, and system maintenance
        according to approved university rules. All academic verification, clearance proof reviews, document
        request approvals, and document release decisions remain exclusively with <strong>Authorized Registrar Staff</strong>.
    </p>
    <p style="margin-top: 14px;">
        <a href="<?= BASE_URL ?>/admin/manage_access.php" class="btn btn-primary">Open Technical Access Management</a>
    </p>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
