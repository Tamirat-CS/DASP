<?php
/**
 * Technical Access & System Maintenance (System Administrator)
 * Proposal Section 7.2 & 7.6 (No academic approval decisions)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/classes/User.php';

requireAuth(['System Administrator']);

$pdo = getDbConnection();
$userModel = new User($pdo);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid security token.';
    } else {
        $action = cleanInput($_POST['action'] ?? '');

        if ($action === 'toggle_status') {
            $targetUserId = (int)($_POST['user_id'] ?? 0);
            $newStatus = cleanInput($_POST['new_status'] ?? '');
            $targetUser = $targetUserId > 0 ? $userModel->findById($targetUserId) : null;

            if (!$targetUser) {
                $errors[] = 'Target user account not found.';
            } elseif ($targetUserId === (int)currentUserId() && $newStatus === 'Suspended') {
                $errors[] = 'You cannot suspend your own currently signed-in administrator account.';
            } else {
                // If reactivating an alumnus, restore Matched/Unmatched based on approved_graduate_id
                if ($newStatus === 'Restore') {
                    if ($targetUser['role'] === 'Alumnus') {
                        $restoredStatus = !empty($targetUser['approved_graduate_id']) ? 'Matched' : 'Unmatched';
                    } else {
                        $restoredStatus = 'Active';
                    }
                    $userModel->updateAccountStatus($targetUserId, $restoredStatus);
                    setFlashMessage('success', 'Account "' . $targetUser['username'] . '" restored to ' . $restoredStatus . '.');
                } elseif ($newStatus === 'Suspended') {
                    $userModel->updateAccountStatus($targetUserId, 'Suspended');
                    setFlashMessage('warning', 'Account "' . $targetUser['username'] . '" has been suspended.');
                }
                header('Location: ' . BASE_URL . '/admin/manage_access.php');
                exit;
            }
        } elseif ($action === 'reset_password') {
            $targetUserId = (int)($_POST['user_id'] ?? 0);
            $newPassword = (string)($_POST['new_password'] ?? '');

            if ($targetUserId <= 0 || !isStrongPassword($newPassword)) {
                $errors[] = 'New password must be at least 8 characters and include letters and numbers.';
            } else {
                $userModel->resetPassword($targetUserId, $newPassword);
                setFlashMessage('success', 'Password reset successfully for user #' . $targetUserId . '.');
                header('Location: ' . BASE_URL . '/admin/manage_access.php');
                exit;
            }
        } elseif ($action === 'create_staff_admin') {
            $data = [
                'full_name'            => cleanInput($_POST['full_name'] ?? ''),
                'department_or_office' => cleanInput($_POST['department_or_office'] ?? ''),
                'phone'                => cleanInput($_POST['phone'] ?? ''),
                'email'                => cleanInput($_POST['email'] ?? ''),
                'contact_address'      => cleanInput($_POST['contact_address'] ?? ''),
                'username'             => cleanInput($_POST['username'] ?? ''),
                'role'                 => cleanInput($_POST['role'] ?? ''),
                'password'             => (string)($_POST['password'] ?? ''),
            ];

            if (!isValidFullName($data['full_name'])) {
                $errors[] = 'Full name must contain first and last name (3-150 alphabetic characters).';
            }
            if ($data['phone'] !== '' && !isValidPhone($data['phone'])) {
                $errors[] = 'Phone number format is invalid.';
            }
            if (!isValidEmail($data['email'])) {
                $errors[] = 'Please enter a valid email address.';
            }
            if (!isValidUsername($data['username'])) {
                $errors[] = 'Username must be 4-50 characters (letters, numbers, dot, underscore, hyphen).';
            }
            if (!in_array($data['role'], ['Authorized Registrar Staff', 'System Administrator'], true)) {
                $errors[] = 'Please select Authorized Registrar Staff or System Administrator.';
            }
            if (!isStrongPassword($data['password'])) {
                $errors[] = 'Password must be at least 8 characters with letters and numbers.';
            }
            if ($userModel->existsByUsernameOrEmail($data['username'], $data['email'])) {
                $errors[] = 'A user with that username or email already exists.';
            }

            if (empty($errors)) {
                $userModel->createStaffOrAdmin($data);
                setFlashMessage('success', $data['role'] . ' account "' . $data['username'] . '" created.');
                header('Location: ' . BASE_URL . '/admin/manage_access.php');
                exit;
            }
        }
    }
}

$users = $userModel->getAllUsers();

$pageTitle = 'Manage Technical Access - DASP';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="page-header">
    <h1>Technical Access &amp; Account Maintenance</h1>
    <p>Provision staff/administrator accounts, manage account suspension/activation, and reset passwords (Proposal Section 7.2).</p>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card">
    <h2>Create Authorized Staff or Administrator Account</h2>
    <form method="post" action="">
        <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
        <input type="hidden" name="action" value="create_staff_admin">

        <div class="grid-3">
            <div class="form-group">
                <label for="full_name">Full Name <span class="required">*</span></label>
                <input type="text" id="full_name" name="full_name" class="form-control" required>
            </div>
            <div class="form-group">
                <label for="role">Role <span class="required">*</span></label>
                <select id="role" name="role" class="form-control" required>
                    <option value="Authorized Registrar Staff">Authorized Registrar Staff</option>
                    <option value="System Administrator">System Administrator</option>
                </select>
            </div>
            <div class="form-group">
                <label for="department_or_office">Office / Unit</label>
                <input type="text" id="department_or_office" name="department_or_office" class="form-control"
                       placeholder="e.g., Office of the University Registrar">
            </div>
        </div>

        <div class="grid-3">
            <div class="form-group">
                <label for="email">Email <span class="required">*</span></label>
                <input type="email" id="email" name="email" class="form-control" required>
            </div>
            <div class="form-group">
                <label for="username">Username <span class="required">*</span></label>
                <input type="text" id="username" name="username" class="form-control" required>
            </div>
            <div class="form-group">
                <label for="password">Initial Password <span class="required">*</span></label>
                <input type="password" id="password" name="password" class="form-control" required>
            </div>
        </div>

        <button type="submit" class="btn btn-primary">Create Technical / Staff Account</button>
    </form>
</div>

<div class="card">
    <h2>All System User Accounts</h2>
    <div class="table-responsive">
        <table>
            <thead>
            <tr>
                <th>ID</th>
                <th>Name &amp; Username</th>
                <th>Role</th>
                <th>Status</th>
                <th>Access Control</th>
                <th>Password Reset</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td>#<?= (int)$u['user_id'] ?></td>
                    <td>
                        <strong><?= e($u['full_name']) ?></strong><br>
                        <small><code><?= e($u['username']) ?></code> &bull; <?= e($u['email']) ?></small>
                    </td>
                    <td><?= e($u['role']) ?></td>
                    <td>
                        <span class="badge badge-<?= strtolower(str_replace(' ', '-', $u['account_status'])) ?>">
                            <?= e($u['account_status']) ?>
                        </span>
                    </td>
                    <td>
                        <form method="post" action="">
                            <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
                            <input type="hidden" name="action" value="toggle_status">
                            <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                            <?php if ($u['account_status'] === 'Suspended'): ?>
                                <input type="hidden" name="new_status" value="Restore">
                                <button type="submit" class="btn btn-primary btn-sm">Restore</button>
                            <?php elseif ((int)$u['user_id'] !== (int)currentUserId()): ?>
                                <input type="hidden" name="new_status" value="Suspended">
                                <button type="submit" class="btn btn-secondary btn-sm"
                                        data-confirm="Suspend access for <?= e($u['username']) ?>?">
                                    Suspend
                                </button>
                            <?php else: ?>
                                <small>Current session</small>
                            <?php endif; ?>
                        </form>
                    </td>
                    <td>
                        <form method="post" action="" style="display: flex; gap: 6px; align-items: center;">
                            <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
                            <input type="hidden" name="action" value="reset_password">
                            <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                            <input type="password" name="new_password" class="form-control" style="max-width: 140px;"
                                   placeholder="New password" required>
                            <button type="submit" class="btn btn-secondary btn-sm">Reset</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
