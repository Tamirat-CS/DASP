<?php
/**
 * Manage Alumni Status Information (Authorized Registrar Staff)
 * Proposal Specific Objective 6, FR-10
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/classes/AlumniStatus.php';

requireAuth(['Authorized Registrar Staff']);

$pdo = getDbConnection();
$statusModel = new AlumniStatus($pdo);

$categoryFilter = cleanInput($_GET['category'] ?? '');
if ($categoryFilter !== '' && !in_array($categoryFilter, AlumniStatus::ALLOWED_CATEGORIES, true)) {
    $categoryFilter = '';
}

$counts = $statusModel->getCategoryCounts();
$statuses = $statusModel->getAllStatuses($categoryFilter !== '' ? $categoryFilter : null);

$pageTitle = 'Manage Alumni Status - DASP';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="page-header">
    <h1>Alumni Employment &amp; Education Status Overview</h1>
    <p>View and filter alumni-reported employment and continuing education records (FR-10).</p>
</div>

<div class="grid-3" style="margin-bottom: 20px;">
    <?php foreach ($counts as $cat => $total): ?>
        <div class="card stat-card" style="margin-bottom: 0;">
            <div class="stat-label"><?= e($cat) ?></div>
            <div class="stat-value"><?= (int)$total ?></div>
        </div>
    <?php endforeach; ?>
</div>

<div class="card">
    <form method="get" action="" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap; margin-bottom: 18px;">
        <label for="cat_filter" style="font-weight: 600;">Filter by Status Category:</label>
        <select id="cat_filter" name="category" class="form-control" style="max-width: 280px;">
            <option value="">All Categories</option>
            <?php foreach (AlumniStatus::ALLOWED_CATEGORIES as $cat): ?>
                <option value="<?= e($cat) ?>" <?= $categoryFilter === $cat ? 'selected' : '' ?>>
                    <?= e($cat) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Apply Filter</button>
        <?php if ($categoryFilter !== ''): ?>
            <a href="<?= BASE_URL ?>/staff/manage_alumni_status.php" class="btn btn-secondary btn-sm">Reset</a>
        <?php endif; ?>
    </form>

    <?php if (empty($statuses)): ?>
        <p style="color: var(--text-muted);">No alumni status records match the selected filter.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead>
                <tr>
                    <th>Alumnus</th>
                    <th>Graduate ID</th>
                    <th>Program</th>
                    <th>Status Category</th>
                    <th>Optional Details</th>
                    <th>Last Updated</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($statuses as $row): ?>
                    <tr>
                        <td>
                            <strong><?= e($row['full_name']) ?></strong><br>
                            <small><?= e($row['email']) ?></small>
                        </td>
                        <td><code><?= e($row['graduate_identifier'] ?? 'N/A') ?></code></td>
                        <td><?= e($row['program_details'] ?? 'N/A') ?></td>
                        <td><strong><?= e($row['status_category']) ?></strong></td>
                        <td><?= $row['optional_details'] ? nl2br(e($row['optional_details'])) : '<em>None</em>' ?></td>
                        <td><?= e($row['last_updated_date']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
