<?php
/**
 * php/admin/logout.php
 * ------------------------------------------------------------------
 * Signs the admin out.
 * Only accepts POST with a valid CSRF token (sent by the sidebar's
 * "Log out" button), so another website can't log the admin out.
 */

require_once __DIR__ . '/../../includes/functions.php';

start_secure_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('dashboard.php');
}

verify_csrf('dashboard.php');

// Clear the session data, delete the cookie, destroy the session
end_admin_session();

redirect('login.php?logout=1');
