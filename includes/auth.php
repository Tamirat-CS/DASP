<?php
/**
 * Role-Based Access Control Helpers
 * Proposal Section 7.2 & 7.7
 * Roles: Alumnus, Authorized Registrar Staff, System Administrator
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/validation.php';

function isLoggedIn(): bool
{
    return isset($_SESSION['user_id'], $_SESSION['role']);
}

function currentUserId(): ?int
{
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

function currentUserRole(): ?string
{
    return $_SESSION['role'] ?? null;
}

/**
 * Return the home dashboard URL for a given role.
 */
function dashboardUrlForRole(string $role): string
{
    return match ($role) {
        'Alumnus'                    => BASE_URL . '/alumni/dashboard.php',
        'Authorized Registrar Staff' => BASE_URL . '/staff/dashboard.php',
        'System Administrator'       => BASE_URL . '/admin/dashboard.php',
        default                      => BASE_URL . '/index.php',
    };
}

/**
 * Require the user to be signed in; optionally restrict to specific roles.
 */
function requireAuth(array $allowedRoles = []): void
{
    enforceSessionTimeout();

    if (!isLoggedIn()) {
        setFlashMessage('warning', 'Please sign in to access that page.');
        header('Location: ' . BASE_URL . '/auth/login.php');
        exit;
    }

    // Refresh account_status from database to ensure suspended or newly matched users take effect immediately.
    $pdo = getDbConnection();
    $stmt = $pdo->prepare('SELECT role, account_status, full_name FROM user_accounts WHERE user_id = :uid LIMIT 1');
    $stmt->execute([':uid' => currentUserId()]);
    $fresh = $stmt->fetch();

    if (!$fresh) {
        destroyControlledSession();
        setFlashMessage('error', 'Account record no longer exists.');
        header('Location: ' . BASE_URL . '/auth/login.php');
        exit;
    }

    if ($fresh['account_status'] === 'Suspended') {
        destroyControlledSession();
        setFlashMessage('error', 'Your account is currently suspended. Contact the system administrator.');
        header('Location: ' . BASE_URL . '/auth/login.php');
        exit;
    }

    $_SESSION['role']           = $fresh['role'];
    $_SESSION['account_status'] = $fresh['account_status'];
    $_SESSION['full_name']      = $fresh['full_name'];

    if (!empty($allowedRoles) && !in_array($fresh['role'], $allowedRoles, true)) {
        http_response_code(403);
        setFlashMessage('error', 'Access denied: you do not have permission to view that section.');
        header('Location: ' . dashboardUrlForRole($fresh['role']));
        exit;
    }
}

/**
 * Redirect authenticated users away from guest-only pages (e.g., login/register).
 */
function redirectIfAuthenticated(): void
{
    enforceSessionTimeout();
    if (isLoggedIn()) {
        header('Location: ' . dashboardUrlForRole((string)currentUserRole()));
        exit;
    }
}
