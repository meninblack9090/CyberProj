<?php
// ============================================================
//  db.php — Database Connection
//  Connects to MySQL via PDO (secure, prepared statements)
// ============================================================

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'secureauth_db');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
define('DB_CHARSET', getenv('DB_CHARSET') ?: 'utf8mb4');

// PEPPER — Secret value hardcoded here, NEVER stored in database
// In production, store this in an environment variable (.env)
define('PEPPER', 'Cx9#mZ2@qP!rN7$v');

// PDO connection with error handling
function getDB(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Show friendly error (don't expose raw DB errors to users)
            die("Database connection failed. Please check your XAMPP MySQL service is running.");
        }
    }

    return $pdo;
}
?>
