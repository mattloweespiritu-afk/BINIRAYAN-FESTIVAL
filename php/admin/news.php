<?php
/**
 * php/admin/news.php
 * ------------------------------------------------------------------
 * Manage news posts: Create, Read, Update, Delete.
 *
 * How this one file handles everything:
 *   GET  news.php            -> show the "Add" form + list of posts  (READ)
 *   GET  news.php?edit=5     -> fill the form with post #5           (for UPDATE)
 *   POST action=save, id=0   -> insert a new post                    (CREATE)
 *   POST action=save, id=5   -> update post #5                       (UPDATE)
 *   POST action=delete, id=5 -> delete post #5 and its image file    (DELETE)
 * After every POST we redirect back here (Post/Redirect/Get), so
 * refreshing the page never submits the form twice.
 */

require_once __DIR__ . '/includes/auth.php';

$errors = [];

// Empty form values used for "Add a news post"
$form = [
    'id'             => 0,
    'title'          => '',
    'content'        => '',
    'published_date' => date('Y-m-d'),
    'image'          => null,
];

// =====================================================================
//  HANDLE FORM SUBMISSIONS (POST)
// =====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf('news.php');

    $action = $_POST['action'] ?? '';
    $id     = (int) ($_POST['id'] ?? 0);   // (int) turns anything that isn't a number into 0

    // ------------------------- DELETE -------------------------
    if ($action === 'delete') {
        $post = db_query($pdo, 'SELECT image FROM news WHERE id = ?', [$id])->fetch();

        if ($post) {
            db_query($pdo, 'DELETE FROM news WHERE id = ?', [$id]);
            delete_uploaded_image($post['image']);   // also remove the file from uploads/
            set_flash('success', 'News post deleted.');
        } else {
            set_flash('error', 'That news post no longer exists.');
        }
        redirect('news.php');
    }

    // --------------------- CREATE or UPDATE ---------------------
    if ($action === 'save') {
        $form['id']             = $id;
        $form['title']          = trim($_POST['title'] ?? '');
        $form['content']        = trim($_POST['content'] ?? '');
        $form['published_date'] = trim($_POST['published_date'] ?? '');
        $removeImage            = isset($_POST['remove_image']);

        // When editing, load the current post (we need its current image)
        $existing = null;
        if ($id > 0) {
            $existing = db_query($pdo, 'SELECT * FROM news WHERE id = ?', [$id])->fetch();
            if (!$existing) {
                set_flash('error', 'That news post no longer exists.');
                redirect('news.php');
            }
            $form['image'] = $existing['image'];
        }

        // Server-side validation (never trust the browser alone)
        if ($form['title'] === '') {
            $errors[] = 'Title is required.';
        } elseif (text_length($form['title']) > 200) {
            $errors[] = 'Title must be 200 characters or less.';
        }
        if ($form['content'] === '') {
            $errors[] = 'Content is required.';
        }
        if (!is_valid_date($form['published_date'])) {
            $errors[] = 'Enter a valid published date.';
        }

        // Optional image: only upload when the text fields are valid
        $newImage = null;
        if (!$errors && has_upload('image')) {
            $upload = upload_image($_FILES['image'], 'news');
            if ($upload['ok']) {
                $newImage = $upload['path'];
            } else {
                $errors[] = $upload['error'];
            }
        }

        if (!$errors) {
            // Which image should the post have after saving?
            $image = $form['image'];          // keep the current one...
            if ($newImage) {
                $image = $newImage;           // ...or use the new upload...
            } elseif ($removeImage) {
                $image = null;                // ...or remove it.
            }

            if ($id > 0) {
                // UPDATE
                db_query(
                    $pdo,
                    'UPDATE news SET title = ?, content = ?, image = ?, published_date = ? WHERE id = ?',
                    [$form['title'], $form['content'], $image, $form['published_date'], $id]
                );
                $message = 'News post updated.';
            } else {
                // CREATE
                db_query(
                    $pdo,
                    'INSERT INTO news (title, content, image, published_date) VALUES (?, ?, ?, ?)',
                    [$form['title'], $form['content'], $image, $form['published_date']]
                );
                $message = 'News post added.';
            }

            // The old image is no longer used -> delete its file
            if ($existing && $existing['image'] !== $image) {
                delete_uploaded_image($existing['image']);
            }

            set_flash('success', $message);
            redirect('news.php');
        }
    }
}

// =====================================================================
//  EDIT MODE: news.php?edit=ID loads that post into the form
// =====================================================================
if (!$errors && isset($_GET['edit'])) {
    $row = db_query($pdo, 'SELECT id, title, content, image, published_date FROM news WHERE id = ?', [(int) $_GET['edit']])->fetch();
    if (!$row) {
        set_flash('error', 'That news post no longer exists.');
        redirect('news.php');
    }
    $form = $row;
}
$isEditing = (int) $form['id'] > 0;

// =====================================================================
//  READ: every post, newest first
// =====================================================================
$allNews = db_query($pdo, 'SELECT id, title, image, published_date FROM news ORDER BY published_date DESC, id DESC')->fetchAll();

$pageTitle = 'News';
$pageIntro = 'Posts appear on the News page and the home page, newest first.';
$activeNav = 'news';
require __DIR__ . '/includes/layout_top.php';

$inputClass = 'w-full border border-gold/20 bg-white p-3 rounded-xl focus:outline-none focus:ring-2 focus:ring-gold/40';
$labelClass = 'block text-xs font-bold uppercase tracking-[0.14em] mb-2 text-brown';
?>

<div class="grid xl:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] gap-6 items-start">

    <!-- ================= FORM: Add / Edit ================= -->
    <!-- xl:sticky = on wide screens the form stays in view while you scroll the list -->
    <section id="form" class="admin-form-sticky bg-white rounded-2xl shadow-lg border border-gold/15 p-6 md:p-7 scroll-mt-24">
        <h2 class="font-serif text-2xl text-brown mb-5"><?= $isEditing ? 'Edit news post' : 'Add a news post' ?></h2>

        <?php if ($errors): ?>
            <div role="alert" class="mb-5 rounded-xl border-l-4 border-deepRed bg-deepRed/10 text-deepRed px-5 py-4 text-sm">
                <ul class="list-disc pl-4 space-y-1">
                    <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="news.php" enctype="multipart/form-data" class="space-y-5">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">

            <div>
                <label for="title" class="<?= $labelClass ?>">Title</label>
                <input id="title" name="title" type="text" required maxlength="200"
                       value="<?= e($form['title']) ?>" class="<?= $inputClass ?>">
            </div>

            <div>
                <label for="published_date" class="<?= $labelClass ?>">Published date</label>
                <input id="published_date" name="published_date" type="date" required
                       value="<?= e($form['published_date']) ?>" class="<?= $inputClass ?>">
            </div>

            <div>
                <label for="content" class="<?= $labelClass ?>">Content</label>
                <textarea id="content" name="content" rows="6" required class="<?= $inputClass ?>"><?= e($form['content']) ?></textarea>
            </div>

            <div>
                <label for="image" class="<?= $labelClass ?>">Image (optional)</label>

                <?php if (!empty($form['image'])): ?>
                    <div class="flex items-center gap-4 mb-3">
                        <img src="../../<?= e($form['image']) ?>" alt="Current image" class="w-24 h-16 object-cover rounded-lg border border-gold/20">
                        <label class="text-sm text-charcoal/80 flex items-center gap-2">
                            <input type="checkbox" name="remove_image" value="1" class="accent-deepRed">
                            Remove current image
                        </label>
                    </div>
                <?php endif; ?>

                <!-- MAX_FILE_SIZE must come before the file input -->
                <input type="hidden" name="MAX_FILE_SIZE" value="<?= MAX_UPLOAD_SIZE ?>">
                <input id="image" name="image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                       class="block w-full text-sm text-charcoal/80 file:mr-4 file:rounded-full file:border-0 file:bg-sand file:px-4 file:py-2 file:font-semibold file:text-brown hover:file:bg-gold/30">
                <p class="text-xs text-charcoal/70 mt-1.5">JPG, PNG or WebP, up to 5 MB.<?= !empty($form['image']) ? ' Choosing a file replaces the current image.' : '' ?></p>
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-1">
                <button type="submit" class="btn-festive bg-deepRed hover:bg-brown text-white px-6 py-3 rounded-xl font-semibold transition">
                    <?= $isEditing ? 'Save changes' : 'Add news post' ?>
                </button>
                <?php if ($isEditing): ?>
                    <a href="news.php" class="px-5 py-3 rounded-xl border border-gold/30 text-brown hover:border-gold font-semibold transition">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <!-- ================= LIST (READ) ================= -->
    <section class="bg-white rounded-2xl shadow-lg border border-gold/15 p-6 md:p-7">
        <h2 class="font-serif text-2xl text-brown mb-5">All news posts <span class="text-charcoal/70 text-lg">(<?= count($allNews) ?>)</span></h2>

        <?php if (!$allNews): ?>
            <p class="text-charcoal/70">No news posts yet. Use the form to publish the first update for visitors.</p>
        <?php else: ?>
            <ul class="divide-y divide-gold/15">
                <?php foreach ($allNews as $post): ?>
                    <li class="py-4 flex flex-col sm:flex-row sm:items-center gap-4">
                        <?php if ($post['image']): ?>
                            <img src="../../<?= e($post['image']) ?>" alt="" class="w-full sm:w-24 h-32 sm:h-16 object-cover rounded-lg shrink-0">
                        <?php else: ?>
                            <div class="hidden sm:flex w-24 h-16 rounded-lg bg-sand/60 items-center justify-center text-[11px] text-charcoal/70 shrink-0">No image</div>
                        <?php endif; ?>

                        <div class="flex-1 min-w-0">
                            <p class="font-semibold text-charcoal"><?= e($post['title']) ?></p>
                            <p class="text-sm text-charcoal/70"><?= e(format_date($post['published_date'])) ?></p>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <a href="news.php?edit=<?= (int) $post['id'] ?>#form"
                               class="px-4 py-2 rounded-full border border-gold/30 text-brown hover:border-gold text-sm font-semibold transition">Edit</a>

                            <form method="post" action="news.php"
                                  data-confirm="Delete the news post &quot;<?= e($post['title']) ?>&quot;? This can't be undone.">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $post['id'] ?>">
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
