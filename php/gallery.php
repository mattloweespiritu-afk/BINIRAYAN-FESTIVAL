<?php
/**
 * php/gallery.php — data for the Gallery page (html/gallery.html)
 * ------------------------------------------------------------------
 * READ: every gallery photo, the category list and every video, sent as JSON.
 * js/gallery.js builds the filter buttons, the photo mosaic and the videos.
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

$rows = db_query($pdo, 'SELECT title, image, caption, category FROM gallery ORDER BY created_at ASC, id ASC')->fetchAll();

$photos = [];
foreach ($rows as $row) {
    $photos[] = [
        'title'          => $row['title'],
        'caption'        => $row['caption'] ?? '',
        'image'          => $row['image'],                                  // path from the website root
        'category'       => $row['category'],                               // e.g. heritage
        'category_label' => GALLERY_CATEGORIES[$row['category']] ?? '',     // e.g. Heritage
    ];
}

// Videos, newest first (the newest one is shown big).
// The homepage background video (is_hero = 1) is not part of the gallery.
$videos = [];
foreach (db_query($pdo, 'SELECT title, file, caption FROM videos WHERE is_hero = 0 ORDER BY created_at DESC, id DESC')->fetchAll() as $row) {
    $videos[] = [
        'title'   => $row['title'],
        'caption' => $row['caption'] ?? '',
        'file'    => $row['file'],          // path from the website root
    ];
}

// Same category list the admin dropdown uses (value => label)
send_json(['categories' => GALLERY_CATEGORIES, 'photos' => $photos, 'videos' => $videos]);
