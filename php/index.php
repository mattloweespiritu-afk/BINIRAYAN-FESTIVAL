<?php
/**
 * php/index.php — data for the Home page (html/index.html)
 * ------------------------------------------------------------------
 * READ: the 3 newest news posts + the homepage background video + the
 * festival schedule, sent as JSON.
 * The schedule is the same list the admin manages in Admin > Events.
 * js/index.js shows the news in the "News & Updates" preview, and
 * starts the Festival Countdown from the first upcoming event.
 *
 * Example reply:
 *   { "news": [ { "title": "...", "content": "...", "image": "images/...", "date": "December 1, 2026" } ],
 *     "hero_video": "videos/....mp4",
 *     "schedule": [ { "title": "...", "start_iso": "2026-12-15T14:00:00+08:00", "highlight": true, ... } ] }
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

// Homepage background video, chosen in the admin (Gallery > Videos). null = keep the default in the HTML.
$heroVideo = db_query($pdo, 'SELECT file FROM videos WHERE is_hero = 1 ORDER BY id DESC LIMIT 1')->fetchColumn() ?: null;

// Festival schedule, in date order. js/index.js uses it for:
//  - the countdown ("starts in ..." before Dec 1, "happening now! Next up: ..." during)
//  - the "Highlights of the Celebration" cards (only events marked Highlight in the admin)
// Start times are ISO with the Philippine time zone (null = "Time TBA").
$eventRows = db_query(
    $pdo,
    'SELECT title, description, event_date, event_time, venue, is_highlight FROM events
     ORDER BY event_date ASC, event_time IS NULL ASC, event_time ASC, id ASC'
)->fetchAll();

$schedule = [];
foreach ($eventRows as $row) {
    $schedule[] = [
        'title'       => $row['title'],
        'description' => $row['description'],
        'venue'       => $row['venue'],
        'highlight'   => (bool) $row['is_highlight'],
        'date_iso'    => $row['event_date'],                                      // 2026-12-15
        'start_iso'   => event_start_iso($row['event_date'], $row['event_time']), // or null (TBA)
        'month_day'   => format_date($row['event_date'], 'M j'),                  // Dec 15
        'weekday'     => format_date($row['event_date'], 'D'),                    // Tue
        'time'        => format_time($row['event_time']),                         // 2:00 PM / Time TBA
    ];
}

send_json(['news' => $news, 'hero_video' => $heroVideo, 'schedule' => $schedule]);
