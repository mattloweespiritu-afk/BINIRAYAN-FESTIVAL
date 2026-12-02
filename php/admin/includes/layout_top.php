<?php
/**
 * php/admin/includes/layout_top.php
 * ------------------------------------------------------------------
 * Shared top part of every admin page: <head>, sidebar, page title
 * and the flash message. Close it with layout_bottom.php.
 *
 * Set before including:
 *   $pageTitle - heading of the page, e.g. 'News'
 *   $pageIntro - (optional) one sentence under the heading
 *   $activeNav - 'dashboard', 'news', 'events', 'gallery', 'messages' or 'profile'
 */

$pageIntro = $pageIntro ?? '';
$activeNav = $activeNav ?? '';

// Number of unread messages, shown as a badge in the sidebar
$unreadCount = (int) db_query($pdo, 'SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn();

$unreadLabel = $unreadCount . ' unread ' . ($unreadCount === 1 ? 'message' : 'messages');

// Newest message id when the page was made. The live check (layout_bottom.php)
// only asks for messages that are newer than this.
$latestMessageId = (int) db_query($pdo, 'SELECT COALESCE(MAX(id), 0) FROM messages')->fetchColumn();

// Sidebar links. "icon" = the inside of a 24x24 SVG (fixed strings written by us, not user input).
$adminLinks = [
    'dashboard' => ['label' => 'Dashboard', 'href' => 'dashboard.php',
                    'icon'  => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>'],
    'news'      => ['label' => 'News',      'href' => 'news.php',
                    'icon'  => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 8h10M7 12h5M7 16h5"/><path d="M14.5 12h2.5v4h-2.5z"/>'],
    'events'    => ['label' => 'Events',    'href' => 'events.php',
                    'icon'  => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>'],
    'gallery'   => ['label' => 'Gallery',   'href' => 'gallery.php',
                    'icon'  => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-9 9"/>'],
    'messages'  => ['label' => 'Messages',  'href' => 'messages.php',
                    'icon'  => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>'],
];

// Shared attributes for the small sidebar icons
$iconAttr = 'class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"';

$logo = '../../images/logo/ChatGPT Image Apr 2, 2026, 10_10_58 PM.webp';

// The public page that shows what this admin page manages (button at the top right),
// so the admin can check the result right away. Fixed strings written by us.
$publicPages = [
    'dashboard' => ['href' => '../../html/index.html',   'label' => 'View homepage'],
    'news'      => ['href' => '../../html/news.html',    'label' => 'View News page'],
    'events'    => ['href' => '../../html/events.html',  'label' => 'View Events page'],
    'gallery'   => ['href' => '../../html/gallery.html', 'label' => 'View Gallery page'],
    'messages'  => ['href' => '../../html/contact.html', 'label' => 'View Contact form'],
];
$publicPage = $publicPages[$activeNav] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= e($pageTitle) ?> | Binirayan Admin</title>
    <link rel="icon" type="image/webp" href="<?= e($logo) ?>" />

    <script src="https://cdn.tailwindcss.com"></script>
    <script src="../../js/tailwind-config.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="../../css/style.css?v=32" />
    <link rel="stylesheet" href="../../css/festive.css?v=32" />
    <link rel="stylesheet" href="../../css/admin.css?v=32" />
</head>
<body class="admin-body bg-sand text-charcoal font-sans" data-latest-message="<?= $latestMessageId ?>">

    <a href="#main-content" class="sr-only focus:not-sr-only focus:absolute focus:top-4 focus:left-4 bg-white text-charcoal px-4 py-2 rounded-md z-[100] shadow-lg">
        Skip to main content
    </a>

    <div class="min-h-screen lg:flex">

        <!-- MOBILE TOP BAR (hidden on large screens) -->
        <header class="woven-edge-bottom lg:hidden sticky top-0 z-40 bg-charcoal text-white flex items-center justify-between px-5 py-3 shadow-lg">
            <div class="flex items-center gap-3">
                <img src="<?= e($logo) ?>" alt="" class="w-9 h-9 rounded-full border-2 border-white object-cover">
                <span class="font-serif font-bold tracking-wider">BINIRAYAN</span>
            </div>
            <button id="admin-menu-btn" class="relative p-1" aria-label="Open admin menu<?= $unreadCount > 0 ? ' (' . e($unreadLabel) . ')' : '' ?>" aria-controls="admin-sidebar" aria-expanded="false">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7"></path>
                </svg>
                <!-- Small orange dot: there are unread messages (updated live by layout_bottom.php) -->
                <span id="live-unread-dot" class="absolute top-0 right-0 w-2.5 h-2.5 rounded-full bg-orange ring-2 ring-charcoal <?= $unreadCount > 0 ? '' : 'hidden' ?>" aria-hidden="true"></span>
            </button>
        </header>

        <!-- Dark overlay behind the sidebar on mobile -->
        <div id="admin-overlay" class="hidden fixed inset-0 bg-black/50 z-40 lg:hidden"></div>

        <!-- ========== ADMIN SIDEBAR ========== -->
        <aside id="admin-sidebar"
               class="fixed inset-y-0 left-0 z-50 w-72 bg-charcoal text-white flex flex-col transform -translate-x-full transition-transform duration-300
                      lg:sticky lg:top-0 lg:h-screen lg:w-64 lg:translate-x-0 lg:shrink-0">
            <div class="patadyong-band"></div>

            <div class="flex items-center gap-3 px-6 pt-7 pb-8">
                <div class="w-12 h-12 bg-gold rounded-full overflow-hidden border-2 border-white shadow-lg shrink-0">
                    <img src="<?= e($logo) ?>" alt="Binirayan Logo" class="w-full h-full object-cover">
                </div>
                <div>
                    <div class="font-serif font-bold leading-none tracking-wider text-xl">BINIRAYAN</div>
                    <p class="text-gold text-xs mt-1">Admin panel</p>
                </div>
            </div>

            <nav aria-label="Admin" class="flex-1 overflow-y-auto">
                <ul class="space-y-1">
                    <?php foreach ($adminLinks as $key => $link): ?>
                        <?php $isActive = ($key === $activeNav); ?>
                        <li>
                            <a href="<?= e($link['href']) ?>"
                               <?= $isActive ? 'aria-current="page"' : '' ?>
                               class="flex items-center justify-between gap-3 px-6 py-3 border-l-4 transition
                                      <?= $isActive ? 'border-gold bg-white/10 text-gold font-semibold' : 'border-transparent text-sand/80 hover:bg-white/5 hover:text-white' ?>">
                                <span class="flex items-center gap-3">
                                    <svg <?= $iconAttr ?>><?= $link['icon'] ?></svg>
                                    <?= e($link['label']) ?>
                                </span>
                                <?php if ($key === 'messages'): ?>
                                    <!-- Unread count badge, updated live (the number is visible; the full text is read by screen readers) -->
                                    <span id="live-unread-badge" class="min-w-[1.5rem] text-center rounded-full bg-orange text-white text-xs font-bold px-2 py-0.5 <?= $unreadCount > 0 ? '' : 'hidden' ?>" title="<?= e($unreadLabel) ?>">
                                        <span aria-hidden="true" data-live="unread-number"><?= $unreadCount ?></span>
                                        <span class="sr-only" data-live="unread-label"><?= e($unreadLabel) ?></span>
                                    </span>
                                <?php endif; ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </nav>

            <div class="px-6 py-6 border-t border-white/10 space-y-4 text-sm">
                <a href="../../html/index.html" target="_blank" rel="noopener" class="flex items-center gap-2 text-sand/80 hover:text-gold transition">
                    <svg <?= $iconAttr ?>><path d="M14 4h6v6"/><path d="M20 4l-9 9"/><path d="M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg>
                    View website (new tab)
                </a>
                <!-- Signed-in admin: opens "My profile" (change username / password) -->
                <a href="profile.php" <?= $activeNav === 'profile' ? 'aria-current="page"' : '' ?>
                   class="flex items-center gap-3 rounded-xl px-3 py-2.5 -mx-3 transition <?= $activeNav === 'profile' ? 'bg-white/10 text-gold' : 'hover:bg-white/5' ?>">
                    <span class="w-9 h-9 shrink-0 rounded-full bg-deepRed text-white flex items-center justify-center font-serif ring-2 ring-gold/60" aria-hidden="true">
                        <?= e(strtoupper(mb_substr($_SESSION['admin_username'] ?? 'A', 0, 1))) ?>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-white font-semibold truncate"><?= e($_SESSION['admin_username'] ?? 'admin') ?></span>
                        <span class="block text-xs <?= $activeNav === 'profile' ? 'text-gold' : 'text-sand/75' ?>">My profile</span>
                    </span>
                </a>

                <!-- Logout is a POST form with a CSRF token, so other sites can't log you out -->
                <form method="post" action="logout.php">
                    <?= csrf_field() ?>
                    <button type="submit" class="w-full flex items-center justify-center gap-2 rounded-xl border border-white/20 hover:border-gold hover:text-gold py-2.5 font-semibold transition">
                        <svg <?= $iconAttr ?>><path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3"/><path d="M10 17l-5-5 5-5"/><path d="M5 12h11"/></svg>
                        Log out
                    </button>
                </form>
            </div>
        </aside>

        <!-- ========== PAGE CONTENT ========== -->
        <main id="main-content" class="flex-1 min-w-0 px-5 py-8 md:px-10 md:py-10 xl:px-12">
            <!-- max-w-screen-2xl (1536px), lined up with the sidebar: fills wide screens, no empty gaps -->
            <div class="max-w-screen-2xl">
                <header class="mb-8 flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <!-- festive-heading adds the gold line + woven diamond (css/festive.css) -->
                        <h1 class="festive-heading font-serif text-3xl md:text-4xl text-brown"><?= e($pageTitle) ?></h1>
                        <?php if ($pageIntro !== ''): ?>
                            <p class="text-charcoal/75 mt-2 max-w-2xl"><?= e($pageIntro) ?></p>
                        <?php endif; ?>
                    </div>
                    <?php if ($publicPage): ?>
                        <!-- Opens the public page in a new tab to check the result -->
                        <a href="<?= e($publicPage['href']) ?>" target="_blank" rel="noopener"
                           class="inline-flex items-center gap-2 rounded-full border border-brown/25 bg-white px-5 py-2.5 text-sm font-semibold text-brown shadow-sm hover:border-gold hover:text-deepRed transition">
                            <svg <?= $iconAttr ?>><path d="M14 4h6v6"/><path d="M20 4l-9 9"/><path d="M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg>
                            <?= e($publicPage['label']) ?>
                            <span class="sr-only">(opens in a new tab)</span>
                        </a>
                    <?php endif; ?>
                </header>

                <?= show_flash() ?>
