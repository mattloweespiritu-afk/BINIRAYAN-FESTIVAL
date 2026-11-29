<?php
/**
 * php/admin/includes/message_item.php
 * ------------------------------------------------------------------
 * ONE message in the Messages list. Used in two places, so the HTML
 * is written only once:
 *   - php/admin/messages.php       (the page itself)
 *   - php/admin/messages_live.php  (new messages added live, without reloading)
 *
 * Needs: $msg (one row of the messages table) and $filter ('all' or 'unread').
 * Optional: $openId (this message starts opened, e.g. right after replying).
 * All visitor text goes through e() (htmlspecialchars), so no HTML gets through.
 */
$isUnread  = !$msg['is_read'];
$isReplied = !empty($msg['reply']);
$isOpen    = isset($openId) && (int) $openId === (int) $msg['id'];
$links     = $isReplied ? reply_email_links($msg, $msg['reply']) : null;
?>
<details class="message-item rounded-2xl border shadow-md overflow-hidden <?= $isUnread ? 'bg-white border-orange/40 border-l-4 border-l-orange' : 'bg-white/70 border-gold/15' ?>"
         id="message-<?= (int) $msg['id'] ?>" data-message-id="<?= (int) $msg['id'] ?>" <?= $isOpen ? 'open' : '' ?>>
    <summary class="flex items-start sm:items-center gap-4 px-5 py-4">
        <div class="flex-1 min-w-0">
            <p class="truncate <?= $isUnread ? 'font-semibold text-charcoal' : 'text-charcoal/80' ?>">
                <?php if ($isUnread): ?><span class="sr-only">Unread: </span><?php endif; ?>
                <?= e($msg['subject']) ?>
                <?php if ($isReplied): ?>
                    <span class="ml-2 inline-flex items-center gap-1 rounded-full bg-seaBlue/10 text-seaBlue px-2.5 py-0.5 text-xs font-bold align-middle">
                        <span aria-hidden="true">&#10003;</span> Replied
                    </span>
                <?php endif; ?>
            </p>
            <p class="text-sm text-charcoal/75 truncate">
                From <?= e($msg['name']) ?> on <?= e(format_date($msg['created_at'], 'M j, Y g:i A')) ?>
            </p>
        </div>
        <svg class="message-chevron w-5 h-5 text-brown shrink-0 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
        </svg>
    </summary>

    <div class="px-5 pb-5 border-t border-gold/15 pt-4">
        <p class="text-sm text-charcoal/75 mb-3">
            Reply to:
            <a href="mailto:<?= e($msg['email']) ?>" class="text-seaBlue font-semibold hover:text-deepRed break-all"><?= e($msg['email']) ?></a>
        </p>

        <!-- nl2br keeps the visitor's line breaks; e() runs FIRST so no HTML gets through -->
        <p class="text-charcoal leading-relaxed whitespace-normal"><?= nl2br(e($msg['message'])) ?></p>

        <?php if ($isReplied): ?>
            <!-- The admin's saved reply -->
            <div class="mt-5 rounded-xl border-l-4 border-seaBlue bg-seaBlue/5 px-5 py-4">
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-seaBlue">
                    Your reply &middot; <?= e($msg['replied_by'] ?? 'admin') ?>, <?= e(format_date($msg['replied_at'], 'M j, Y g:i A')) ?>
                </p>
                <p class="text-charcoal leading-relaxed mt-2"><?= nl2br(e($msg['reply'])) ?></p>
                <p class="text-sm mt-3">
                    <a href="<?= e($links['gmail']) ?>" target="_blank" rel="noopener" class="text-seaBlue font-semibold hover:text-deepRed">Open in Gmail again<span class="sr-only"> (opens in a new tab)</span></a>
                    <span class="text-charcoal/50 mx-1" aria-hidden="true">|</span>
                    <a href="<?= e($links['mailto']) ?>" class="text-seaBlue font-semibold hover:text-deepRed">Use another email app</a>
                </p>
            </div>
        <?php endif; ?>

        <!-- REPLY BOX: saves the reply here, and opens Gmail with it ready to send -->
        <form method="post" action="messages.php" class="mt-5" <?= mail_is_configured() ? 'data-reply-direct' : 'data-reply' ?>
              data-to="<?= e($msg['email']) ?>"
              data-subject="<?= e('Re: ' . $msg['subject'] . ' (Binirayan Festival)') ?>"
              data-quote="<?= e("\n\n----\nOn " . format_date($msg['created_at'], 'M j, Y g:i A') . ', ' . $msg['name'] . " wrote:\n" . mb_substr($msg['message'], 0, 500)) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="filter" value="<?= e($filter) ?>">
            <input type="hidden" name="id" value="<?= (int) $msg['id'] ?>">
            <input type="hidden" name="action" value="reply">
            <label for="reply-<?= (int) $msg['id'] ?>" class="block text-xs font-bold uppercase tracking-[0.14em] mb-2 text-brown">
                <?= $isReplied ? 'Edit your reply' : 'Reply to ' . e($msg['name']) ?>
            </label>
            <textarea id="reply-<?= (int) $msg['id'] ?>" name="reply" rows="3" required maxlength="2000"
                      class="w-full border border-gold/25 bg-white p-3 rounded-xl focus:outline-none focus:ring-2 focus:ring-gold/40"
                      placeholder="Write your answer to the visitor"><?= $isReplied ? e($msg['reply']) : '' ?></textarea>
            <div class="flex flex-wrap items-center gap-3 mt-3">
                <button type="submit" class="btn-festive bg-deepRed hover:bg-brown text-white px-5 py-2.5 rounded-full text-sm font-semibold transition">
                    <?= $isReplied ? 'Save and send again' : 'Send reply' ?>
                </button>
                <span class="text-xs text-charcoal/75">
                    <?= mail_is_configured()
                        ? 'The visitor gets your reply by email from &ldquo;' . e(MAIL_FROM_NAME) . '&rdquo;.'
                        : 'Gmail opens in a new tab with your reply ready. Press Send there.' ?>
                </span>
            </div>
        </form>

        <div class="flex flex-wrap items-center gap-2 mt-5">
            <form method="post" action="messages.php">
                <?= csrf_field() ?>
                <input type="hidden" name="filter" value="<?= e($filter) ?>">
                <input type="hidden" name="id" value="<?= (int) $msg['id'] ?>">
                <input type="hidden" name="action" value="<?= $isUnread ? 'mark_read' : 'mark_unread' ?>">
                <button type="submit" class="px-4 py-2 rounded-full border border-gold/30 text-brown hover:border-gold bg-white text-sm font-semibold transition">
                    <?= $isUnread ? 'Mark as read' : 'Mark as unread' ?>
                </button>
            </form>

            <form method="post" action="messages.php"
                  data-confirm="Delete the message from <?= e($msg['name']) ?>? This can't be undone.">
                <?= csrf_field() ?>
                <input type="hidden" name="filter" value="<?= e($filter) ?>">
                <input type="hidden" name="id" value="<?= (int) $msg['id'] ?>">
                <input type="hidden" name="action" value="delete">
                <button type="submit" class="px-4 py-2 rounded-full text-deepRed hover:bg-deepRed hover:text-white text-sm font-semibold transition">Delete</button>
            </form>
        </div>
    </div>
</details>
