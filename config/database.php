<?php
// ============================================================
// Database & App Configuration
// Adjust DB_* constants for your environment.
// ============================================================

define('DB_HOST',    'localhost');
define('DB_NAME',    'qr_attendance');
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_CHARSET', 'utf8mb4');

// Set to 'production' on live server — hides errors, logs to file instead
define('APP_ENV', 'development');

// Email confirmation — requires PHP mail() or a configured SMTP relay
// Set MAIL_ENABLED to true once your server mail is working
define('MAIL_ENABLED',   false);
define('MAIL_FROM',      'noreply@mbsp.gov.my');
define('MAIL_FROM_NAME', 'MBSP QR Attendance');

// Base URL for QR code links — set to your actual server URL.
// For local dev with the built-in PHP server use the server host:port
define('BASE_URL', 'http://localhost:8000');

// Absolute path to the qrcodes directory
define('QR_DIR', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'qrcodes' . DIRECTORY_SEPARATOR);

// Error reporting: hide errors in production, show in development
if (defined('APP_ENV') && APP_ENV === 'production') {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}

function getDB(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log('DB connection error: ' . $e->getMessage());
            die('Sistem tidak dapat dihubungi. Sila cuba sebentar lagi.');
        }
    }
    return $pdo;
}
