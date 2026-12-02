<?php
/**
 * php/admin/dashboard.php
 * ------------------------------------------------------------------
 * Overview page: counts for every table, the next upcoming events,
 * and the latest contact messages.
 */

require_once __DIR__ . '/includes/auth.php';

// ---------- READ: counts ----------
$newsCount    = (int) db_query($pdo, 'SELECT COUNT(*) FROM news')->fetchColumn();
$eventsCount  = (int) db_query($pdo, 'SELECT COUNT(*) FROM events')->fetchColumn();
$galleryCount = (int) db_query($pdo, 'SELECT COUNT(*) FROM gallery')->fetchColumn();
$videoCount   = (int) db_query($pdo, 'SELECT COUNT(*) FROM videos')->fetchColumn();
$videoLabel   = $videoCount . ' ' . ($videoCount === 1 ? 'video' : 'videos');
$unreadCount  = (int) db_query($pdo, 'SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn();

// ---------- READ: next 3 upcoming events ----------
$upcomingEvents = db_query(
    $pdo,
    'SELECT title, event_date, event_time, venue FROM events
     WHERE event_date >= ? ORDER BY event_date ASC, event_time ASC LIMIT 3',
    [date('Y-m-d')]
)->fetchAll();

// ---------- FESTIVAL COUNTDOWN (for the welcome banner) ----------
// festival_status() is in includes/functions.php; the homepage countdown
// uses the same function, so both always agree. 'over' -> line is hidden.
$festival  = festival_status($pdo);
$countdown = '';
if ($festival['state'] === 'ongoing') {
    $countdown = 'The festival is happening now! Next up: ' . $festival['next'];
} elseif ($festival['state'] === 'upcoming') {
    $countdown = $festival['days'] === 1
        ? 'Binirayan Festival starts tomorrow'
        : 'Binirayan Festival starts in ' . $festival['days'] . ' days';
}

// ---------- READ: 5 latest messages ----------
$latestMessages = db_query(
    $pdo,
    'SELECT name, subject, is_read, created_at FROM messages ORDER BY created_at DESC LIMIT 5'
)->fetchAll();

// Festive icons for the stat tiles (inner parts of a 24x24 SVG).
// These are fixed strings written by us, not user input, so they are printed as-is.
$icons = [
    // festival drum: news is "announced"
    'drum'     => '<path d="M6.5 3l4 5M17.5 3l-4 5"/><ellipse cx="12" cy="10" rx="7.5" ry="2.8"/><path d="M4.5 10v7c0 1.6 3.4 2.8 7.5 2.8s7.5-1.2 7.5-2.8v-7"/><path d="M4.5 13.5l4 5.8M19.5 13.5l-4 5.8"/>',
    // calendar with a festival star
    'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/><path d="M12 12.5l1.2 2.4 2.6.4-1.9 1.8.5 2.6-2.4-1.3-2.4 1.3.5-2.6-1.9-1.8 2.6-.4z"/>',
    // camera
    'camera'   => '<path d="M4 8h3l2-3h6l2 3h3a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9a1 1 0 0 1 1-1z"/><circle cx="12" cy="13.5" r="3.5"/>',
    // envelope
    'envelope' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
];

// Stat tiles: label, number, link, accent colour and icon (from the site palette)
$stats = [
    ['label' => 'News posts',      'count' => $newsCount,    'href' => 'news.php',     'border' => 'border-gold',    'color' => 'text-gold',    'icon' => 'drum'],
    ['label' => 'Events',          'count' => $eventsCount,  'href' => 'events.php',   'border' => 'border-orange',  'color' => 'text-orange',  'icon' => 'calendar'],
    ['label' => 'Gallery photos, ' . $videoLabel, 'count' => $galleryCount, 'href' => 'gallery.php',  'border' => 'border-seaBlue', 'color' => 'text-seaBlue', 'icon' => 'camera'],
    ['label' => 'Unread messages', 'count' => $unreadCount,  'href' => 'messages.php', 'border' => 'border-deepRed', 'color' => 'text-deepRed', 'icon' => 'envelope'],
];

$pageTitle = 'Dashboard';
$pageIntro = 'What is on the website right now, and what needs your attention.';
$activeNav = 'dashboard';
// For the welcome banner: who is signed in, today's date, and when they signed in
$adminName  = $_SESSION['admin_username'] ?? 'admin';
$signedInAt = isset($_SESSION['login_time']) ? date('g:i A', $_SESSION['login_time']) : null;

require __DIR__ . '/includes/layout_top.php';
?>

<!-- WELCOME BANNER -->
<section class="welcome-banner rounded-2xl shadow-lg bg-gradient-to-r from-charcoal via-charcoal to-deepRed text-white mb-8">
    <div class="patadyong-band"></div>
    <div class="px-6 py-6 md:px-8 md:py-7">
        <p class="text-gold text-xs font-semibold tracking-[0.2em] uppercase">Binirayan Admin Portal</p>
        <h2 class="font-serif text-3xl md:text-4xl mt-2">Welcome, <?= e($adminName) ?></h2>
        <p class="text-sand/80 text-sm mt-2">
            <?= e(date('l, F j, Y')) ?><?php if ($signedInAt): ?>. Signed in at <?= e($signedInAt) ?><?php endif; ?>
        </p>
        <?php if ($countdown !== ''): ?>
            <!-- Festival countdown (hidden when every event has passed) -->
            <p class="inline-flex items-center gap-2 mt-4 rounded-full bg-white/10 border border-gold/40 px-4 py-1.5 text-sm font-semibold text-gold">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>
                <?= e($countdown) ?>
            </p>
        <?php endif; ?>
    </div>
</section>

<!-- STAT TILES -->
<section aria-label="Totals" class="grid grid-cols-2 xl:grid-cols-4 gap-4 md:gap-5">
    <?php foreach ($stats as $stat): ?>
        <!-- Each tile is a link to its page; lifts on hover AND on keyboard focus (css/admin.css) -->
        <a href="<?= e($stat['href']) ?>"
           class="stat-tile festive-card bg-white rounded-2xl shadow-lg border-b-4 <?= $stat['border'] ?> p-5 md:p-6 flex items-start justify-between gap-3">
            <div>
                <span class="block font-serif text-4xl md:text-5xl font-bold text-deepRed" <?= $stat['href'] === 'messages.php' ? 'data-live="unread-tile"' : '' ?>><?= $stat['count'] ?></span>
                <span class="block text-sm text-brown mt-2"><?= e($stat['label']) ?></span>
            </div>
            <span class="festive-icon <?= $stat['color'] ?> mt-6 hidden sm:flex" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <?= $icons[$stat['icon']] ?>
                </svg>
            </span>
        </a>
    <?php endforeach; ?>
</section>

<!-- QUICK ACTIONS -->
<section class="flex flex-wrap gap-3 mt-8">
    <a href="news.php#form" class="btn-festive bg-deepRed hover:bg-brown text-white px-5 py-2.5 rounded-full text-sm font-semibold transition">Add news post</a>
    <a href="events.php#form" class="bg-white border border-gold/30 text-brown hover:border-gold px-5 py-2.5 rounded-full text-sm font-semibold transition">Add event</a>
    <a href="gallery.php#form" class="bg-white border border-gold/30 text-brown hover:border-gold px-5 py-2.5 rounded-full text-sm font-semibold transition">Upload photo</a>
    <a href="videos.php#form" class="bg-white border border-gold/30 text-brown hover:border-gold px-5 py-2.5 rounded-full text-sm font-semibold transition">Upload video</a>
</section>

<!-- items-start: each card is only as tall as its own content.
     min-w-0 on the cards: long titles are cut with "..." instead of making the card wider than a phone screen -->
<div class="grid lg:grid-cols-2 gap-6 mt-10 items-start">

    <!-- UPCOMING EVENTS -->
    <section class="min-w-0 bg-white rounded-2xl shadow-lg border border-gold/15 p-6 md:p-7">
        <div class="flex items-baseline justify-between gap-4 mb-5">
            <h2 class="font-serif text-2xl text-brown">Coming up</h2>
            <a href="events.php" class="text-sm text-seaBlue hover:text-orange font-semibold">All events</a>
        </div>

        <?php if (!$upcomingEvents): ?>
            <p class="text-charcoal/70 text-sm">No upcoming events. <a href="events.php#form" class="text-seaBlue font-semibold underline">Add one</a> so visitors know what's next.</p>
        <?php else: ?>
            <ul class="divide-y divide-gold/15">
                <?php foreach ($upcomingEvents as $event): ?>
                    <li class="py-3 flex gap-4">
                        <div class="w-14 shrink-0 text-center rounded-lg bg-sand/60 py-2">
                            <span class="block text-[11px] text-deepRed font-semibold"><?= e(format_date($event['event_date'], 'M')) ?></span>
                            <span class="block font-serif text-xl text-deepRed font-bold leading-none"><?= e(format_date($event['event_date'], 'j')) ?></span>
                        </div>
                        <div class="min-w-0">
                            <p class="font-semibold text-charcoal truncate"><?= e($event['title']) ?></p>
                            <p class="text-sm text-charcoal/70"><?= e(format_time($event['event_time'])) ?>, <?= e($event['venue']) ?></p>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <!-- LATEST MESSAGES -->
    <section class="min-w-0 bg-white rounded-2xl shadow-lg border border-gold/15 p-6 md:p-7">
        <div class="flex items-baseline justify-between gap-4 mb-5">
            <h2 class="font-serif text-2xl text-brown">Latest messages</h2>
            <a href="messages.php" class="text-sm text-seaBlue hover:text-orange font-semibold">All messages</a>
        </div>

        <?php if (!$latestMessages): ?>
            <!-- Empty state: icon, explanation, and a way to see the Contact form -->
            <div class="flex items-start gap-4">
                <span class="w-11 h-11 shrink-0 rounded-full bg-sand/60 text-deepRed flex items-center justify-center" aria-hidden="true">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><?= $icons['envelope'] ?></svg>
                </span>
                <div>
                    <p class="text-charcoal/70 text-sm">No messages yet. Messages sent from the Contact page will appear here.</p>
                    <a href="../../html/contact.html" target="_blank" rel="noopener"
                       class="inline-flex items-center gap-1.5 mt-2 text-sm text-seaBlue hover:text-orange font-semibold transition">
                        Open Contact page
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 4h6v6"/><path d="M20 4l-9 9"/><path d="M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg>
                        <span class="sr-only">(opens in a new tab)</span>
                    </a>
                </div>
            </div>
        <?php else: ?>
            <ul class="divide-y divide-gold/15">
                <?php foreach ($latestMessages as $msg): ?>
                    <li class="py-3 flex items-start gap-3">
                        <span class="mt-2 w-2 h-2 rounded-full shrink-0 <?= $msg['is_read'] ? 'bg-transparent' : 'bg-orange' ?>"
                              <?= $msg['is_read'] ? '' : 'aria-label="Unread"' ?>></span>
                        <div class="min-w-0">
                            <p class="truncate <?= $msg['is_read'] ? 'text-charcoal/80' : 'font-semibold text-charcoal' ?>">
                                <?= e($msg['name']) ?>, <?= e($msg['subject']) ?>
                            </p>
                            <p class="text-sm text-charcoal/70"><?= e(format_date($msg['created_at'], 'M j, Y g:i A')) ?></p>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
