<?php
/**
 * Portal Entry Page — Wolkite University Gate Hero & Proposal Workflow
 * Proposal Section 7.1, 7.4 & FR-01
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

enforceSessionTimeout();

$pageTitle = 'Wolkite University - Digital Alumni Services Portal (DASP)';
require_once __DIR__ . '/includes/header.php';
?>

<section class="hero hero-campus">
    <div class="hero-content-wrap">
        <div class="hero-header-row">
            <img src="<?= BASE_URL ?>/assets/img/wku-logo.png" alt="Wolkite University Seal" class="hero-seal">
            <div>
                <span class="hero-kicker">Wolkite University &bull; College of Computing and Informatics</span>
                <h1>Web-Based Digital Alumni Services Portal (DASP)</h1>
            </div>
        </div>
        <p>
            Official online portal for Wolkite University alumni to register and verify graduate status, request
            original degree documents and official transcripts, submit clearance proof with AI pre-checks,
            track request progress, update employment or education status, and engage with the university community.
        </p>
        <div class="hero-actions">
            <?php if (isLoggedIn()): ?>
                <a href="<?= e(dashboardUrlForRole((string)currentUserRole())) ?>" class="btn btn-gold">Go to My Dashboard</a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-gold">Sign In to Portal</a>
                <a href="<?= BASE_URL ?>/auth/register.php" class="btn btn-outline">4-Step Alumni Registration</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<div class="grid-3">
    <div class="card">
        <h3>1. Academic Document Requests</h3>
        <p>
            Confirmed alumni can submit online requests for an <strong>Original Degree Document</strong> or
            <strong>Official Transcript</strong> and upload required clearance or cost-sharing proof for registrar review.
        </p>
    </div>
    <div class="card">
        <h3>2. AI Advisory Pre-Check &amp; Tracking</h3>
        <p>
            Uploaded National ID PDFs, 3x4 photographs, CGPA entries, and clearance receipts receive automated
            integrity and database cross-checks while keeping final approval exclusively with Registrar Staff.
        </p>
    </div>
    <div class="card">
        <h3>3. Alumni Status &amp; Engagement</h3>
        <p>
            Keep your employment or continuing education status up to date and participate in university
            events, seminars, career advice, talks, and mentorship programs.
        </p>
    </div>
</div>

<div class="card">
    <h2 class="card-title-blue">Step-by-Step Portal Workflow (Proposal Section 7.4)</h2>
    <div class="workflow-grid">
        <div class="workflow-item">
            <span class="workflow-num">Step 1</span>
            <strong>Register &amp; Identity Check</strong>
            <p>Submit National ID number &amp; PDF, 3x4 photo, phone, CGPA, nationality, disability details, and academic record.</p>
        </div>
        <div class="workflow-item">
            <span class="workflow-num">Step 2</span>
            <strong>Graduate Record Matching</strong>
            <p>System checks approved graduate records &amp; runs AI database comparison; Registrar Staff verify unmatched accounts.</p>
        </div>
        <div class="workflow-item">
            <span class="workflow-num">Step 3</span>
            <strong>Submit Document Request</strong>
            <p>Confirmed alumni request an Original Degree Document or Official Transcript.</p>
        </div>
        <div class="workflow-item">
            <span class="workflow-num">Step 4</span>
            <strong>Upload Clearance Proof</strong>
            <p>Submit cost-sharing receipt or clearance proof scan (PDF/JPG/PNG) with AI pre-check for staff review.</p>
        </div>
        <div class="workflow-item">
            <span class="workflow-num">Step 5</span>
            <strong>Registrar Staff Review</strong>
            <p>Authorized staff inspect proof, verify obligations, and record official decisions.</p>
        </div>
        <div class="workflow-item">
            <span class="workflow-num">Step 6</span>
            <strong>Track Request Progress</strong>
            <p>Alumni track real-time 5-stage request progress and staff decision remarks privately.</p>
        </div>
        <div class="workflow-item">
            <span class="workflow-num">Step 7</span>
            <strong>Collection / Release Record</strong>
            <p>Authorized staff record document readiness and physical handover under university rules.</p>
        </div>
    </div>
</div>

<div class="card">
    <h2>Important Notice on Official University Decisions</h2>
    <p>
        This portal supports the Wolkite University Registrar Office and approved alumni-engagement activities.
        Creating an account does not automatically confirm graduation or approve clearance; all graduate record
        checks, clearance proof reviews, and document release decisions remain exclusively with authorized registrar staff
        under university rules.
    </p>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
