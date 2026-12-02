<?php
/**
 * php/admin/events.php
 * ------------------------------------------------------------------
 * Manage the festival schedule: Create, Read, Update, Delete.
 * Works exactly like php/admin/news.php:
 *   GET  events.php?edit=ID   -> load an event into the form
 *   POST action=save          -> CREATE (id=0) or UPDATE (id>0)
 *   POST action=delete        -> DELETE
 * The start time is optional (empty = "Time TBA" on the website).
 * Category = the filter buttons on the Events page.
 * Highlight = a main festival day (badge on the Events page, card on the homepage).
 */

require_once __DIR__ . '/includes/auth.php';

$errors = [];

// Empty form values used for "Add an event"
$form = [
    'id'          => 0,
    'title'       => '',
    'description' => '',
    'event_date'  => '',
    'event_time'  => '',
    'venue'       => '',
    'category'    => '',
    'is_highlight' => 0,
];

// =====================================================================
//  HANDLE FORM SUBMISSIONS (POST)
// =====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf('events.php');

    $action = $_POST['action'] ?? '';
    $id     = (int) ($_POST['id'] ?? 0);

    // ------------------------- DELETE -------------------------
    if ($action === 'delete') {
        $deleted = db_query($pdo, 'DELETE FROM events WHERE id = ?', [$id])->rowCount();
        set_flash($deleted ? 'success' : 'error', $deleted ? 'Event deleted.' : 'That event no longer exists.');
        redirect('events.php');
    }

    // --------------------- CREATE or UPDATE ---------------------
    if ($action === 'save') {
        $form['id']          = $id;
        $form['title']       = trim($_POST['title'] ?? '');
        $form['description'] = trim($_POST['description'] ?? '');
        $form['event_date']  = trim($_POST['event_date'] ?? '');
        $form['event_time']  = trim($_POST['event_time'] ?? '');
        $form['venue']       = trim($_POST['venue'] ?? '');
        $form['category']    = $_POST['category'] ?? '';
        $form['is_highlight'] = isset($_POST['is_highlight']) ? 1 : 0;

        // Server-side validation
        if ($form['title'] === '') {
            $errors[] = 'Title is required.';
        } elseif (text_length($form['title']) > 200) {
            $errors[] = 'Title must be 200 characters or less.';
        }
        if ($form['description'] === '') {
            $errors[] = 'Description is required.';
        }
        if (!is_valid_date($form['event_date'])) {
            $errors[] = 'Enter a valid event date.';
        }
        // The time may be empty (Time TBA); if it is filled in, it must be valid
        if ($form['event_time'] !== '' && !is_valid_time($form['event_time'])) {
            $errors[] = 'Enter a valid start time, or leave it empty for "Time TBA".';
        }
        // Only the allowed categories (whitelist); empty = no category
        if ($form['category'] !== '' && !in_array($form['category'], EVENT_CATEGORIES, true)) {
            $errors[] = 'Choose a category from the list.';
        }
        if ($form['venue'] === '') {
            $errors[] = 'Venue is required.';
        } elseif (text_length($form['venue']) > 200) {
            $errors[] = 'Venue must be 200 characters or less.';
        }

        if (!$errors) {
            $values = [
                $form['title'], $form['description'], $form['event_date'],
                $form['event_time'] === '' ? null : $form['event_time'],   // NULL = Time TBA
                $form['venue'],
                $form['category'] === '' ? null : $form['category'],
                $form['is_highlight'],
            ];

            if ($id > 0) {
                // UPDATE
                $values[] = $id;
                db_query(
                    $pdo,
                    'UPDATE events SET title = ?, description = ?, event_date = ?, event_time = ?, venue = ?, category = ?, is_highlight = ? WHERE id = ?',
                    $values
                );
                set_flash('success', 'Event updated.');
            } else {
                // CREATE
                db_query(
                    $pdo,
                    'INSERT INTO events (title, description, event_date, event_time, venue, category, is_highlight) VALUES (?, ?, ?, ?, ?, ?, ?)',
                    $values
                );
                set_flash('success', 'Event added.');
            }
            redirect('events.php');
        }
    }
}

// =====================================================================
//  EDIT MODE: events.php?edit=ID
// =====================================================================
if (!$errors && isset($_GET['edit'])) {
    $row = db_query(
        $pdo,
        'SELECT id, title, description, event_date, event_time, venue, category, is_highlight FROM events WHERE id = ?',
        [(int) $_GET['edit']]
    )->fetch();

    if (!$row) {
        set_flash('error', 'That event no longer exists.');
        redirect('events.php');
    }
    $row['event_time'] = substr($row['event_time'] ?? '', 0, 5); // "17:00:00" -> "17:00" for <input type="time"> ('' = TBA)
    $row['category']   = $row['category'] ?? '';
    $form = $row;
}
$isEditing = (int) $form['id'] > 0;

// =====================================================================
//  READ: every event in date order (earliest first)
// =====================================================================
$allEvents = db_query($pdo, 'SELECT id, title, event_date, event_time, venue, category, is_highlight FROM events ORDER BY event_date ASC, event_time IS NULL ASC, event_time ASC, id ASC')->fetchAll();
$today     = date('Y-m-d');

$pageTitle = 'Events';
$pageIntro = 'The festival schedule shown on the Events page, sorted by date.';
$activeNav = 'events';
require __DIR__ . '/includes/layout_top.php';

$inputClass = 'w-full border border-gold/20 bg-white p-3 rounded-xl focus:outline-none focus:ring-2 focus:ring-gold/40';
$labelClass = 'block text-xs font-bold uppercase tracking-[0.14em] mb-2 text-brown';
?>

<div class="grid xl:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] gap-6 items-start">

    <!-- ================= FORM: Add / Edit ================= -->
    <!-- xl:sticky = on wide screens the form stays in view while you scroll the list -->
    <section id="form" class="admin-form-sticky bg-white rounded-2xl shadow-lg border border-gold/15 p-6 md:p-7 scroll-mt-24">
        <h2 class="font-serif text-2xl text-brown mb-5"><?= $isEditing ? 'Edit event' : 'Add an event' ?></h2>

        <?php if ($errors): ?>
            <div role="alert" class="mb-5 rounded-xl border-l-4 border-deepRed bg-deepRed/10 text-deepRed px-5 py-4 text-sm">
                <ul class="list-disc pl-4 space-y-1">
                    <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="events.php" class="space-y-5">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">

            <div>
                <label for="title" class="<?= $labelClass ?>">Event title</label>
                <input id="title" name="title" type="text" required maxlength="200"
                       value="<?= e($form['title']) ?>" class="<?= $inputClass ?>">
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label for="event_date" class="<?= $labelClass ?>">Date</label>
                    <input id="event_date" name="event_date" type="date" required
                           value="<?= e($form['event_date']) ?>" class="<?= $inputClass ?>">
                </div>
                <div>
                    <label for="event_time" class="<?= $labelClass ?>">Start time (optional)</label>
                    <input id="event_time" name="event_time" type="time"
                           value="<?= e($form['event_time']) ?>" class="<?= $inputClass ?>" aria-describedby="time-hint">
                    <p id="time-hint" class="text-xs text-charcoal/75 mt-1.5">Leave empty to show &ldquo;Time TBA&rdquo;.</p>
                </div>
            </div>

            <div class="grid sm:grid-cols-2 gap-4 items-end">
                <div>
                    <label for="category" class="<?= $labelClass ?>">Category</label>
                    <select id="category" name="category" class="<?= $inputClass ?>">
                        <option value="">(none)</option>
                        <?php foreach (EVENT_CATEGORIES as $cat): ?>
                            <option value="<?= e($cat) ?>" <?= $form['category'] === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <label class="flex items-center gap-3 rounded-xl border border-gold/20 bg-sand/30 px-4 py-3 cursor-pointer">
                    <input type="checkbox" name="is_highlight" value="1" <?= $form['is_highlight'] ? 'checked' : '' ?> class="w-5 h-5 accent-deepRed">
                    <span class="text-sm text-charcoal"><strong>Highlight</strong> (main festival event)</span>
                </label>
            </div>

            <div>
                <label for="venue" class="<?= $labelClass ?>">Venue</label>
                <input id="venue" name="venue" type="text" required maxlength="200"
                       value="<?= e($form['venue']) ?>" placeholder="e.g. Evelio B. Javier Freedom Park" class="<?= $inputClass ?>">
            </div>

            <div>
                <label for="description" class="<?= $labelClass ?>">Description</label>
                <textarea id="description" name="description" rows="5" required class="<?= $inputClass ?>"><?= e($form['description']) ?></textarea>
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-1">
                <button type="submit" class="btn-festive bg-deepRed hover:bg-brown text-white px-6 py-3 rounded-xl font-semibold transition">
                    <?= $isEditing ? 'Save changes' : 'Add event' ?>
                </button>
                <?php if ($isEditing): ?>
                    <a href="events.php" class="px-5 py-3 rounded-xl border border-gold/30 text-brown hover:border-gold font-semibold transition">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <!-- ================= LIST (READ) ================= -->
    <section class="bg-white rounded-2xl shadow-lg border border-gold/15 p-6 md:p-7">
        <h2 class="font-serif text-2xl text-brown mb-5">Schedule <span class="text-charcoal/70 text-lg">(<?= count($allEvents) ?>)</span></h2>

        <?php if (!$allEvents): ?>
            <p class="text-charcoal/70">No events yet. Add the first one so visitors can plan their festival week.</p>
        <?php else: ?>
            <ul class="divide-y divide-gold/15">
                <?php foreach ($allEvents as $event): ?>
                    <?php $isPast = $event['event_date'] < $today; // date already passed? ?>
                    <!-- Past events are greyed out (date + text only; the buttons stay easy to use) -->
                    <li class="py-4 flex flex-col sm:flex-row sm:items-center gap-4 <?= $isPast ? 'event-past' : '' ?>">
                        <div class="w-16 shrink-0 text-center rounded-lg py-2 <?= $isPast ? 'bg-charcoal/5' : 'bg-sand/60' ?>">
                            <span class="block text-[11px] font-semibold <?= $isPast ? 'text-charcoal/70' : 'text-deepRed' ?>"><?= e(format_date($event['event_date'], 'M Y')) ?></span>
                            <span class="block font-serif text-2xl font-bold leading-none <?= $isPast ? 'text-charcoal/60' : 'text-deepRed' ?>"><?= e(format_date($event['event_date'], 'j')) ?></span>
                        </div>

                        <div class="flex-1 min-w-0">
                            <p class="font-semibold <?= $isPast ? 'text-charcoal/70' : 'text-charcoal' ?>">
                                <?= e($event['title']) ?>
                                <?php if ($isPast): ?>
                                    <span class="ml-2 inline-flex items-center gap-1 align-middle text-xs font-semibold rounded-full bg-charcoal/10 text-charcoal/70 px-2 py-0.5">
                                        <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                                        Past
                                    </span>
                                <?php endif; ?>
                            </p>
                            <p class="text-sm text-charcoal/75"><?= e(format_time($event['event_time'])) ?>, <?= e($event['venue']) ?></p>
                            <?php if ($event['category'] || $event['is_highlight']): ?>
                                <p class="mt-1 flex flex-wrap gap-1.5">
                                    <?php if ($event['is_highlight']): ?>
                                        <span class="text-xs font-bold rounded-full bg-gold text-charcoal px-2 py-0.5">&#9733; Highlight</span>
                                    <?php endif; ?>
                                    <?php if ($event['category']): ?>
                                        <span class="text-xs font-semibold rounded-full bg-sand text-brown px-2 py-0.5"><?= e($event['category']) ?></span>
                                    <?php endif; ?>
                                </p>
                            <?php endif; ?>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <a href="events.php?edit=<?= (int) $event['id'] ?>#form"
                               class="px-4 py-2 rounded-full border border-gold/30 text-brown hover:border-gold text-sm font-semibold transition">Edit</a>

                            <form method="post" action="events.php"
                                  data-confirm="Delete the event &quot;<?= e($event['title']) ?>&quot;? This can't be undone.">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $event['id'] ?>">
                                <button type="submit" class="px-4 py-2 rounded-full text-deepRed hover:bg-deepRed hover:text-white text-sm font-semibold transition">Delete</button>
                            </form>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
