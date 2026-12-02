<?php
/**
 * includes/db.php
 * ------------------------------------------------------------------
 * Connects to the MySQL database using PDO.
 * Every page that needs the database does:  require_once 'includes/db.php';
 * and then uses the $pdo variable.
 */

// ==================================================================
//  DATABASE SETTINGS
//  ONLINE HOST: the host's settings are in includes/config.local.php
//  (copy config.local.example.php). That file is NOT uploaded to
//  GitHub, so the hosting password stays private.
//  XAMPP: there is no config.local.php, so the defaults below are used.
// ==================================================================
if (is_file(__DIR__ . '/config.local.php')) {
    require_once __DIR__ . '/config.local.php';
}
defined('DB_HOST') || define('DB_HOST', 'localhost');
defined('DB_NAME') || define('DB_NAME', 'binirayan_db');
defined('DB_USER') || define('DB_USER', 'root');
defined('DB_PASS') || define('DB_PASS', '');          // XAMPP's root user has no password by default

// Use Philippine time for dates (e.g. "upcoming events", message times)
date_default_timezone_set('Asia/Manila');

// DSN = "Data Source Name": tells PDO which driver, server and database to use.
// charset=utf8mb4 keeps special characters (like ñ in Antiqueño) correct.
$dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';

$options = [
    // SECURITY / DEBUGGING: throw an exception when a query fails,
    // so errors are never silently ignored.
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,

    // Return rows as associative arrays: $row['title'] instead of $row[0].
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,

    // SECURITY: use REAL prepared statements in MySQL (not emulated),
    // so user input is always sent separately from the SQL command.
    // This is what prevents SQL injection.
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    // SECURITY: never show the real error to visitors, because it can
    // reveal the database name, username or server details.
    // The real error is written to the PHP error log instead.
    error_log('Database connection failed: ' . $e->getMessage());

    http_response_code(500);
    exit('<div style="font-family:sans-serif;max-width:560px;margin:80px auto;padding:24px;'
       . 'border-left:4px solid #8C2F1B;background:#F2E3C6;color:#1F2937;">'
       . '<h2 style="margin-top:0;color:#8C2F1B;">The website can&rsquo;t reach the database</h2>'
       . '<p>On XAMPP: make sure <strong>MySQL</strong> is running and <strong>binirayan_db</strong> '
       . 'has been imported in phpMyAdmin. Online: check the settings in includes/config.local.php.</p></div>');
}
