<?php
/**
 * Authorized Registrar Staff Dashboard
 * Proposal Section 7.2 (Authorized registrar staff responsibilities)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/classes/User.php';
require_once dirname(__DIR__) . '/classes/DocumentRequest.php';

requireAuth(['Authorized Registrar Staff']);

$pdo = getDbConnection();
$userModel = new User($pdo);
$requestModel = new DocumentRequest($pdo);

$unmatchedAlumni = $userModel->getUnmatchedAlumni();
$allRequests = $requestModel->getAllRequests();
$pendingRequests = array_filter($allRequests, fn($r) => in_array($r['current_status'], ['Pending', 'Under Review'], true));

$pageTitle = 'Registrar Staff Dashboard - DASP';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="dashboard-hero">
    <div class="dashboard-hero-content">
        <span class="hero-kicker" style="margin-bottom: 6px;">Wolkite University &bull; Office of the University Registrar</span>
        <h2>Authorized Registrar Staff Dashboard</h2>
        <p>Review alumni graduate-record matches, AI document pre-checks, document requests, clearance proofs, and release records.</p>
    </div>
</div>

<div class="grid-3">
    <div class="card stat-card">
        <div class="stat-label">Unmatched Alumni Accounts</div>
        <div class="stat-value"><?= count($unmatchedAlumni) ?></div>
        <p><a href="<?= BASE_URL ?>/staff/check_alumni_records.php">Review &amp; Match Records &rarr;</a></p>
    </div>

    <div class="card stat-card">
        <div class="stat-label">Active Document Requests</div>
        <div class="stat-value"><?= count($pendingRequests) ?></div>
        <p><a href="<?= BASE_URL ?>/staff/review_requests.php">Review Requests (Total: <?= count($allRequests) ?>) &rarr;</a></p>
    </div>

    <div class="card stat-card">
        <div class="stat-label">Staff Role</div>
        <div class="stat-value" style="font-size: 1.15rem;">Authorized Registrar Staff</div>
        <p>Official approval &amp; release authority</p>
    </div>
</div>

<div class="card">
    <h2>Recent Document Requests Overview</h2>
    <?php if (empty($allRequests)): ?>
        <p>No document requests have been submitted yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead>
                <tr>
                    <th>Request ID</th>
                    <th>Alumnus</th>
                    <th>Graduate ID</th>
                    <th>Document Type</th>
                    <th>Current Status</th>
                    <th>Submitted</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($allRequests as $req): ?>
                    <tr>
                        <td>#<?= (int)$req['request_id'] ?></td>
                        <td><?= e($req['full_name']) ?></td>
                        <td><?= e($req['graduate_identifier'] ?? 'N/A') ?></td>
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

<div class="grid-2">
    <div class="card">
        <h3>Alumni Status Overview</h3>
        <p>View employment and education status reports across alumni categories.</p>
        <p style="margin-top: 10px;"><a href="<?= BASE_URL ?>/staff/manage_alumni_status.php" class="btn btn-secondary btn-sm">Manage Alumni Status</a></p>
    </div>
    <div class="card">
        <h3>Engagement &amp; Events</h3>
        <p>Publish university events/programs and coordinate alumni contributions.</p>
        <p style="margin-top: 10px;"><a href="<?= BASE_URL ?>/staff/manage_engagement.php" class="btn btn-secondary btn-sm">Manage Engagement</a></p>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
