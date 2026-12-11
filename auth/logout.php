<?php
/**
 * Sign Out / End Controlled Session
 * Proposal Section 7.6
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';

destroyControlledSession();
setFlashMessage('info', 'You have signed out safely.');
header('Location: ' . BASE_URL . '/auth/login.php');
exit;
