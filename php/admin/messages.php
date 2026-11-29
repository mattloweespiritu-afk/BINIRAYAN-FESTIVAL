<?php
/**
 * php/admin/messages.php
 * ------------------------------------------------------------------
 * Contact form messages sent by visitors.
 *   READ   : list of messages (all, or unread only), newest first
 *   UPDATE : mark as read / mark as unread
 *   UPDATE : reply (saves the admin's answer, then Gmail opens to send it)
 *   DELETE : delete a message
 * (CREATE happens on the public php/contact.php page.)
 * New messages appear LIVE, without reloading: see messages_live.php
 * and the script in includes/layout_bottom.php.
 * The HTML of one message is in includes/message_item.php.
 */

require_once __DIR__ . '/includes/auth.php';

// Which list to show: 'all' or 'unread' (whitelisted, anything else = 'all')
$filter = ($_GET['filter'] ?? '') === 'unread' ? 'unread' : 'all';

// After replying, the page comes back with that message opened (?open=ID)
$openId = (int) ($_GET['open'] ?? 0);

// =====================================================================
//  HANDLE ACTIONS (POST)
// =====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Go back to the same tab after the action
    $returnTo = ($_POST['filter'] ?? '') === 'unread' ? 'messages.php?filter=unread' : 'messages.php';

    verify_csrf($returnTo);

    $action = $_POST['action'] ?? '';
    $id     = (int) ($_POST['id'] ?? 0);

    if ($action === 'mark_read' || $action === 'mark_unread') {
        // UPDATE: 1 = read, 0 = unread
        $isRead = $action === 'mark_read' ? 1 : 0;
        db_query($pdo, 'UPDATE messages SET is_read = ? WHERE id = ?', [$isRead, $id]);
        set_flash('success', $isRead ? 'Message marked as read.' : 'Message marked as unread.');
    } elseif ($action === 'reply') {
        // UPDATE: save the reply. The email itself is sent from Gmail / the email app
        // (the browser opens it when the admin clicks "Send reply"; see layout_bottom.php).
        $reply = trim($_POST['reply'] ?? '');
        if ($reply === '') {
            set_flash('error', 'Write your reply first.');
        } elseif (text_length($reply) > 2000) {
            set_flash('error', 'Your reply must be 2000 characters or less.');
        } else {
            $msgRow = db_query($pdo, 'SELECT * FROM messages WHERE id = ?', [$id])->fetch();
            if (!$msgRow) {
                set_flash('error', 'That message no longer exists.');
            } else {
                db_query(
                    $pdo,
                    'UPDATE messages SET reply = ?, replied_at = ?, replied_by = ?, is_read = 1 WHERE id = ?',
                    [$reply, date('Y-m-d H:i:s'), $_SESSION['admin_username'], $id]
                );

                if (mail_is_configured()) {
                    // The website sends the email itself, as "Binirayan Festival"
                    $error = send_reply_email($msgRow, $reply);
                    $error === ''
                        ? set_flash('success', 'Reply sent to ' . $msgRow['email'] . ' as "' . MAIL_FROM_NAME . '".')
                        : set_flash('error', 'Your reply was saved, but the email could not be sent right now. Use "Open in Gmail again" under your reply to send it.');
                } else {
                    // No email settings (e.g. XAMPP without them): Gmail opened in a new tab
                    set_flash('success', 'Reply saved. Press Send in Gmail to deliver it to the visitor.');
                }
            }
        }
        // Come back with this message opened
        $returnTo .= (strpos($returnTo, '?') === false ? '?' : '&') . 'open=' . $id . '#message-' . $id;
    } elseif ($action === 'delete') {
        // DELETE
        $deleted = db_query($pdo, 'DELETE FROM messages WHERE id = ?', [$id])->rowCount();
        set_flash($deleted ? 'success' : 'error', $deleted ? 'Message deleted.' : 'That message no longer exists.');
    }

    redirect($returnTo);
}

// =====================================================================
//  READ: messages, newest first
// =====================================================================
if ($filter === 'unread') {
    $messages = db_query($pdo, 'SELECT * FROM messages WHERE is_read = 0 ORDER BY created_at DESC, id DESC')->fetchAll();
} else {
    $messages = db_query($pdo, 'SELECT * FROM messages ORDER BY created_at DESC, id DESC')->fetchAll();
}

$totalCount  = (int) db_query($pdo, 'SELECT COUNT(*) FROM messages')->fetchColumn();
$unreadTotal = (int) db_query($pdo, 'SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn();

$pageTitle = 'Messages';
$pageIntro = 'Questions sent from the Contact page. Open a message to read it in full.';
$activeNav = 'messages';
require __DIR__ . '/includes/layout_top.php';

$tabClass = function (bool $active): string {
    return $active
        ? 'bg-deepRed text-white'
        : 'bg-white text-brown border border-gold/20 hover:border-gold';
};
?>

<!-- FILTER TABS -->
<nav aria-label="Message filter" class="flex flex-wrap gap-3 mb-6">
    <a href="messages.php" class="px-5 py-2.5 rounded-full text-sm font-semibold transition <?= $tabClass($filter === 'all') ?>"
       <?= $filter === 'all' ? 'aria-current="page"' : '' ?>>All (<span data-live="total"><?= $totalCount ?></span>)</a>
    <a href="messages.php?filter=unread" class="px-5 py-2.5 rounded-full text-sm font-semibold transition <?= $tabClass($filter === 'unread') ?>"
       <?= $filter === 'unread' ? 'aria-current="page"' : '' ?>>Unread (<span data-live="unread-tab"><?= $unreadTotal ?></span>)</a>
</nav>

<!-- New messages are added to the top of this list live (layout_bottom.php) -->
<div id="message-list" class="space-y-3" data-filter="<?= e($filter) ?>">
    <?php foreach ($messages as $msg): ?>
        <?php require __DIR__ . '/includes/message_item.php'; ?>
    <?php endforeach; ?>
</div>

<?php if (!$messages): ?>
    <!-- Empty state: icon, short explanation and a link to the Contact form (removed when a message arrives) -->
    <div id="message-empty" class="bg-white rounded-2xl shadow-lg border border-gold/15 px-8 py-12 text-center">
        <div class="mx-auto w-14 h-14 rounded-full bg-sand flex items-center justify-center text-deepRed">
            <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>
        </div>
        <h2 class="font-serif text-2xl text-brown mt-4">
            <?= $filter === 'unread' ? 'You are all caught up' : 'No messages yet' ?>
        </h2>
        <p class="text-charcoal/75 mt-2 max-w-md mx-auto">
            <?= $filter === 'unread'
                ? 'Every message has been read.'
                : 'When visitors use the form on the Contact page, their messages appear here.' ?>
        </p>
        <?php if ($filter !== 'unread'): ?>
            <a href="../../html/contact.html" target="_blank" rel="noopener"
               class="inline-flex items-center gap-1.5 mt-5 text-sm text-seaBlue hover:text-deepRed font-semibold transition">
                Open Contact page <span class="sr-only">(opens in a new tab)</span>
            </a>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
