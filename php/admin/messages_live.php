<?php
/**
 * php/admin/messages_live.php — "is there a new message?" (JSON)
 * ------------------------------------------------------------------
 * Every admin page asks this file every few seconds (the script at the
 * bottom of php/admin/includes/layout_bottom.php), so new Contact-form
 * messages appear WITHOUT reloading the page.
 *
 * GET messages_live.php?after=ID&filter=all
 *   after  = the newest message id the page already shows
 *   filter = 'all' or 'unread' (which tab of the Messages page is open)
 *
 * Reply:
 *   { "unread": 2, "total": 5, "latest_id": 7,
 *     "new": [ { "id": 7, "name": "Ana", "subject": "Event Schedule",
 *                "html": "<details ...>" } ] }
 *
 * "html" is made by includes/message_item.php, the same file the
 * Messages page uses, so a live message looks exactly like the others.
 */

// Tell includes/auth.php: answer with JSON (not a redirect), and do NOT
// count this background check as activity, so the 30-minute sign-out still works.
$isJsonRequest = true;
require_once __DIR__ . '/includes/auth.php';

$after  = max(0, (int) ($_GET['after'] ?? 0));
$filter = ($_GET['filter'] ?? '') === 'unread' ? 'unread' : 'all';

// Counts for the sidebar badge, the dashboard tile and the tabs
$unread   = (int) db_query($pdo, 'SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn();
$total    = (int) db_query($pdo, 'SELECT COUNT(*) FROM messages')->fetchColumn();
$latestId = (int) db_query($pdo, 'SELECT COALESCE(MAX(id), 0) FROM messages')->fetchColumn();

// Messages that arrived after the newest one the page already has (oldest first,
// so the page can put each one on top in the right order). Prepared statement.
$rows = db_query($pdo, 'SELECT * FROM messages WHERE id > ? ORDER BY id ASC LIMIT 20', [$after])->fetchAll();

$new = [];
foreach ($rows as $msg) {
    ob_start();                                   // catch the HTML of one message
    require __DIR__ . '/includes/message_item.php';
    $new[] = [
        'id'      => (int) $msg['id'],
        'name'    => $msg['name'],
        'subject' => $msg['subject'],
        'html'    => ob_get_clean(),
    ];
}

send_json(['unread' => $unread, 'total' => $total, 'latest_id' => $latestId, 'new' => $new]);
