<?php
/**
 * php/events.php — data for the Events page (html/events.html)
 * ------------------------------------------------------------------
 * READ: the festival schedule, sent as JSON.
 *   - Upcoming events first (soonest at the top), past events after them.
 *   - "featured" = the soonest upcoming event (or null).
 *   - "day" = Day 1, Day 2... counted from the earliest event date.
 * Dates are worked out here on the server, so every visitor sees the
 * same result no matter what their computer clock says.
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

$today = date('Y-m-d');

// (event_date < today) is 0 for upcoming and 1 for past events,
// so sorting by it ASC puts upcoming events first.
$rows = db_query(
    $pdo,
    'SELECT title, description, event_date, event_time, venue FROM events
     ORDER BY (event_date < ?) ASC, event_date ASC, event_time ASC',
    [$today]
)->fetchAll();

// The earliest event date is "Day 1" of the festival
$firstDate = $rows ? min(array_column($rows, 'event_date')) : null;

$events   = [];
$featured = null;

foreach ($rows as $row) {
    $event = [
        'title'       => $row['title'],
        'description' => $row['description'],
        'venue'       => $row['venue'],
        'date'        => format_date($row['event_date']),           // Dec 20, 2026
        'month_day'   => format_date($row['event_date'], 'M j'),    // Dec 20
        'weekday'     => format_date($row['event_date'], 'l'),      // Sunday
        'long_date'   => format_date($row['event_date'], 'l, F j'), // Sunday, December 20
        'time'        => format_time($row['event_time']),           // 7:00 AM
        'day'         => (new DateTime($firstDate))->diff(new DateTime($row['event_date']))->days + 1,
        'is_past'     => $row['event_date'] < $today,
    ];

    // The first upcoming event becomes the featured one
    if ($featured === null && !$event['is_past']) {
        $featured = $event;
    }

    $events[] = $event;
}

send_json(['featured' => $featured, 'events' => $events]);
