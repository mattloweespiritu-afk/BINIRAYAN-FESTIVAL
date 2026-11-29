<?php
/**
 * php/admin/videos.php
 * ------------------------------------------------------------------
 * Manage gallery videos: upload (CREATE), list (READ),
 * edit title / caption or replace the video (UPDATE),
 * and delete the video + its file in uploads/ (DELETE).
 * "Use as homepage video" picks the ONE video (is_hero = 1) that plays
 * behind the homepage; the other videos are shown on the Gallery page.
 * Works the same way as gallery.php (photos).
 */

require_once __DIR__ . '/includes/auth.php';

$errors = [];

// Empty form values used for "Upload a video"
$form = [
    'id'      => 0,
    'title'   => '',
    'caption' => '',
    'file'    => null,
];

// =====================================================================
//  HANDLE FORM SUBMISSIONS (POST)
// =====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // A file bigger than PHP's post_max_size empties the whole form ($_POST),
    // so explain that instead of showing "session expired".
    if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        set_flash('error', 'The video is too large. Please choose a video up to 35 MB.');
        redirect('videos.php');
    }

    verify_csrf('videos.php');

    $action = $_POST['action'] ?? '';
    $id     = (int) ($_POST['id'] ?? 0);

    // ------------------------- DELETE -------------------------
    if ($action === 'delete') {
        $video = db_query($pdo, 'SELECT file FROM videos WHERE id = ?', [$id])->fetch();

        if ($video) {
            db_query($pdo, 'DELETE FROM videos WHERE id = ?', [$id]);
            // Deletes the file only if it is inside uploads/.
            // The original video in videos/ is kept.
            delete_uploaded_image($video['file']);
            set_flash('success', 'Video deleted.');
        } else {
            set_flash('error', 'That video no longer exists.');
        }
        redirect('videos.php');
    }

    // ------------------ USE AS HOMEPAGE VIDEO ------------------
    if ($action === 'make_hero') {
        $exists = db_query($pdo, 'SELECT id FROM videos WHERE id = ?', [$id])->fetch();
        if ($exists) {
            // One query: this video becomes 1, every other video becomes 0
            db_query($pdo, 'UPDATE videos SET is_hero = (id = ?)', [$id]);
            set_flash('success', 'Homepage video changed.');
        } else {
            set_flash('error', 'That video no longer exists.');
        }
        redirect('videos.php');
    }

    // --------------------- CREATE or UPDATE ---------------------
    if ($action === 'save') {
        $form['id']      = $id;
        $form['title']   = trim($_POST['title'] ?? '');
        $form['caption'] = trim($_POST['caption'] ?? '');

        $existing = null;
        if ($id > 0) {
            $existing = db_query($pdo, 'SELECT * FROM videos WHERE id = ?', [$id])->fetch();
            if (!$existing) {
                set_flash('error', 'That video no longer exists.');
                redirect('videos.php');
            }
            $form['file'] = $existing['file'];
        }

        // Server-side validation
        if ($form['title'] === '') {
            $errors[] = 'Title is required.';
        } elseif (text_length($form['title']) > 150) {
            $errors[] = 'Title must be 150 characters or less.';
        }
        if (text_length($form['caption']) > 255) {
            $errors[] = 'Caption must be 255 characters or less.';
        }
        // A NEW video must have a file; when editing it is optional
        if ($id === 0 && !has_upload('video')) {
            $errors[] = 'Choose a video to upload.';
        }

        $newFile = null;
        if (!$errors && has_upload('video')) {
            $upload = upload_video($_FILES['video']);
            if ($upload['ok']) {
                $newFile = $upload['path'];
            } else {
                $errors[] = $upload['error'];
            }
        }

        if (!$errors) {
            $caption = $form['caption'] === '' ? null : $form['caption'];

            if ($id > 0) {
                // UPDATE (keep the old file unless a new one was uploaded)
                $file = $newFile ?: $existing['file'];
                db_query(
                    $pdo,
                    'UPDATE videos SET title = ?, caption = ?, file = ? WHERE id = ?',
                    [$form['title'], $caption, $file, $id]
                );
                if ($newFile) {
                    delete_uploaded_image($existing['file']); // old file is replaced
                }
                set_flash('success', 'Video updated.');
            } else {
                // CREATE
                db_query(
                    $pdo,
                    'INSERT INTO videos (title, file, caption) VALUES (?, ?, ?)',
                    [$form['title'], $newFile, $caption]
                );
                set_flash('success', 'Video uploaded.');
            }
            redirect('videos.php');
        }
    }
}

// =====================================================================
//  EDIT MODE: videos.php?edit=ID
// =====================================================================
if (!$errors && isset($_GET['edit'])) {
    $row = db_query($pdo, 'SELECT id, title, caption, file FROM videos WHERE id = ?', [(int) $_GET['edit']])->fetch();
    if (!$row) {
        set_flash('error', 'That video no longer exists.');
        redirect('videos.php');
    }
    $form = $row;
}
$isEditing = (int) $form['id'] > 0;

// =====================================================================
//  READ: the homepage video first, then the gallery videos newest first
//  (the newest gallery video is shown big on the Gallery page)
// =====================================================================
$allVideos = db_query($pdo, 'SELECT id, title, file, caption, is_hero FROM videos ORDER BY is_hero DESC, created_at DESC, id DESC')->fetchAll();
$firstGalleryId = 0;
foreach ($allVideos as $v) {
    if (!$v['is_hero']) { $firstGalleryId = (int) $v['id']; break; }
}

$pageTitle = 'Gallery';
$pageIntro = 'Photos and videos shown on the website. One video plays behind the homepage; the others appear on the Gallery page.';
$activeNav = 'gallery';
require __DIR__ . '/includes/layout_top.php';

$galleryTab = 'videos';
require __DIR__ . '/includes/gallery_tabs.php';

$inputClass = 'w-full border border-gold/20 bg-white p-3 rounded-xl focus:outline-none focus:ring-2 focus:ring-gold/40';
$labelClass = 'block text-xs font-bold uppercase tracking-[0.14em] mb-2 text-brown';
?>

<div class="grid xl:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] gap-6 items-start">

    <!-- ================= FORM: Upload / Edit ================= -->
    <!-- xl:sticky = on wide screens the form stays in view while you scroll the list -->
    <section id="form" class="admin-form-sticky bg-white rounded-2xl shadow-lg border border-gold/15 p-6 md:p-7 scroll-mt-24">
        <h2 class="font-serif text-2xl text-brown mb-5"><?= $isEditing ? 'Edit video' : 'Upload a video' ?></h2>

        <?php if ($errors): ?>
            <div role="alert" class="mb-5 rounded-xl border-l-4 border-deepRed bg-deepRed/10 text-deepRed px-5 py-4 text-sm">
                <ul class="list-disc pl-4 space-y-1">
                    <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="videos.php" enctype="multipart/form-data" class="space-y-5">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">

            <div>
                <label for="video" class="<?= $labelClass ?>">Video<?= $isEditing ? ' (optional)' : '' ?></label>

                <?php if (!empty($form['file'])): ?>
                    <video controls preload="metadata" class="w-full h-48 object-contain bg-black rounded-xl mb-3">
                        <source src="<?= e(admin_media_url($form['file'])) ?>">
                    </video>
                <?php endif; ?>

                <input type="hidden" name="MAX_FILE_SIZE" value="<?= MAX_VIDEO_SIZE ?>">
                <input id="video" name="video" type="file" <?= $isEditing ? '' : 'required' ?>
                       accept=".mp4,.webm,video/mp4,video/webm"
                       class="block w-full text-sm text-charcoal/80 file:mr-4 file:rounded-full file:border-0 file:bg-sand file:px-4 file:py-2 file:font-semibold file:text-brown hover:file:bg-gold/30">
                <p class="text-xs text-charcoal/70 mt-1.5">MP4 or WebM, up to 35 MB.<?= $isEditing ? ' Choosing a file replaces the current video.' : '' ?></p>
            </div>

            <div>
                <label for="title" class="<?= $labelClass ?>">Title</label>
                <input id="title" name="title" type="text" required maxlength="150"
                       value="<?= e($form['title']) ?>" class="<?= $inputClass ?>">
            </div>

            <div>
                <label for="caption" class="<?= $labelClass ?>">Caption (optional)</label>
                <textarea id="caption" name="caption" rows="3" maxlength="255" class="<?= $inputClass ?>"><?= e($form['caption']) ?></textarea>
                <p class="text-xs text-charcoal/70 mt-1.5">Shown under the video on the Gallery page.</p>
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-1">
                <button type="submit" class="btn-festive bg-deepRed hover:bg-brown text-white px-6 py-3 rounded-xl font-semibold transition">
                    <?= $isEditing ? 'Save changes' : 'Upload video' ?>
                </button>
                <?php if ($isEditing): ?>
                    <a href="videos.php" class="px-5 py-3 rounded-xl border border-gold/30 text-brown hover:border-gold font-semibold transition">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <!-- ================= VIDEO LIST (READ) ================= -->
    <section class="bg-white rounded-2xl shadow-lg border border-gold/15 p-6 md:p-7">
        <h2 class="font-serif text-2xl text-brown mb-5">All videos <span class="text-charcoal/70 text-lg">(<?= count($allVideos) ?>)</span></h2>

        <?php if (!$allVideos): ?>
            <p class="text-charcoal/70">No videos yet. Upload a video to show it on the Gallery page.</p>
        <?php else: ?>
            <div class="grid sm:grid-cols-2 gap-5">
                <?php foreach ($allVideos as $video): ?>
                    <?php $isHero = (bool) $video['is_hero']; ?>
                    <article class="rounded-xl border overflow-hidden bg-sand/30 flex flex-col <?= $isHero ? 'border-gold ring-2 ring-gold/60' : 'border-gold/15' ?>">
                        <video controls preload="metadata" class="w-full h-44 object-contain bg-black">
                            <source src="<?= e(admin_media_url($video['file'])) ?>">
                        </video>
                        <div class="p-4 flex-1 flex flex-col">
                            <?php if ($isHero): ?>
                                <span class="inline-flex w-fit items-center rounded-full bg-gold text-charcoal px-3 py-1 text-xs font-bold">Homepage background</span>
                            <?php elseif ((int) $video['id'] === $firstGalleryId): ?>
                                <p class="text-xs text-deepRed font-semibold">Shown big on the Gallery page</p>
                            <?php else: ?>
                                <p class="text-xs text-deepRed font-semibold">On the Gallery page</p>
                            <?php endif; ?>
                            <h3 class="font-semibold text-charcoal mt-1"><?= e($video['title']) ?></h3>
                            <?php if ($video['caption']): ?>
                                <p class="text-sm text-charcoal/70 mt-1"><?= e($video['caption']) ?></p>
                            <?php endif; ?>

                            <div class="flex flex-wrap items-center gap-2 mt-auto pt-4">
                                <a href="videos.php?edit=<?= (int) $video['id'] ?>#form"
                                   class="px-4 py-2 rounded-full border border-gold/30 text-brown hover:border-gold bg-white text-sm font-semibold transition">Edit</a>

                                <form method="post" action="videos.php"
                                      data-confirm="Delete the video &quot;<?= e($video['title']) ?>&quot;?<?= $isHero ? ' The homepage will go back to the default video.' : '' ?> This can't be undone.">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $video['id'] ?>">
                                    <button type="submit" class="px-4 py-2 rounded-full text-deepRed hover:bg-deepRed hover:text-white text-sm font-semibold transition">Delete</button>
                                </form>

                                <?php if (!$isHero): ?>
                                    <!-- Makes this the video behind the homepage (the old one moves to the Gallery page) -->
                                    <form method="post" action="videos.php">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="make_hero">
                                        <input type="hidden" name="id" value="<?= (int) $video['id'] ?>">
                                        <button type="submit" class="px-4 py-2 rounded-full text-seaBlue hover:bg-seaBlue hover:text-white text-sm font-semibold transition">Use as homepage video</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
