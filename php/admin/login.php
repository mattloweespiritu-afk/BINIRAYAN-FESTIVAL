<?php
/**
 * php/admin/login.php — THE ADMIN PORTAL
 * ------------------------------------------------------------------
 * The only door into the admin panel.
 *  - Already signed in?  -> go straight to the dashboard.
 *  - Wrong username or password -> always the same message.
 *  - 5 wrong tries from one IP within 15 minutes -> locked for 5 minutes
 *    (numbers are set at the top of includes/functions.php).
 *  - Correct login -> new session id, remember the admin, go to dashboard.
 *  - Links to "Forgot password?" (forgot_password.php) and
 *    "Create an admin account" (create_admin.php). Both need the ADMIN CODE.
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

start_secure_session();

// Already logged in? Go straight to the dashboard.
if (!empty($_SESSION['admin_id'])) {
    redirect('dashboard.php');
}

$ip          = client_ip();
$error       = '';
$username    = '';
$lockMinutes = login_lock_minutes($pdo, $ip);   // 0 = not locked

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf('login.php');

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($lockMinutes > 0) {
        // SECURITY (rate limiting): while locked, we don't even check the password.
        $error = '';
    } elseif ($username === '' || $password === '') {
        $error = 'Enter your username and password.';
    } else {
        // Prepared statement: the username is never put directly into the SQL
        $admin = db_query($pdo, 'SELECT id, username, password_hash FROM admins WHERE username = ?', [$username])->fetch();

        // SECURITY: password_verify() checks the typed password against the stored hash.
        if ($admin && password_verify($password, $admin['password_hash'])) {
            clear_failed_logins($pdo, $ip);   // forget this IP's failed tries

            // SECURITY (session fixation): a NEW session id after login
            session_regenerate_id(true);

            $_SESSION['admin_id']       = (int) $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['login_time']     = time();   // shown on the dashboard
            $_SESSION['last_activity']  = time();   // used for the 30-minute timeout
            $_SESSION['password_stamp'] = password_stamp($admin['password_hash']);   // see includes/auth.php

            redirect('dashboard.php');
        }

        // Wrong username OR wrong password: count it, then check the lock again
        record_failed_login($pdo, $ip);
        $lockMinutes = login_lock_minutes($pdo, $ip);

        // SECURITY: the same message for both cases, so nobody can find out
        // which usernames exist.
        $error = $lockMinutes > 0 ? '' : 'Invalid username or password.';
    }
}

$logo = '../../images/logo/ChatGPT Image Apr 2, 2026, 10_10_58 PM.webp';

// Styles for the coloured messages
$notice = 'mb-6 rounded-xl border-l-4 px-4 py-3.5 text-sm font-semibold flex items-start gap-3';
$icon   = 'w-5 h-5 shrink-0 mt-0.5';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Admin Portal | Binirayan Festival</title>
    <link rel="icon" type="image/webp" href="<?= e($logo) ?>" />

    <script src="https://cdn.tailwindcss.com"></script>
    <script src="../../js/tailwind-config.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="../../css/style.css?v=37" />
    <link rel="stylesheet" href="../../css/festive.css?v=37" />
    <link rel="stylesheet" href="../../css/admin.css?v=37" />
</head>
<body class="admin-body bg-sand text-charcoal font-sans min-h-screen">

    <main class="min-h-screen grid lg:grid-cols-[1.1fr_0.9fr]">

        <!-- ========== LEFT: festival panel (large screens only) ========== -->
        <div class="relative hidden lg:flex flex-col justify-center overflow-hidden" aria-hidden="true">
            <img src="../../images/photos/ati.webp" alt="" class="absolute inset-0 w-full h-full object-cover">
            <div class="absolute inset-0 bg-gradient-to-br from-charcoal/90 via-deepRed/60 to-charcoal/85"></div>
            <div class="banderitas banderitas--flush"></div>

            <div class="relative z-10 px-14">
                <p class="text-gold uppercase tracking-[0.3em] text-xs font-bold">Admin Portal</p>
                <h2 class="page-hero-title font-serif text-6xl xl:text-7xl text-white leading-[0.95] mt-5">Binirayan<br>Festival</h2>
                <p class="text-sand/85 text-lg mt-5">Antique, Philippines</p>
            </div>

            <!-- Sea waves along the bottom: the datus arrived by sea -->
            <div class="portal-waves absolute bottom-6 left-0 right-0"></div>
        </div>

        <!-- ========== RIGHT: portal card ========== -->
        <div class="flex flex-col items-center justify-center px-5 py-12">
            <!-- Small bunting above the card on phones and tablets -->
            <div class="banderitas banderitas--short lg:hidden" aria-hidden="true"></div>

            <div class="w-full max-w-md bg-white rounded-[1.75rem] shadow-2xl border border-gold/15 overflow-hidden">
                <div class="patadyong-band"></div>

                <div class="p-8 md:p-10">
                    <div class="flex items-center gap-3 mb-7">
                        <div class="w-12 h-12 bg-gold rounded-full overflow-hidden border-2 border-white shadow-lg shrink-0">
                            <img src="<?= e($logo) ?>" alt="Binirayan Logo" class="w-full h-full object-cover">
                        </div>
                        <div>
                            <div class="font-serif font-bold leading-none tracking-wider text-xl text-brown">BINIRAYAN</div>
                            <p class="text-orange text-xs mt-1">Antique, Philippines</p>
                        </div>
                    </div>

                    <h1 class="festive-heading font-serif text-3xl text-brown">Binirayan Admin Portal</h1>
                    <p class="text-charcoal/70 text-sm mt-1 mb-6">Manage news, events, gallery and messages.</p>

                    <!-- ===== Status messages ===== -->
                    <?php if (isset($_GET['logout'])): ?>
                        <div role="status" class="<?= $notice ?> border-seaBlue bg-seaBlue/10 text-seaBlue">
                            <svg class="<?= $icon ?>" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
                            <span>You have been logged out.</span>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($_GET['signed_out'])): ?>
                        <div role="status" class="<?= $notice ?> border-orange bg-orange/10 text-brown">
                            <svg class="<?= $icon ?> text-orange" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                            <span>You were signed out because this account's password was changed. Please sign in again.</span>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($_GET['timeout'])): ?>
                        <div role="status" class="<?= $notice ?> border-orange bg-orange/10 text-brown">
                            <svg class="<?= $icon ?> text-orange" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                            <span>Your session expired. Please sign in again.</span>
                        </div>
                    <?php endif; ?>

                    <?= show_flash() ?>

                    <?php if ($lockMinutes > 0): ?>
                        <div role="alert" class="<?= $notice ?> border-deepRed bg-deepRed/10 text-deepRed">
                            <svg class="<?= $icon ?>" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                            <span>Too many attempts. Try again in <?= $lockMinutes ?> <?= $lockMinutes === 1 ? 'minute' : 'minutes' ?>.</span>
                        </div>
                    <?php elseif ($error !== ''): ?>
                        <div role="alert" class="<?= $notice ?> border-deepRed bg-deepRed/10 text-deepRed">
                            <svg class="<?= $icon ?>" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/></svg>
                            <span><?= e($error) ?></span>
                        </div>
                    <?php endif; ?>

                    <!-- ===== Login form ===== -->
                    <form method="post" action="login.php" class="space-y-5" novalidate>
                        <?= csrf_field() ?>

                        <div>
                            <label for="username" class="block text-xs font-bold uppercase tracking-[0.14em] mb-2 text-brown">Username</label>
                            <div class="portal-field">
                                <svg class="portal-field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                                <input id="username" name="username" type="text" required autocomplete="username"
                                       value="<?= e($username) ?>"
                                       class="w-full border border-gold/20 bg-white p-3.5 rounded-xl focus:outline-none focus:ring-2 focus:ring-gold/40">
                            </div>
                        </div>

                        <div>
                            <label for="password" class="block text-xs font-bold uppercase tracking-[0.14em] mb-2 text-brown">Password</label>
                            <div class="portal-field">
                                <svg class="portal-field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                                <input id="password" name="password" type="password" required autocomplete="current-password"
                                       class="w-full border border-gold/20 bg-white p-3.5 rounded-xl focus:outline-none focus:ring-2 focus:ring-gold/40">
                            </div>
                            <div class="text-right mt-2">
                                <a href="forgot_password.php" class="text-sm text-seaBlue hover:text-orange font-semibold transition">Forgot password?</a>
                            </div>
                        </div>

                        <button type="submit" class="btn-festive w-full bg-deepRed text-white py-4 rounded-xl font-semibold hover:bg-brown transition-all duration-300">
                            Sign in
                        </button>
                    </form>

                    <!-- Sign up: always shown. The admin code protects it (see create_admin.php). -->
                    <a href="create_admin.php" class="mt-6 block rounded-xl border-2 border-dashed border-gold/50 bg-sand/40 px-5 py-4 text-sm text-brown hover:border-gold hover:bg-sand/70 transition">
                        <span class="font-semibold">No account yet?</span> Create an admin account
                    </a>

                    <div class="mt-7 pt-5 border-t border-gold/15 flex flex-wrap items-center justify-between gap-3 text-sm">
                        <a href="../../html/index.html" class="text-seaBlue hover:text-orange font-semibold transition">&larr; Back to website</a>
                        <span class="inline-flex items-center gap-1.5 text-charcoal/70 text-xs">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                            Authorized personnel only
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Eye button to show/hide passwords -->
    <script src="../../js/password-toggle.js?v=37"></script>
</body>
</html>
