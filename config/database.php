<?php
/**
 * Database Layer Configuration
 * Web-Based Digital Alumni Services Portal (DASP)
 * Proposal Section 7.1 & 10.1 (PHP + MySQL)
 */

declare(strict_types=1);

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'dasp_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

define('BASE_URL', '/DASP');
define('UPLOAD_PROOF_DIR', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'clearance_proof');
define('UPLOAD_PROFILE_DIR', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'alumni_profiles');

/**
 * Returns a shared PDO instance connected to the DASP MySQL database.
 */
function getDbConnection(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        error_log('DASP DB connection failed: ' . $e->getMessage());
        http_response_code(500);
        exit('Database connection error. Please ensure XAMPP MySQL is running and dasp_db is initialized.');
    }

    return $pdo;
}
