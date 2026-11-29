<?php
/**
 * php/admin/create_admin.php  —  SIGN UP (create an admin account)
 * ------------------------------------------------------------------
 * Opened from "Create an admin account" on the Admin Portal.
 *
 * Flow:
 *   1. Fill in username, password, confirm password and the ADMIN CODE.
 *   2. The server checks everything (validation below).
 *   3. The password is saved as a hash (password_hash), never as plain text.
 *   4. Redirect to the login page with "Account created. Please sign in."
 *
 * SECURITY:
 *  - The ADMIN CODE (set in includes/functions.php) is required, so a
 *    random visitor can't make themselves an admin.
 *  - Wrong codes count toward the same 5-try lockout as the login page.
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
    verify_csrf('create_admin.php');

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';
    $code     = $_POST['admin_code'] ?? '';

    // Server-side validation
    if (!preg_match('/^[A-Za-z0-9_]{3,50}$/', $username)) {
        $errors[] = 'Username must be 3–50 characters: letters, numbers or underscore only.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'The two passwords do not match.';
    }

    if (!is_admin_code($code)) {
        $errors[] = 'The admin code is incorrect.';
        record_failed_login($pdo, $ip);              // counts toward the lockout
        $lockMinutes = login_lock_minutes($pdo, $ip);
    }

    // Is the username already taken? (prepared statement)
    if (!$errors) {
        $taken = db_query($pdo, 'SELECT COUNT(*) FROM admins WHERE username = ?', [$username])->fetchColumn();
        if ($taken > 0) {
            $errors[] = 'That username is already taken. Choose another one.';
        }
    }

    if (!$errors) {
        // SECURITY: password_hash() turns the password into a one-way hash
        // (bcrypt with a random salt). Even we can't read the original password.
        $hash = password_hash($password, PASSWORD_DEFAULT);
        db_query($pdo, 'INSERT INTO admins (username, password_hash) VALUES (?, ?)', [$username, $hash]);

        // Post/Redirect/Get: go to the portal with a one-time message
        set_flash('success', 'Admin account created. Please sign in.');
        redirect('login.php');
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
    <title>Create Admin Account | Binirayan Festival</title>
    <link rel="icon" type="image/webp" href="<?= e($logo) ?>" />

    <script src="https://cdn.tailwindcss.com"></script>
    <script src="../../js/tailwind-config.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="../../css/style.css?v=31" />
    <link rel="stylesheet" href="../../css/festive.css?v=31" />
    <link rel="stylesheet" href="../../css/admin.css?v=31" />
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

            <h1 class="festive-heading font-serif text-3xl text-brown">Create an admin account</h1>
            <p class="text-charcoal/70 text-sm mt-1 mb-6">For festival staff. You need the admin code to sign up.</p>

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

            <form method="post" action="create_admin.php" class="space-y-5">
                <?= csrf_field() ?>

                <div>
                    <label for="username" class="<?= $labelClass ?>">Username</label>
                    <input id="username" name="username" type="text" required minlength="3" maxlength="50"
                           pattern="[A-Za-z0-9_]{3,50}" autocomplete="username"
                           value="<?= e($username) ?>" class="<?= $inputClass ?>">
                    <p class="text-xs text-charcoal/70 mt-1.5">Letters, numbers or underscore.</p>
                </div>

                <div>
                    <label for="password" class="<?= $labelClass ?>">Password</label>
                    <input id="password" name="password" type="password" required minlength="8"
                           autocomplete="new-password" class="<?= $inputClass ?>">
                    <p class="text-xs text-charcoal/70 mt-1.5">At least 8 characters.</p>
                </div>

                <div>
                    <label for="confirm_password" class="<?= $labelClass ?>">Confirm password</label>
                    <input id="confirm_password" name="confirm_password" type="password" required minlength="8"
                           autocomplete="new-password" class="<?= $inputClass ?>">
                </div>

                <div>
                    <label for="admin_code" class="<?= $labelClass ?>">Admin code</label>
                    <input id="admin_code" name="admin_code" type="password" required autocomplete="off"
                           class="<?= $inputClass ?>">
                    <p class="text-xs text-charcoal/70 mt-1.5">Ask the festival office for the code.</p>
                </div>

                <button type="submit" class="btn-festive w-full bg-deepRed text-white py-4 rounded-xl font-semibold hover:bg-brown transition-all duration-300">
                    Create admin account
                </button>
            </form>

            <div class="mt-7 pt-5 border-t border-gold/15 text-sm">
                Already have an account?
                <a href="login.php" class="text-seaBlue hover:text-orange font-semibold transition">Sign in</a>
            </div>
        </div>
    </main>

    <!-- Eye button to show/hide passwords -->
    <script src="../../js/password-toggle.js?v=31"></script>
</body>
</html>
