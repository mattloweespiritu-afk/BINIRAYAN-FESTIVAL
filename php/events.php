<?php
/**
 * php/events.php — data for the Events page (html/events.html)
 * ------------------------------------------------------------------
 * READ: the whole festival schedule in date order, sent as JSON.
 * The admin manages it in php/admin/events.php.
 *
 * Each event has its date and start time in ISO format with the
 * Philippine time zone (start_iso is null when the time is "TBA").
 * js/events.js uses them in the visitor's browser to show "Up next",
 * gray out finished events ("Done") and group the events by day.
 * Working this out in the browser keeps it correct every day, also on
 * the online preview (Vercel), which uses a saved copy of this data.
 *
 * Example reply:
 *   { "categories": ["Opening", "Culture", ...],
 *     "events": [ { "title": "...", "date_iso": "2026-12-15",
 *                   "start_iso": "2026-12-15T14:00:00+08:00", "time": "2:00 PM",
 *                   "category": "Opening", "highlight": true, ... } ] }
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

// Date order; on the same day, events with a time first, "Time TBA" last
$rows = db_query(
    $pdo,
    'SELECT title, description, event_date, event_time, venue, category, is_highlight FROM events
     ORDER BY event_date ASC, event_time IS NULL ASC, event_time ASC, id ASC'
)->fetchAll();

$events = [];
foreach ($rows as $row) {
    $events[] = [
        'title'       => $row['title'],
        'description' => $row['description'],
        'venue'       => $row['venue'],
        'category'    => $row['category'] ?? '',
        'highlight'   => (bool) $row['is_highlight'],
        'date_iso'    => $row['event_date'],                                      // 2026-12-15
        'start_iso'   => event_start_iso($row['event_date'], $row['event_time']), // or null (TBA)
        'month_day'   => format_date($row['event_date'], 'M j'),                  // Dec 15
        'weekday'     => format_date($row['event_date'], 'D'),                    // Tue
        'long_date'   => format_date($row['event_date'], 'l, F j'),               // Tuesday, December 15
        'time'        => format_time($row['event_time']),                         // 2:00 PM / Time TBA
    ];
}

// Categories in the admin's order, only the ones that are used
$used       = array_unique(array_column($events, 'category'));
$categories = array_values(array_filter(EVENT_CATEGORIES, fn ($c) => in_array($c, $used, true)));

send_json(['categories' => $categories, 'events' => $events]);
