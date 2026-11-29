<?php
/**
 * php/news.php — data for the News page (html/news.html)
 * ------------------------------------------------------------------
 * READ: every news post, newest first, sent as JSON.
 * js/news.js uses the first post as the "Featured Update" and the
 * rest for the "Update Board".
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

$rows = db_query($pdo, 'SELECT title, content, image, published_date, updated_at FROM news ORDER BY published_date DESC, id DESC')->fetchAll();

$news = [];
foreach ($rows as $row) {
    $news[] = [
        'title'   => $row['title'],
        'content' => $row['content'],
        'image'   => $row['image'],                                       // path from the website root, or null
        'date'    => format_date($row['published_date']),                 // e.g. Dec 1, 2026
        'updated' => format_date($row['updated_at'], 'M j, Y g:i A'),     // e.g. Dec 1, 2026 3:05 PM
    ];
}

send_json(['news' => $news]);
