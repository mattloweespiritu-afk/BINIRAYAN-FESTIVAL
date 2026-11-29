<?php
/**
 * tools/export_snapshot.php — saves the PUBLIC website data as JSON files
 * ------------------------------------------------------------------------
 * Vercel and GitHub Pages can't run PHP or MySQL. So we save a copy
 * ("snapshot") of what the public pages show, in the data/ folder:
 *
 *     data/index.json   (homepage: news preview, countdown, homepage video)
 *     data/events.json  (schedule)
 *     data/gallery.json (photos + videos)
 *     data/news.json    (news posts)
 *
 * loadData() in js/script.js first asks PHP (works on XAMPP). If PHP is not
 * there (Vercel / GitHub Pages), it reads the matching file in data/ instead.
 *
 * Only PUBLIC data is saved: no admin accounts, passwords or messages.
 *
 * HOW TO RUN (XAMPP must be running), after changing content in the admin:
 *     C:\xampp\php\php.exe tools\export_snapshot.php
 * Then commit and push to GitHub; Vercel / GitHub Pages update by themselves.
 */

if (PHP_SAPI !== 'cli') {               // only from the command line, never from the browser
    http_response_code(403);
    exit('Run this from the command line.');
}

$baseUrl = 'http://localhost/binirayan/php/';
$pages   = ['index', 'events', 'gallery', 'news'];
$outDir  = dirname(__DIR__) . '/data/';

if (!is_dir($outDir)) {
    mkdir($outDir, 0755, true);
}

foreach ($pages as $page) {
    $json = @file_get_contents($baseUrl . $page . '.php');
    $data = $json === false ? null : json_decode($json, true);

    if (!is_array($data)) {
        fwrite(STDERR, "Could not read php/$page.php. Are Apache and MySQL running in XAMPP?\n");
        exit(1);
    }

    file_put_contents(
        $outDir . $page . '.json',
        json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n"
    );
    echo "Saved data/$page.json\n";
}

echo "Done. Commit and push to update Vercel and GitHub Pages.\n";
