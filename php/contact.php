<?php
/**
 * php/contact.php — handles the Contact form (html/contact.html)
 * ------------------------------------------------------------------
 * GET  -> sends a CSRF token, so the form can prove it came from our page.
 * POST -> checks the token, validates every field on the server, then
 *         CREATEs a row in the "messages" table. The admin reads it in
 *         php/admin/messages.php.
 *
 * Replies are JSON. js/contact.js shows the result under the form.
 *   success: { "ok": true,  "message": "Thank you, ..." }
 *   errors : { "ok": false, "message": "...", "errors": { "email": "..." } }
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

start_secure_session(); // the CSRF token is kept in the session

// ---------- GET: give the page its CSRF token ----------
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_json(['token' => csrf_token()]);
}

// ---------- POST: a message was sent ----------

// SECURITY (CSRF): the token sent with the form must match the one in the session
$sentToken = $_POST['csrf_token'] ?? '';
if (!is_string($sentToken) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $sentToken)) {
    send_json(['ok' => false, 'message' => 'Your session expired. Refresh the page and send your message again.', 'errors' => []], 403);
}

// The only subjects the form accepts (whitelist)
$subjects = ['General Information', 'Event Schedule', 'Venue & Access', 'Festival Activities'];

$name    = trim((string) ($_POST['name'] ?? ''));
$email   = trim((string) ($_POST['email'] ?? ''));
$subject = (string) ($_POST['subject'] ?? '');
$message = trim((string) ($_POST['message'] ?? ''));

// ---------- Server-side validation (the real check; the browser check is only a convenience) ----------
$errors = [];

if ($name === '') {
    $errors['name'] = 'Enter your name.';
} elseif (text_length($name) > 100) {
    $errors['name'] = 'Name must be 100 characters or less.';
}

if ($email === '') {
    $errors['email'] = 'Enter your email address.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
    $errors['email'] = 'Enter a valid email address, like name@example.com.';
}

if (!in_array($subject, $subjects, true)) {
    $errors['subject'] = 'Choose an inquiry type.';
}

if ($message === '') {
    $errors['message'] = 'Write your message.';
} elseif (text_length($message) > 2000) {
    $errors['message'] = 'Message must be 2000 characters or less.';
}

if ($errors) {
    send_json(['ok' => false, 'message' => "Your message wasn't sent. Please fix the highlighted fields below.", 'errors' => $errors], 422);
}

// ---------- CREATE (prepared statement) ----------
db_query(
    $pdo,
    'INSERT INTO messages (name, email, subject, message) VALUES (?, ?, ?, ?)',
    [$name, $email, $subject, $message]
);

send_json(['ok' => true, 'message' => 'Thank you, ' . $name . '. Your message was sent. We will reply to ' . $email . '.']);
