<?php
/**
 * Controlled Session Management & CSRF Protection
 * Proposal Section 7.6 (Security: controlled sessions)
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

const SESSION_TIMEOUT_SECONDS = 1800; // 30 minutes of inactivity

/**
 * Enforce inactivity timeout on authenticated sessions.
 */
function enforceSessionTimeout(): void
{
    if (isset($_SESSION['user_id'], $_SESSION['last_activity'])) {
        if ((time() - (int)$_SESSION['last_activity']) > SESSION_TIMEOUT_SECONDS) {
            destroyControlledSession();
            setFlashMessage('warning', 'Your session expired due to inactivity. Please sign in again.');
            header('Location: ' . BASE_URL . '/auth/login.php');
            exit;
        }
    }
    if (isset($_SESSION['user_id'])) {
        $_SESSION['last_activity'] = time();
    }
}

/**
 * Establish an authenticated session after verifying credentials.
 */
function startAuthenticatedSession(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id']        = (int)$user['user_id'];
    $_SESSION['username']       = $user['username'];
    $_SESSION['full_name']      = $user['full_name'];
    $_SESSION['role']           = $user['role'];
    $_SESSION['account_status'] = $user['account_status'];
    $_SESSION['last_activity']  = time();
}

/**
 * Cleanly terminate the current session.
 */
function destroyControlledSession(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
    session_start();
}

/**
 * Generate or return the current CSRF token.
 */
function getCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate a submitted CSRF token.
 */
function verifyCsrfToken(?string $token): bool
{
    return isset($_SESSION['csrf_token'])
        && is_string($token)
        && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Store a one-time flash message in session.
 */
function setFlashMessage(string $type, string $message): void
{
    $_SESSION['flash_messages'][] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Retrieve and clear queued flash messages.
 */
function consumeFlashMessages(): array
{
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return $messages;
}
