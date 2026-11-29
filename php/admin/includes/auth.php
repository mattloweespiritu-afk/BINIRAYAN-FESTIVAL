<?php
/**
 * php/admin/includes/auth.php
 * ------------------------------------------------------------------
 * Put this at the very top of EVERY protected admin page:
 *     require_once __DIR__ . '/includes/auth.php';
 *
 * It connects to the database, starts the session, and:
 *  1. sends anyone who is NOT signed in to the login page;
 *  2. signs the admin out after SESSION_TIMEOUT_MINUTES (30) with no
 *     activity, and shows "Your session expired" on the login page;
 *  3. signs the admin out if the account was deleted or its password was
 *     changed somewhere else (e.g. "Forgot password" on another computer);
 *  4. otherwise remembers "the admin was active just now".
 *
 * Background JSON checks (php/admin/messages_live.php) set
 * $isJsonRequest = true before including this file. Then:
 *  - a signed-out visitor gets a JSON error (401) instead of a redirect;
 *  - the check does NOT count as activity, so an open tab that only
 *    checks for messages is still signed out after 30 minutes.
 */

require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/functions.php';

start_secure_session();

$isJsonRequest = $isJsonRequest ?? false;

// Sends the visitor to the login page (or, for a background check, tells the script where to go)
$signOutTo = function (string $loginUrl) use ($isJsonRequest): void {
    if ($isJsonRequest) {
        send_json(['error' => 'signed_out', 'login' => $loginUrl], 401);
    }
    redirect($loginUrl);
};

// 1. SECURITY (access control): only a signed-in admin has admin_id in the session
if (empty($_SESSION['admin_id'])) {
    $signOutTo('login.php');
}

// 2. SECURITY (session timeout): too long without activity? Sign out.
$lastActivity = $_SESSION['last_activity'] ?? time();
if (time() - $lastActivity > SESSION_TIMEOUT_MINUTES * 60) {
    end_admin_session();
    $signOutTo('login.php?timeout=1');
}

// 3. SECURITY: does the account still exist, with the same password?
$account = db_query($pdo, 'SELECT username, password_hash FROM admins WHERE id = ?', [$_SESSION['admin_id']])->fetch();
if (!$account) {
    end_admin_session();
    $signOutTo('login.php?signed_out=1');
}
$stamp = password_stamp($account['password_hash']);
if (!isset($_SESSION['password_stamp'])) {
    $_SESSION['password_stamp'] = $stamp;          // sessions from before this check existed
} elseif (!hash_equals($_SESSION['password_stamp'], $stamp)) {
    end_admin_session();                           // password was changed elsewhere
    $signOutTo('login.php?signed_out=1');
}
$_SESSION['admin_username'] = $account['username'];   // keeps the sidebar name up to date

// 4. Still active: restart the 30-minute clock (not for background checks)
if (!$isJsonRequest) {
    $_SESSION['last_activity'] = time();
}
