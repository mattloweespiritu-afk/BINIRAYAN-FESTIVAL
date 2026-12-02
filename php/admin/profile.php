<?php
/**
 * php/admin/profile.php — "My profile" for the signed-in admin
 * ------------------------------------------------------------------
 *  - READ:   your account (username, member since, signed in at)
 *            and the list of every admin account (who has access)
 *  - UPDATE: change your username   (needs your current password)
 *  - UPDATE: change your password   (needs your current password)
 *  - DELETE: remove ANOTHER admin account (you can't remove yourself,
 *            so there is always at least one admin left)
 *
 * SECURITY:
 *  - CSRF token on both forms.
 *  - The current password is checked with password_verify(), so someone
 *    who finds your computer still signed in can't take over the account.
 *  - Wrong current passwords count toward the same 5-try lockout as the login.
 *  - After a password change, every OTHER signed-in session of this account
 *    is signed out (see the "password stamp" in includes/auth.php).
 */

require_once __DIR__ . '/includes/auth.php';

$adminId = (int) $_SESSION['admin_id'];
$ip      = client_ip();

// Which form had a problem, and its messages (shown inside that form)
$errors = ['username' => [], 'password' => []];
$newUsernameValue = '';

// The signed-in admin's row (prepared statement)
$me = db_query($pdo, 'SELECT id, username, password_hash, created_at FROM admins WHERE id = ?', [$adminId])->fetch();

// =====================================================================
//  HANDLE FORM SUBMISSIONS (POST)
// =====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf('profile.php');

    $action  = $_POST['action'] ?? '';

    // ---------------------- REMOVE ANOTHER ADMIN ----------------------
    // The removed admin is signed out on their next click (includes/auth.php
    // can't find their account any more).
    if ($action === 'remove_admin') {
        $removeId = (int) ($_POST['id'] ?? 0);
        if ($removeId === $adminId) {
            set_flash('error', "You can't remove your own account.");
        } else {
            $target = db_query($pdo, 'SELECT username FROM admins WHERE id = ?', [$removeId])->fetch();
            if ($target) {
                db_query($pdo, 'DELETE FROM admins WHERE id = ?', [$removeId]);
                set_flash('success', 'Admin "' . $target['username'] . '" was removed and can no longer sign in.');
            } else {
                set_flash('error', 'That admin account no longer exists.');
            }
        }
        redirect('profile.php');
    }

    $form    = $action === 'change_username' ? 'username' : 'password';
    $current = $_POST['current_password'] ?? '';

    // SECURITY (rate limiting): too many wrong passwords from this computer
    $lockMinutes = login_lock_minutes($pdo, $ip);
    if ($lockMinutes > 0) {
        $errors[$form][] = "Too many wrong passwords. Try again in $lockMinutes " . ($lockMinutes === 1 ? 'minute' : 'minutes') . '.';
    } elseif (!password_verify($current, $me['password_hash'])) {
        $errors[$form][] = 'Your current password is incorrect.';
        record_failed_login($pdo, $ip);   // counts toward the lockout
    }

    // ---------------------- CHANGE USERNAME ----------------------
    if ($action === 'change_username') {
        $newUsername      = trim($_POST['new_username'] ?? '');
        $newUsernameValue = $newUsername;

        if (!preg_match('/^[A-Za-z0-9_]{3,50}$/', $newUsername)) {
            $errors['username'][] = 'Username must be 3–50 characters: letters, numbers or underscore only.';
        } elseif ($newUsername === $me['username']) {
            $errors['username'][] = 'That is already your username.';
        } else {
            $taken = db_query($pdo, 'SELECT COUNT(*) FROM admins WHERE username = ? AND id <> ?', [$newUsername, $adminId])->fetchColumn();
            if ($taken > 0) {
                $errors['username'][] = 'That username is already taken. Choose another one.';
            }
        }

        if (!$errors['username']) {
            clear_failed_logins($pdo, $ip);
            db_query($pdo, 'UPDATE admins SET username = ? WHERE id = ?', [$newUsername, $adminId]);
            $_SESSION['admin_username'] = $newUsername;   // the sidebar shows the new name at once
            set_flash('success', 'Username changed. Use "' . $newUsername . '" the next time you sign in.');
            redirect('profile.php');
        }
    }

    // ---------------------- CHANGE PASSWORD ----------------------
    if ($action === 'change_password') {
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (strlen($new) < 8) {
            $errors['password'][] = 'New password must be at least 8 characters.';
        } elseif ($new !== $confirm) {
            $errors['password'][] = 'The two new passwords do not match.';
        } elseif (!$errors['password'] && password_verify($new, $me['password_hash'])) {
            $errors['password'][] = 'Choose a password that is different from your current one.';
        }

        if (!$errors['password']) {
            clear_failed_logins($pdo, $ip);
            $hash = password_hash($new, PASSWORD_DEFAULT);
            db_query($pdo, 'UPDATE admins SET password_hash = ? WHERE id = ?', [$hash, $adminId]);

            // SECURITY: new session id + new password stamp. This session stays
            // signed in; every other session of this account is signed out.
            session_regenerate_id(true);
            $_SESSION['password_stamp'] = password_stamp($hash);

            set_flash('success', 'Password changed. Other devices signed in to this account have been signed out.');
            redirect('profile.php');
        }
    }
}

// =====================================================================
//  READ: every admin account (who has access to the admin panel)
// =====================================================================
$allAdmins = db_query($pdo, 'SELECT id, username, created_at FROM admins ORDER BY created_at ASC, id ASC')->fetchAll();

$signedInAt = isset($_SESSION['login_time']) ? date('F j, Y \a\t g:i A', $_SESSION['login_time']) : null;

$pageTitle = 'My profile';
$pageIntro = 'Your admin account: change your username or password, and manage who else can sign in.';
$activeNav = 'profile';
require __DIR__ . '/includes/layout_top.php';

$inputClass = 'w-full border border-gold/20 bg-white p-3 rounded-xl focus:outline-none focus:ring-2 focus:ring-gold/40';
$labelClass = 'block text-xs font-bold uppercase tracking-[0.14em] mb-2 text-brown';
$cardClass  = 'bg-white rounded-2xl shadow-lg border border-gold/15 p-6 md:p-7';

// Shows the error list for one form
$showErrors = function (array $list): void {
    if (!$list) return;
    echo '<div role="alert" class="mb-5 rounded-xl border-l-4 border-deepRed bg-deepRed/10 text-deepRed px-5 py-4 text-sm"><ul class="list-disc pl-4 space-y-1">';
    foreach ($list as $msg) echo '<li>' . e($msg) . '</li>';
    echo '</ul></div>';
};
?>

<div class="grid xl:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] gap-6 items-start">

    <!-- ================= LEFT: account + who has access ================= -->
    <div class="space-y-6">
        <section class="<?= $cardClass ?>" aria-labelledby="account-heading">
            <div class="flex items-center gap-4">
                <!-- First letter of the username as a simple avatar -->
                <div class="w-16 h-16 rounded-full bg-deepRed text-white flex items-center justify-center font-serif text-3xl shadow-md ring-4 ring-gold/40" aria-hidden="true">
                    <?= e(strtoupper(mb_substr($me['username'], 0, 1))) ?>
                </div>
                <div class="min-w-0">
                    <h2 id="account-heading" class="font-serif text-2xl text-brown truncate"><?= e($me['username']) ?></h2>
                    <p class="text-sm text-charcoal/75">Festival admin</p>
                </div>
            </div>

            <dl class="mt-6 divide-y divide-gold/15 text-sm">
                <div class="flex justify-between gap-4 py-3">
                    <dt class="text-charcoal/75">Member since</dt>
                    <dd class="font-semibold text-charcoal text-right"><?= e(format_date($me['created_at'], 'F j, Y')) ?></dd>
                </div>
                <?php if ($signedInAt): ?>
                    <div class="flex justify-between gap-4 py-3">
                        <dt class="text-charcoal/75">Signed in</dt>
                        <dd class="font-semibold text-charcoal text-right"><?= e($signedInAt) ?></dd>
                    </div>
                <?php endif; ?>
                <div class="flex justify-between gap-4 py-3">
                    <dt class="text-charcoal/75">Auto sign-out</dt>
                    <dd class="font-semibold text-charcoal text-right">After <?= SESSION_TIMEOUT_MINUTES ?> minutes of no activity</dd>
                </div>
            </dl>
        </section>

        <section class="<?= $cardClass ?>" aria-labelledby="admins-heading">
            <h2 id="admins-heading" class="font-serif text-2xl text-brown">Admin accounts <span class="text-charcoal/70 text-lg">(<?= count($allAdmins) ?>)</span></h2>
            <p class="text-sm text-charcoal/75 mt-1">Everyone who can sign in to this panel. New admins sign up with the admin code.</p>

            <ul class="mt-4 divide-y divide-gold/15">
                <?php foreach ($allAdmins as $admin): ?>
                    <?php $isMe = (int) $admin['id'] === $adminId; ?>
                    <li class="flex items-center gap-3 py-3">
                        <span class="w-9 h-9 shrink-0 rounded-full <?= $isMe ? 'bg-deepRed text-white' : 'bg-sand text-brown' ?> flex items-center justify-center font-serif" aria-hidden="true">
                            <?= e(strtoupper(mb_substr($admin['username'], 0, 1))) ?>
                        </span>
                        <span class="flex-1 min-w-0">
                            <span class="block font-semibold text-charcoal truncate"><?= e($admin['username']) ?></span>
                            <span class="block text-xs text-charcoal/75">Joined <?= e(format_date($admin['created_at'], 'M j, Y')) ?></span>
                        </span>
                        <?php if ($isMe): ?>
                            <span class="rounded-full bg-gold text-charcoal px-3 py-1 text-xs font-bold">You</span>
                        <?php else: ?>
                            <form method="post" action="profile.php"
                                  data-confirm-button="Remove" data-confirm="Remove the admin &quot;<?= e($admin['username']) ?>&quot;? They will no longer be able to sign in.">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="remove_admin">
                                <input type="hidden" name="id" value="<?= (int) $admin['id'] ?>">
                                <button type="submit" class="rounded-full border border-deepRed/30 text-deepRed hover:bg-deepRed hover:text-white px-3 py-1 text-xs font-bold transition"
                                        aria-label="Remove admin <?= e($admin['username']) ?>">Remove</button>
                            </form>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>

    <!-- ================= RIGHT: change username / password ================= -->
    <div class="space-y-6">
        <section id="username-form" class="<?= $cardClass ?> scroll-mt-24" aria-labelledby="username-heading">
            <h2 id="username-heading" class="font-serif text-2xl text-brown mb-1">Change username</h2>
            <p class="text-sm text-charcoal/75 mb-5">You will use the new username the next time you sign in.</p>
            <?php $showErrors($errors['username']); ?>

            <form method="post" action="profile.php#username-form" class="space-y-5">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="change_username">

                <div>
                    <label for="new_username" class="<?= $labelClass ?>">New username</label>
                    <input id="new_username" name="new_username" type="text" required maxlength="50" autocomplete="username"
                           pattern="[A-Za-z0-9_]{3,50}" value="<?= e($newUsernameValue) ?>" class="<?= $inputClass ?>"
                           aria-describedby="username-hint">
                    <p id="username-hint" class="text-xs text-charcoal/75 mt-1.5">3–50 characters: letters, numbers or underscore.</p>
                </div>

                <div>
                    <label for="current_password_u" class="<?= $labelClass ?>">Current password</label>
                    <input id="current_password_u" name="current_password" type="password" required autocomplete="current-password" class="<?= $inputClass ?>">
                </div>

                <button type="submit" class="btn-festive bg-deepRed hover:bg-brown text-white px-6 py-3 rounded-xl font-semibold transition">Save username</button>
            </form>
        </section>

        <section id="password-form" class="<?= $cardClass ?> scroll-mt-24" aria-labelledby="password-heading">
            <h2 id="password-heading" class="font-serif text-2xl text-brown mb-1">Change password</h2>
            <p class="text-sm text-charcoal/75 mb-5">Other devices signed in to this account will be signed out.</p>
            <?php $showErrors($errors['password']); ?>

            <form method="post" action="profile.php#password-form" class="space-y-5">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="change_password">

                <div>
                    <label for="current_password_p" class="<?= $labelClass ?>">Current password</label>
                    <input id="current_password_p" name="current_password" type="password" required autocomplete="current-password" class="<?= $inputClass ?>">
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label for="new_password" class="<?= $labelClass ?>">New password</label>
                        <input id="new_password" name="new_password" type="password" required minlength="8" autocomplete="new-password" class="<?= $inputClass ?>"
                               aria-describedby="password-hint">
                    </div>
                    <div>
                        <label for="confirm_password" class="<?= $labelClass ?>">Confirm new password</label>
                        <input id="confirm_password" name="confirm_password" type="password" required minlength="8" autocomplete="new-password" class="<?= $inputClass ?>">
                    </div>
                </div>
                <p id="password-hint" class="text-xs text-charcoal/75 -mt-2">At least 8 characters.</p>

                <button type="submit" class="btn-festive bg-deepRed hover:bg-brown text-white px-6 py-3 rounded-xl font-semibold transition">Save password</button>
            </form>
        </section>
    </div>
</div>

<!-- Eye button to show / hide each password -->
<script src="../../js/password-toggle.js?v=39"></script>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
