<?php
/**
 * includes/functions.php
 * ------------------------------------------------------------------
 * Small helper functions shared by the public pages and the admin pages.
 *  - e()                    : safe output (prevents XSS)
 *  - start_secure_session() : starts a PHP session with safe cookie settings
 *  - csrf_field() / verify_csrf() : protects forms from CSRF attacks
 *  - set_flash() / show_flash()   : one-time success / error messages
 *  - upload_image() / delete_uploaded_image() : safe image uploads
 *  - is_valid_date() / is_valid_time() / format_date() : date helpers
 *  - login_lock_minutes() / record_failed_login() / clear_failed_logins() : login lockout
 *  - is_admin_code()        : checks the admin code (sign up / forgot password)
 *  - send_json()            : replies with data for the HTML pages
 */

// ==================================================================
//  ADMIN SECURITY SETTINGS (change the numbers here, e.g. for testing)
// ==================================================================
const MAX_LOGIN_ATTEMPTS      = 5;   // failed logins allowed...
const ATTEMPT_WINDOW_MINUTES  = 15;  // ...within this many minutes
const LOCKOUT_MINUTES         = 5;   // then the login is blocked this long
const SESSION_TIMEOUT_MINUTES = 30;  // admin is logged out after this long with no activity

// The ADMIN CODE: a secret only the festival staff know.
// It is needed to SIGN UP a new admin and to RESET a forgotten password,
// so a random visitor cannot do either.
// SECURITY: the ONLINE site sets its own secret code in includes/config.local.php
// (never uploaded to GitHub). The code below is only the XAMPP default.
if (is_file(__DIR__ . '/config.local.php')) {
    require_once __DIR__ . '/config.local.php';
}
defined('ADMIN_CODE') || define('ADMIN_CODE', 'BINIRAYAN-2026');

// Absolute path of the website folder (C:\xampp\htdocs\binirayan).
// Used so file paths work no matter which page includes this file.
define('ROOT_PATH', dirname(__DIR__));

// Folder where uploaded images are saved, and the allowed file types.
define('UPLOAD_DIR', ROOT_PATH . '/uploads/');
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5 MB in bytes
// Videos are bigger. 35 MB stays under PHP's post_max_size (40M in php.ini).
define('MAX_VIDEO_SIZE', 35 * 1024 * 1024); // 35 MB in bytes

// Gallery categories: database value => label shown to people.
// Must match the ENUM of gallery.category in database/binirayan_db.sql.
// Used by the admin dropdown AND the filter buttons on gallery.php.
// Event categories: used by the admin dropdown and the filter buttons on the Events page
const EVENT_CATEGORIES = ['Opening', 'Culture', 'Pageant', 'Sports', 'Community', 'Closing'];

const GALLERY_CATEGORIES = [
    'performances' => 'Performances',
    'heritage'     => 'Heritage',
    'community'    => 'Community',
    'festival'     => 'Festival Highlights',
];


// ==================================================================
//  DATABASE QUERIES
// ==================================================================

/**
 * SECURITY (SQL injection prevention): runs EVERY query as a prepared
 * statement. The SQL has "?" placeholders, and the values are sent
 * separately in $params, so user input can never change the SQL command.
 *
 * Example:
 *   db_query($pdo, 'DELETE FROM news WHERE id = ?', [$id]);
 */
function db_query(PDO $pdo, string $sql, array $params = []): PDOStatement
{
    $stmt = $pdo->prepare($sql);   // 1. send the SQL with placeholders
    $stmt->execute($params);       // 2. send the values separately
    return $stmt;
}


// ==================================================================
//  OUTPUT ESCAPING
// ==================================================================

/**
 * SECURITY (XSS prevention): converts special characters like < > " '
 * into harmless HTML entities before printing them.
 * Example: <script> becomes &lt;script&gt; and is shown as text, not run.
 * We use e() on EVERY value that comes from the database or the user.
 */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}


// ==================================================================
//  SESSIONS
// ==================================================================

/**
 * Starts a session with safer cookie settings.
 * A session lets the server remember the logged-in admin between pages.
 */
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    // SECURITY: refuse session IDs that the server did not create itself.
    ini_set('session.use_strict_mode', '1');

    session_set_cookie_params([
        'httponly' => true,   // SECURITY: JavaScript cannot read the session cookie
        'samesite' => 'Lax',  // SECURITY: cookie is not sent on most cross-site requests
        'secure'   => !empty($_SERVER['HTTPS']), // only over HTTPS when the site uses it
    ]);

    session_start();
}

// ==================================================================
//  LOGIN LOCKOUT (rate limiting) — uses the login_attempts table
// ==================================================================

/**
 * The visitor's IP address. We only trust REMOTE_ADDR (set by the
 * server), never headers like X-Forwarded-For, which anyone can fake.
 */
function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
}

/**
 * How many minutes this IP must still wait before trying again.
 * 0 = not locked. Locked when there are MAX_LOGIN_ATTEMPTS or more
 * failed logins in the last ATTEMPT_WINDOW_MINUTES, and the newest one
 * was less than LOCKOUT_MINUTES ago.
 */
function login_lock_minutes(PDO $pdo, string $ip): int
{
    // Times are made in PHP (Asia/Manila, set in db.php) so they match what we store.
    $windowStart = date('Y-m-d H:i:s', time() - ATTEMPT_WINDOW_MINUTES * 60);

    $row = db_query(
        $pdo,
        'SELECT COUNT(*) AS total, MAX(attempted_at) AS newest FROM login_attempts
         WHERE ip_address = ? AND attempted_at >= ?',
        [$ip, $windowStart]
    )->fetch();

    if ((int) $row['total'] < MAX_LOGIN_ATTEMPTS) {
        return 0;
    }

    $unlockAt = strtotime($row['newest']) + LOCKOUT_MINUTES * 60;
    $secondsLeft = $unlockAt - time();

    return $secondsLeft > 0 ? (int) ceil($secondsLeft / 60) : 0;
}

/** Saves one failed login, and cleans up attempts older than 1 day. */
function record_failed_login(PDO $pdo, string $ip): void
{
    db_query($pdo, 'INSERT INTO login_attempts (ip_address, attempted_at) VALUES (?, ?)', [$ip, date('Y-m-d H:i:s')]);
    db_query($pdo, 'DELETE FROM login_attempts WHERE attempted_at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
}

/**
 * Checks the admin code typed on the sign-up / forgot-password pages.
 * hash_equals() compares in constant time, so the code can't be guessed
 * by measuring how long the check takes.
 */
function is_admin_code(string $typed): bool
{
    return hash_equals(ADMIN_CODE, trim($typed));
}

/**
 * FESTIVAL STATUS — used by the homepage countdown AND the admin dashboard,
 * so both always show the same thing. The festival = the events table.
 *
 * Returns:
 *   'state' => 'upcoming' | 'ongoing' | 'over'
 *   'start' => first upcoming event, e.g. '2026-12-20 08:00:00' (null when over)
 *   'days'  => calendar days until that event (0 = today)
 *   'next'  => "Title, Dec 15, 2:00 PM" of the next event
 *
 * Rules:
 *   - no event from today on                              -> 'over'
 *   - an event today, or one in the last 7 days with more
 *     still to come (a day between events)                -> 'ongoing'
 *   - otherwise                                           -> 'upcoming'
 */
function festival_status(PDO $pdo): array
{
    $today = date('Y-m-d');

    $next = db_query(
        $pdo,
        'SELECT title, event_date, event_time FROM events WHERE event_date >= ? ORDER BY event_date ASC, event_time IS NULL ASC, event_time ASC LIMIT 1',
        [$today]
    )->fetch();

    if (!$next) {
        return ['state' => 'over', 'start' => null, 'days' => null];
    }

    $lastPast = db_query($pdo, 'SELECT MAX(event_date) FROM events WHERE event_date < ?', [$today])->fetchColumn();

    $days      = (int) (new DateTime($today))->diff(new DateTime($next['event_date']))->days;
    $daysSince = $lastPast ? (int) (new DateTime($lastPast))->diff(new DateTime($today))->days : null;
    $ongoing   = $days === 0 || ($daysSince !== null && $daysSince <= 7);

    return [
        'state' => $ongoing ? 'ongoing' : 'upcoming',
        'start' => $next['event_date'] . ' ' . ($next['event_time'] ?? '00:00:00'),
        'days'  => $days,
        'next'  => $next['title'] . ', ' . format_date($next['event_date'], 'M j') . ', ' . format_time($next['event_time']),
    ];
}

/** After a correct login, forget this IP's failed attempts. */
function clear_failed_logins(PDO $pdo, string $ip): void
{
    db_query($pdo, 'DELETE FROM login_attempts WHERE ip_address = ?', [$ip]);
}


/**
 * Sends data to the browser as JSON and stops the script.
 * Used by the files in php/ that the HTML pages ask for data.
 * The HTML page's JavaScript reads this JSON and builds the cards.
 */
function send_json(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff'); // SECURITY: the browser must treat it as data only
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Fully ends the admin's session (used by logout AND by the timeout):
 *  1. empty the session data
 *  2. delete the session cookie in the browser
 *  3. destroy the session on the server
 */
function end_admin_session(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }

    session_destroy();
}

/**
 * A short fingerprint of the admin's password hash, kept in the session.
 * When the password changes (profile page or "Forgot password"), the
 * fingerprint in the database no longer matches, so includes/auth.php
 * signs out every old session of that account.
 */
function password_stamp(string $passwordHash): string
{
    return hash('sha256', $passwordHash);
}

/**
 * Links that open a ready-to-send reply email for a visitor's message.
 * XAMPP can't send email itself, so the admin presses Send in Gmail
 * (or in their own email app). Every part is URL-encoded.
 * Returns ['gmail' => 'https://mail.google.com/...', 'mailto' => 'mailto:...'].
 */
function reply_email_links(array $msg, string $replyText): array
{
    $subject = 'Re: ' . $msg['subject'] . ' (Binirayan Festival)';
    $quote   = mb_substr($msg['message'], 0, 500);   // keep the link a safe length
    $body    = $replyText . "\n\n----\nOn " . format_date($msg['created_at'], 'M j, Y g:i A')
             . ', ' . $msg['name'] . " wrote:\n" . $quote;

    return [
        'gmail'  => 'https://mail.google.com/mail/?view=cm&fs=1'
                  . '&to=' . rawurlencode($msg['email'])
                  . '&su=' . rawurlencode($subject)
                  . '&body=' . rawurlencode($body),
        'mailto' => 'mailto:' . rawurlencode($msg['email'])
                  . '?subject=' . rawurlencode($subject)
                  . '&body=' . rawurlencode($body),
    ];
}

// ==================================================================
//  SENDING EMAIL (admin replies) with PHPMailer + Gmail
//  Settings live in includes/config.local.php (private, not on GitHub):
//      MAIL_USER         the Gmail address that sends the replies
//      MAIL_APP_PASSWORD a Gmail "App Password" (16 letters, NOT the Gmail password)
//  Without those settings the admin falls back to opening Gmail in the browser.
// ==================================================================
const MAIL_FROM_NAME = 'Binirayan Festival';   // the sender name visitors see

/** True when the website can send email by itself. */
function mail_is_configured(): bool
{
    return defined('MAIL_USER') && defined('MAIL_APP_PASSWORD') && MAIL_USER !== '' && MAIL_APP_PASSWORD !== '';
}

/**
 * Emails the admin's reply to the visitor, as "Binirayan Festival".
 * Tries Gmail on port 587 (STARTTLS) first, then 465 (SSL).
 * Returns '' when it was sent, or a short error message.
 */
function send_reply_email(array $msg, string $replyText): string
{
    require_once __DIR__ . '/vendor/PHPMailer/Exception.php';
    require_once __DIR__ . '/vendor/PHPMailer/PHPMailer.php';
    require_once __DIR__ . '/vendor/PHPMailer/SMTP.php';

    $body = $replyText . "\n\n----\nOn " . format_date($msg['created_at'], 'M j, Y g:i A')
          . ', ' . $msg['name'] . " wrote:\n" . $msg['message']
          . "\n\n--\n" . MAIL_FROM_NAME . "\nAntique, Philippines";

    $lastError = 'not tried';
    foreach ([[587, PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS], [465, PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS]] as [$port, $security]) {
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);   // true = throw errors we can catch
        try {
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = MAIL_USER;
            $mail->Password   = MAIL_APP_PASSWORD;
            $mail->SMTPSecure = $security;
            $mail->Port       = $port;
            $mail->Timeout    = 15;
            $mail->CharSet    = 'UTF-8';

            $mail->setFrom(MAIL_USER, MAIL_FROM_NAME);           // shown as "Binirayan Festival"
            $mail->addReplyTo(MAIL_USER, MAIL_FROM_NAME);
            $mail->addAddress($msg['email'], $msg['name']);       // the visitor
            $mail->Subject = 'Re: ' . $msg['subject'] . ' (' . MAIL_FROM_NAME . ')';
            $mail->Body    = $body;                               // plain text, so no HTML injection

            $mail->send();
            return '';
        } catch (PHPMailer\PHPMailer\Exception $e) {
            $lastError = $mail->ErrorInfo;
            error_log("Reply email failed on port $port: " . $lastError);   // details only in the log
        }
    }
    return $lastError;
}

/** Sends the browser to another page and stops the script. */
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}


// ==================================================================
//  CSRF PROTECTION
//  CSRF = Cross-Site Request Forgery: another website tricking the
//  admin's browser into submitting one of our forms (e.g. "delete").
//  Fix: every form carries a secret random token stored in the session.
//  A forged form from another site cannot know this token.
// ==================================================================

/** Returns this session's CSRF token, creating it the first time. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        // random_bytes() is cryptographically secure randomness
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Prints the hidden input that goes inside every <form method="post">. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Checks the submitted token. If it is missing or wrong, the action is
 * cancelled and the user is sent back with an error message.
 */
function verify_csrf(string $redirectTo): void
{
    $sent = $_POST['csrf_token'] ?? '';

    // hash_equals() compares safely (same time for every comparison)
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        set_flash('error', 'Your session expired or the form was invalid. Please try again.');
        redirect($redirectTo);
    }
}


// ==================================================================
//  FLASH MESSAGES (shown once after an action, then removed)
// ==================================================================

/** $type is 'success' or 'error'. */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/** Prints the flash message (if any) and removes it from the session. */
function show_flash(): string
{
    if (empty($_SESSION['flash'])) {
        return '';
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    $isSuccess = $flash['type'] === 'success';
    $classes = $isSuccess
        ? 'bg-seaBlue/10 border-seaBlue text-seaBlue'
        : 'bg-deepRed/10 border-deepRed text-deepRed';

    // data-confetti tells js/festive.js to drop confetti (admin pages only)
    return '<div role="' . ($isSuccess ? 'status' : 'alert') . '" '
         . ($isSuccess ? 'data-confetti ' : '')
         . 'class="mb-6 rounded-xl border-l-4 px-5 py-4 text-sm font-semibold ' . $classes . '">'
         . e($flash['message'])
         . '</div>';
}


// ==================================================================
//  IMAGE UPLOADS
// ==================================================================

/**
 * Validates and saves one uploaded image.
 *
 * SECURITY checks, in order:
 *  1. The upload itself succeeded.
 *  2. File size is 5 MB or less.
 *  3. The extension is jpg, jpeg, png or webp.
 *  4. The REAL file type (read from the file's content with finfo,
 *     not the name the user chose) is a JPEG, PNG or WebP image.
 *  5. getimagesize() can read it as an actual image.
 *  6. It gets a brand-new random file name, so users can't overwrite
 *     files or upload something like "shell.php.jpg".
 *
 * Returns ['ok' => true, 'path' => 'uploads/xxx.jpg']
 *      or ['ok' => false, 'error' => 'message'].
 */
function upload_image(array $file, string $prefix): array
{
    // Allowed real types => the extension we will save them with
    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];

    // 1. Upload errors reported by PHP
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            return ['ok' => false, 'error' => 'The image is larger than 5 MB.'];
        }
        return ['ok' => false, 'error' => 'The image could not be uploaded. Please try again.'];
    }

    // 2. Size limit
    if ($file['size'] > MAX_UPLOAD_SIZE) {
        return ['ok' => false, 'error' => 'The image is larger than 5 MB.'];
    }

    // 3. Extension check
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, $allowedExtensions, true)) {
        return ['ok' => false, 'error' => 'Only JPG, JPEG, PNG and WebP images are allowed.'];
    }

    // 4. Real file type from the file content
    $finfo    = new finfo(FILEINFO_MIME_TYPE);
    $realType = $finfo->file($file['tmp_name']);
    if (!isset($allowedTypes[$realType])) {
        return ['ok' => false, 'error' => 'That file is not a real JPG, PNG or WebP image.'];
    }

    // 5. Make sure it can be read as an image
    if (@getimagesize($file['tmp_name']) === false) {
        return ['ok' => false, 'error' => 'That file is not a valid image.'];
    }

    // 6. Unique, random file name, e.g. news_20261124_5f2a9c1e8b7d4a36.jpg
    $newName = $prefix . '_' . date('Ymd') . '_' . bin2hex(random_bytes(8)) . '.' . $allowedTypes[$realType];

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    // move_uploaded_file() only works on files that really came from an upload form
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $newName)) {
        return ['ok' => false, 'error' => 'The image could not be saved on the server.'];
    }

    // Path saved in the database (relative to the website root)
    return ['ok' => true, 'path' => 'uploads/' . $newName];
}

/**
 * Checks and saves an uploaded VIDEO (same steps as upload_image above).
 * Returns ['ok' => true, 'path' => 'uploads/video_....mp4']
 *      or ['ok' => false, 'error' => 'message for the admin'].
 */
function upload_video(array $file): array
{
    // Allowed real types => the extension we will save them with
    $allowedTypes = [
        'video/mp4'  => 'mp4',
        'video/webm' => 'webm',
    ];
    $allowedExtensions = ['mp4', 'webm'];

    // 1. Upload errors reported by PHP
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            return ['ok' => false, 'error' => 'The video is larger than 35 MB.'];
        }
        return ['ok' => false, 'error' => 'The video could not be uploaded. Please try again.'];
    }

    // 2. Size limit
    if ($file['size'] > MAX_VIDEO_SIZE) {
        return ['ok' => false, 'error' => 'The video is larger than 35 MB.'];
    }

    // 3. Extension check
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, $allowedExtensions, true)) {
        return ['ok' => false, 'error' => 'Only MP4 and WebM videos are allowed.'];
    }

    // 4. Real file type from the file content (a renamed .exe is rejected here)
    $finfo    = new finfo(FILEINFO_MIME_TYPE);
    $realType = $finfo->file($file['tmp_name']);
    if (!isset($allowedTypes[$realType])) {
        return ['ok' => false, 'error' => 'That file is not a real MP4 or WebM video.'];
    }

    // 5. Unique, random file name, e.g. video_20261130_5f2a9c1e8b7d4a36.mp4
    $newName = 'video_' . date('Ymd') . '_' . bin2hex(random_bytes(8)) . '.' . $allowedTypes[$realType];

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $newName)) {
        return ['ok' => false, 'error' => 'The video could not be saved on the server.'];
    }

    return ['ok' => true, 'path' => 'uploads/' . $newName];
}

/**
 * Path of a saved photo/video as seen from an admin page (php/admin/).
 * A full web address ("https://...") is kept as it is.
 */
function admin_media_url(string $path): string
{
    return preg_match('#^https?://#', $path) ? $path : '../../' . $path;
}

/** True when the form's file input actually contains a file. */
function has_upload(string $inputName): bool
{
    return isset($_FILES[$inputName]) && $_FILES[$inputName]['error'] !== UPLOAD_ERR_NO_FILE;
}

/**
 * Deletes an uploaded file (image or video) from the uploads/ folder.
 * SECURITY: only files inside uploads/ can be deleted. The original
 * sample photos in images/photos/ are never touched, and basename()
 * removes any "../" tricks from the path.
 */
function delete_uploaded_image(?string $path): void
{
    if (!$path || strpos($path, 'uploads/') !== 0) {
        return;
    }

    $fullPath = UPLOAD_DIR . basename($path);
    if (is_file($fullPath)) {
        unlink($fullPath);
    }
}


// ==================================================================
//  VALIDATION AND FORMATTING
// ==================================================================

/** True for a real calendar date in YYYY-MM-DD format (rejects 2026-02-31). */
function is_valid_date(string $date): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d !== false && $d->format('Y-m-d') === $date;
}

/** True for a time like 08:00 or 08:00:00 (24-hour, from <input type="time">). */
function is_valid_time(string $time): bool
{
    return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $time);
}

/** "2026-12-01" -> "Dec 1, 2026" (or any other PHP date format). */
function format_date(string $date, string $format = 'M j, Y'): string
{
    return date($format, strtotime($date));
}

/** "17:00:00" -> "5:00 PM" */
function format_time(?string $time): string
{
    // No start time saved yet (NULL) -> "Time TBA"
    return ($time === null || $time === '') ? 'Time TBA' : date('g:i A', strtotime($time));
}

/**
 * Event start as an ISO date-time with the Philippine time zone,
 * e.g. "2026-12-15T14:00:00+08:00". Null when the time is TBA.
 */
function event_start_iso(string $date, ?string $time): ?string
{
    return ($time === null || $time === '') ? null : date('Y-m-d\TH:i:sP', strtotime($date . ' ' . $time));
}

/** Text length that counts "ñ" as 1 character. */
function text_length(string $text): int
{
    return mb_strlen($text, 'UTF-8');
}
