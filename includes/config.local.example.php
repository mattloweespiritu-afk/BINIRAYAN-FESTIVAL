<?php
/**
 * includes/config.local.example.php
 * ------------------------------------------------------------------
 * For the ONLINE host only (e.g. InfinityFree):
 *   1. Copy this file and name the copy  config.local.php  (same folder).
 *   2. Fill in the 4 values from your host's "MySQL Databases" page.
 * includes/db.php reads config.local.php when it exists. On XAMPP there is
 * no config.local.php, so the XAMPP defaults are used.
 * config.local.php is listed in .gitignore, so the password never goes to GitHub.
 */
define('DB_HOST', 'sqlXXX.infinityfree.com');   // MySQL Hostname
define('DB_NAME', 'if0_XXXXXXXX_binirayan');    // MySQL Database Name
define('DB_USER', 'if0_XXXXXXXX');              // MySQL Username
define('DB_PASS', 'your-hosting-password');     // MySQL Password (keep it private)

// The secret admin code for this site (sign-up and "Forgot password").
// Use a long random code; the XAMPP default in functions.php is public on GitHub.
define('ADMIN_CODE', 'make-up-a-long-secret-code');

// Optional: let the website email admin replies itself, as "Binirayan Festival".
// MAIL_APP_PASSWORD is a Gmail App Password (myaccount.google.com/apppasswords),
// NOT the Gmail password. Leave these out to reply through Gmail in the browser.
define('MAIL_USER', 'your-address@gmail.com');
define('MAIL_APP_PASSWORD', 'abcdabcdabcdabcd');
