<?php
/**
 * php/admin/forgot_password.php  —  RESET A FORGOTTEN PASSWORD
 * ------------------------------------------------------------------
 * Opened from "Forgot password?" on the Admin Portal.
 *
 * XAMPP on a laptop cannot send e-mails, so instead of a reset link
 * the admin proves who they are with the ADMIN CODE (set in
 * includes/functions.php), then chooses a new password.
 *
 * Flow:
 *   1. Type your username, the admin code and a new password (twice).
 *   2. The server checks the username AND the code.
 *   3. The new password is saved as a hash (password_hash).
 *   4. Redirect to the login page: "Password changed. Please sign in."
 *
 * SECURITY:
 *  - Wrong username or code -> the same message, so nobody can find out
 *    which usernames exist.
 *  - Wrong tries count toward the same 5-try lockout as the login page.
 *  - CSRF token on the form; prepared statements for every query.
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

start_secure_session();

// Already signed in? Go to the dashboard.
if (!empty($_SESSION['admin_id'])) {
    redirect('dashboard.php');
}

$ip          = client_ip();
$errors      = [];
$username    = '';
$lockMinutes = login_lock_minutes($pdo, $ip);   // 0 = not locked

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $lockMinutes === 0) {
    verify_csrf('forgot_password.php');

    $username = trim($_POST['username'] ?? '');
    $code     = $_POST['admin_code'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    // 1. Check the new password first
    if (strlen($password) < 8) {
        $errors[] = 'New password must be at least 8 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'The two passwords do not match.';
    }

    // 2. Check who it is: the username must exist AND the code must be right
    if (!$errors) {
        $admin = db_query($pdo, 'SELECT id FROM admins WHERE username = ?', [$username])->fetch();

        if (!$admin || !is_admin_code($code)) {
            // SECURITY: one message for both cases
            $errors[] = 'Username or admin code is incorrect.';
            record_failed_login($pdo, $ip);
            $lockMinutes = login_lock_minutes($pdo, $ip);
        } else {
            // 3. Save the NEW password as a hash
            $hash = password_hash($password, PASSWORD_DEFAULT);
            db_query($pdo, 'UPDATE admins SET password_hash = ? WHERE id = ?', [$hash, $admin['id']]);

            set_flash('success', 'Password changed. Please sign in with your new password.');
            redirect('login.php');
        }
    }
}

$logo       = '../../images/logo/ChatGPT Image Apr 2, 2026, 10_10_58 PM.webp';
$inputClass = 'w-full border border-gold/20 bg-white p-3.5 rounded-xl focus:outline-none focus:ring-2 focus:ring-gold/40';
$labelClass = 'block text-xs font-bold uppercase tracking-[0.14em] mb-2 text-brown';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Forgot Password | Binirayan Festival</title>
    <link rel="icon" type="image/webp" href="<?= e($logo) ?>" />

    <script src="https://cdn.tailwindcss.com"></script>
    <script src="../../js/tailwind-config.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="../../css/style.css?v=39" />
    <link rel="stylesheet" href="../../css/festive.css?v=39" />
    <link rel="stylesheet" href="../../css/admin.css?v=39" />
</head>
<body class="admin-body bg-sand text-charcoal font-sans min-h-screen flex flex-col items-center justify-center px-5 py-12">

    <div class="banderitas banderitas--short" aria-hidden="true"></div>

    <main class="w-full max-w-md bg-white rounded-[1.75rem] shadow-2xl border border-gold/15 overflow-hidden">
        <div class="patadyong-band"></div>

        <div class="p-8 md:p-10">
            <div class="flex items-center gap-3 mb-7">
                <div class="w-12 h-12 bg-gold rounded-full overflow-hidden border-2 border-white shadow-lg shrink-0">
                    <img src="<?= e($logo) ?>" alt="Binirayan Logo" class="w-full h-full object-cover">
                </div>
                <div>
                    <div class="font-serif font-bold leading-none tracking-wider text-xl text-brown">BINIRAYAN</div>
                    <p class="text-orange text-xs mt-1">Admin Portal</p>
                </div>
            </div>

            <h1 class="festive-heading font-serif text-3xl text-brown">Reset your password</h1>
            <p class="text-charcoal/70 text-sm mt-1 mb-6">Enter your username and the admin code, then choose a new password.</p>

            <?php if ($lockMinutes > 0): ?>
                <div role="alert" class="mb-6 rounded-xl border-l-4 border-deepRed bg-deepRed/10 text-deepRed px-5 py-4 text-sm font-semibold">
                    Too many attempts. Try again in <?= $lockMinutes ?> <?= $lockMinutes === 1 ? 'minute' : 'minutes' ?>.
                </div>
            <?php elseif ($errors): ?>
                <div role="alert" class="mb-6 rounded-xl border-l-4 border-deepRed bg-deepRed/10 text-deepRed px-5 py-4 text-sm">
                    <ul class="list-disc pl-4 space-y-1">
                        <?php foreach ($errors as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post" action="forgot_password.php" class="space-y-5">
                <?= csrf_field() ?>

                <div>
                    <label for="username" class="<?= $labelClass ?>">Username</label>
                    <input id="username" name="username" type="text" required autocomplete="username"
                           value="<?= e($username) ?>" class="<?= $inputClass ?>">
                </div>

                <div>
                    <label for="admin_code" class="<?= $labelClass ?>">Admin code</label>
                    <input id="admin_code" name="admin_code" type="password" required autocomplete="off"
                           class="<?= $inputClass ?>">
                </div>

                <div>
                    <label for="password" class="<?= $labelClass ?>">New password</label>
                    <input id="password" name="password" type="password" required minlength="8"
                           autocomplete="new-password" class="<?= $inputClass ?>">
                    <p class="text-xs text-charcoal/70 mt-1.5">At least 8 characters.</p>
                </div>

                <div>
                    <label for="confirm_password" class="<?= $labelClass ?>">Confirm new password</label>
                    <input id="confirm_password" name="confirm_password" type="password" required minlength="8"
                           autocomplete="new-password" class="<?= $inputClass ?>">
                </div>

                <button type="submit" class="btn-festive w-full bg-deepRed text-white py-4 rounded-xl font-semibold hover:bg-brown transition-all duration-300">
                    Change password
                </button>
            </form>

            <div class="mt-7 pt-5 border-t border-gold/15 text-sm">
                <a href="login.php" class="text-seaBlue hover:text-orange font-semibold transition">&larr; Back to sign in</a>
            </div>
        </div>
    </main>

    <!-- Eye button to show/hide passwords -->
    <script src="../../js/password-toggle.js?v=39"></script>
</body>
</html>
