<?php
/**
 * Alumni Home Dashboard
 * Proposal Section 7.2 (Alumnus responsibilities)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/classes/User.php';
require_once dirname(__DIR__) . '/classes/DocumentRequest.php';

requireAuth(['Alumnus']);

$pdo = getDbConnection();
$userModel = new User($pdo);
$requestModel = new DocumentRequest($pdo);

$alumni = $userModel->findById((int)currentUserId());
$requests = $requestModel->getByAlumniId((int)currentUserId());

$isMatched = ($alumni['account_status'] === 'Matched' && !empty($alumni['approved_graduate_id']));

$pageTitle = 'Alumni Dashboard - DASP';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="dashboard-hero">
    <div class="dashboard-hero-content">
        <span class="hero-kicker" style="margin-bottom: 6px;">Wolkite University &bull; Alumni Portal</span>
        <h2>Welcome, <?= e($alumni['full_name']) ?></h2>
        <p>Manage your verified profile, academic document requests, clearance proofs, and university engagement.</p>
    </div>
</div>

<div class="grid-3">
    <div class="card stat-card">
        <div class="stat-label">Graduate Record Status</div>
        <div class="stat-value">
            <span class="badge badge-<?= strtolower(str_replace(' ', '-', $alumni['account_status'])) ?>">
                <?= e($alumni['account_status']) ?>
            </span>
        </div>
        <p><a href="<?= BASE_URL ?>/alumni/account_status.php">View Checking Result &rarr;</a></p>
    </div>

    <div class="card stat-card">
        <div class="stat-label">My Document Requests</div>
        <div class="stat-value"><?= count($requests) ?></div>
        <p><a href="<?= BASE_URL ?>/alumni/request_document.php">Submit New Request &rarr;</a></p>
    </div>

    <div class="card stat-card">
        <div class="stat-label">Approved Graduate ID</div>
        <div class="stat-value" style="font-size: 1.2rem;">
            <?= $alumni['approved_graduate_id'] ? e($alumni['approved_graduate_id']) : 'Not Yet Linked' ?>
        </div>
        <p><?= $isMatched ? 'Confirmed for document requests' : 'Awaiting registrar verification' ?></p>
    </div>
</div>

<?php if (!$isMatched): ?>
    <div class="alert alert-warning">
        <strong>Account Verification Pending:</strong> Your registration details are currently marked as
        <strong><?= e($alumni['account_status']) ?></strong>. Authorized Registrar Staff will review your details
        against approved graduate records before you can submit academic document requests.
    </div>
<?php endif; ?>

<div class="card">
    <h2>Your Recent Document Requests</h2>
    <?php if (empty($requests)): ?>
        <p>You have not submitted any document requests yet.</p>
        <?php if ($isMatched): ?>
            <p style="margin-top: 10px;">
                <a href="<?= BASE_URL ?>/alumni/request_document.php" class="btn btn-primary">Request Original Degree or Official Transcript</a>
            </p>
        <?php endif; ?>
    <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead>
                <tr>
                    <th>Request ID</th>
                    <th>Document Type</th>
                    <th>Submission Date</th>
                    <th>Current Status</th>
                    <th>Clearance Proof</th>
                    <th>Action</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($requests as $req): ?>
                    <tr>
                        <td>#<?= (int)$req['request_id'] ?></td>
                        <td><?= e($req['requested_document_type']) ?></td>
                        <td><?= e($req['submission_date']) ?></td>
                        <td>
                            <span class="badge badge-<?= strtolower(str_replace(' ', '-', $req['current_status'])) ?>">
                                <?= e($req['current_status']) ?>
                            </span>
                        </td>
                        <td><?= $req['proof_review_result'] ? e($req['proof_review_result']) : 'Not submitted yet' ?></td>
                        <td>
                            <a href="<?= BASE_URL ?>/alumni/track_requests.php" class="btn btn-secondary btn-sm">Track</a>
                            <a href="<?= BASE_URL ?>/alumni/submit_proof.php?request_id=<?= (int)$req['request_id'] ?>" class="btn btn-primary btn-sm">Proof</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="grid-3">
    <div class="card">
        <h3>My Alumni Status</h3>
        <p>Keep your employment or continuing education status up to date (FR-10).</p>
        <p style="margin-top: 10px;"><a href="<?= BASE_URL ?>/alumni/update_status.php" class="btn btn-secondary btn-sm">Update Status</a></p>
    </div>
    <div class="card">
        <h3>Events &amp; Programs</h3>
        <p>View university workshops, seminars, and technology events (FR-11).</p>
        <p style="margin-top: 10px;"><a href="<?= BASE_URL ?>/alumni/events_programs.php" class="btn btn-secondary btn-sm">Browse Events</a></p>
    </div>
    <div class="card">
        <h3>Alumni Engagement</h3>
        <p>Offer talks, career advice, experience sharing, or mentorship (FR-12).</p>
        <p style="margin-top: 10px;"><a href="<?= BASE_URL ?>/alumni/engagement.php" class="btn btn-secondary btn-sm">Contribute</a></p>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
