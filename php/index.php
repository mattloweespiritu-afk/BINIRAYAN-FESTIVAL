<?php
/**
 * php/index.php — data for the Home page (html/index.html)
 * ------------------------------------------------------------------
 * READ: the 3 newest news posts + the festival status + the homepage
 * background video + the festival schedule, sent as JSON.
 * The schedule is the same list the admin manages in Admin > Events.
 * js/index.js shows the news in the "News & Updates" preview, and
 * starts the Festival Countdown from the first upcoming event.
 *
 * Example reply:
 *   { "news": [ { "title": "...", "content": "...", "image": "images/...", "date": "December 1, 2026" } ],
 *     "festival": { "state": "upcoming", "start": "2026-12-20T08:00:00+08:00", "year": "2026" },
 *     "hero_video": "videos/....mp4" }
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

// Prepared statement (no user input here, but we always use db_query)
$rows = db_query($pdo, 'SELECT title, content, image, published_date FROM news ORDER BY published_date DESC, id DESC LIMIT 3')->fetchAll();

$news = [];
foreach ($rows as $row) {
    $news[] = [
        'title'   => $row['title'],
        'content' => $row['content'],
        'image'   => $row['image'],                                  // path from the website root, or null
        'date'    => format_date($row['published_date'], 'F j, Y'),  // e.g. December 1, 2026
    ];
}

// Festival countdown: same rule as the admin dashboard (includes/functions.php)
$status   = festival_status($pdo);
$festival = [
    'state' => $status['state'],                                   // upcoming | ongoing | over
    // ISO time with the Philippine offset, so every visitor's browser counts to the same moment
    'start' => $status['start'] ? date('Y-m-d\TH:i:sP', strtotime($status['start'])) : null,
    'year'  => $status['start'] ? date('Y', strtotime($status['start'])) : null,
];

// Homepage background video, chosen in the admin (Gallery > Videos). null = keep the default in the HTML.
$heroVideo = db_query($pdo, 'SELECT file FROM videos WHERE is_hero = 1 ORDER BY id DESC LIMIT 1')->fetchColumn() ?: null;

// Festival schedule for the "Highlights of the Celebration" cards (date order).
// Day numbers are counted the same way as on the Events page (php/events.php).
$eventRows = db_query($pdo, 'SELECT title, description, event_date, event_time, venue FROM events ORDER BY event_date ASC, event_time ASC')->fetchAll();
$firstDate = $eventRows ? $eventRows[0]['event_date'] : null;

$schedule = [];
foreach ($eventRows as $row) {
    $schedule[] = [
        'day'         => (new DateTime($firstDate))->diff(new DateTime($row['event_date']))->days + 1,
        'month_day'   => format_date($row['event_date'], 'M j'),   // Dec 20
        'time'        => format_time($row['event_time']),          // 8:00 AM
        'title'       => $row['title'],
        'description' => $row['description'],
        'venue'       => $row['venue'],
    ];
}

send_json(['news' => $news, 'festival' => $festival, 'hero_video' => $heroVideo, 'schedule' => $schedule]);
