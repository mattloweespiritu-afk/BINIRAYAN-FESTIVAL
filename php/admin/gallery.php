<?php
/**
 * php/admin/gallery.php
 * ------------------------------------------------------------------
 * Manage gallery photos: upload (CREATE), list (READ),
 * edit title / caption / category or replace the photo (UPDATE),
 * and delete the photo + its file in uploads/ (DELETE).
 */

require_once __DIR__ . '/includes/auth.php';

$errors = [];

// Empty form values used for "Upload a photo"
$form = [
    'id'       => 0,
    'title'    => '',
    'caption'  => '',
    'category' => 'festival',
    'image'    => null,
];

// =====================================================================
//  HANDLE FORM SUBMISSIONS (POST)
// =====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf('gallery.php');

    $action = $_POST['action'] ?? '';
    $id     = (int) ($_POST['id'] ?? 0);

    // ------------------------- DELETE -------------------------
    if ($action === 'delete') {
        $photo = db_query($pdo, 'SELECT image FROM gallery WHERE id = ?', [$id])->fetch();

        if ($photo) {
            db_query($pdo, 'DELETE FROM gallery WHERE id = ?', [$id]);
            // Deletes the file only if it is inside uploads/.
            // The original sample photos in images/photos/ are kept.
            delete_uploaded_image($photo['image']);
            set_flash('success', 'Photo deleted.');
        } else {
            set_flash('error', 'That photo no longer exists.');
        }
        redirect('gallery.php');
    }

    // --------------------- CREATE or UPDATE ---------------------
    if ($action === 'save') {
        $form['id']       = $id;
        $form['title']    = trim($_POST['title'] ?? '');
        $form['caption']  = trim($_POST['caption'] ?? '');
        $form['category'] = $_POST['category'] ?? '';

        $existing = null;
        if ($id > 0) {
            $existing = db_query($pdo, 'SELECT * FROM gallery WHERE id = ?', [$id])->fetch();
            if (!$existing) {
                set_flash('error', 'That photo no longer exists.');
                redirect('gallery.php');
            }
            $form['image'] = $existing['image'];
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
        // Only the 4 allowed categories are accepted (whitelist)
        if (!array_key_exists($form['category'], GALLERY_CATEGORIES)) {
            $errors[] = 'Choose a category.';
        }
        // A NEW photo must have an image; when editing it is optional
        if ($id === 0 && !has_upload('image')) {
            $errors[] = 'Choose an image to upload.';
        }

        $newImage = null;
        if (!$errors && has_upload('image')) {
            $upload = upload_image($_FILES['image'], 'gallery');
            if ($upload['ok']) {
                $newImage = $upload['path'];
            } else {
                $errors[] = $upload['error'];
            }
        }

        if (!$errors) {
            $caption = $form['caption'] === '' ? null : $form['caption'];

            if ($id > 0) {
                // UPDATE (keep the old image unless a new one was uploaded)
                $image = $newImage ?: $existing['image'];
                db_query(
                    $pdo,
                    'UPDATE gallery SET title = ?, caption = ?, category = ?, image = ? WHERE id = ?',
                    [$form['title'], $caption, $form['category'], $image, $id]
                );
                if ($newImage) {
                    delete_uploaded_image($existing['image']); // old file is replaced
                }
                set_flash('success', 'Photo updated.');
            } else {
                // CREATE
                db_query(
                    $pdo,
                    'INSERT INTO gallery (title, image, caption, category) VALUES (?, ?, ?, ?)',
                    [$form['title'], $newImage, $caption, $form['category']]
                );
                set_flash('success', 'Photo uploaded.');
            }
            redirect('gallery.php');
        }
    }
}

// =====================================================================
//  EDIT MODE: gallery.php?edit=ID
// =====================================================================
if (!$errors && isset($_GET['edit'])) {
    $row = db_query($pdo, 'SELECT id, title, caption, category, image FROM gallery WHERE id = ?', [(int) $_GET['edit']])->fetch();
    if (!$row) {
        set_flash('error', 'That photo no longer exists.');
        redirect('gallery.php');
    }
    $form = $row;
}
$isEditing = (int) $form['id'] > 0;

// =====================================================================
//  READ: every photo, newest first
// =====================================================================
$allPhotos = db_query($pdo, 'SELECT id, title, image, caption, category FROM gallery ORDER BY created_at DESC, id DESC')->fetchAll();

$pageTitle = 'Gallery';
$pageIntro = 'Photos and videos shown on the Gallery page. The category decides which filter button shows each photo.';
$activeNav = 'gallery';
require __DIR__ . '/includes/layout_top.php';

$galleryTab = 'photos';
require __DIR__ . '/includes/gallery_tabs.php';

$inputClass = 'w-full border border-gold/20 bg-white p-3 rounded-xl focus:outline-none focus:ring-2 focus:ring-gold/40';
$labelClass = 'block text-xs font-bold uppercase tracking-[0.14em] mb-2 text-brown';
?>

<div class="grid xl:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] gap-6 items-start">

    <!-- ================= FORM: Upload / Edit ================= -->
    <!-- xl:sticky = on wide screens the form stays in view while you scroll the list -->
    <section id="form" class="admin-form-sticky bg-white rounded-2xl shadow-lg border border-gold/15 p-6 md:p-7 scroll-mt-24">
        <h2 class="font-serif text-2xl text-brown mb-5"><?= $isEditing ? 'Edit photo' : 'Upload a photo' ?></h2>

        <?php if ($errors): ?>
            <div role="alert" class="mb-5 rounded-xl border-l-4 border-deepRed bg-deepRed/10 text-deepRed px-5 py-4 text-sm">
                <ul class="list-disc pl-4 space-y-1">
                    <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="gallery.php" enctype="multipart/form-data" class="space-y-5">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">

            <div>
                <label for="image" class="<?= $labelClass ?>">Image<?= $isEditing ? ' (optional)' : '' ?></label>

                <?php if (!empty($form['image'])): ?>
                    <img src="../../<?= e($form['image']) ?>" alt="Current photo" class="w-full h-40 object-cover rounded-xl border border-gold/20 mb-3">
                <?php endif; ?>

                <input type="hidden" name="MAX_FILE_SIZE" value="<?= MAX_UPLOAD_SIZE ?>">
                <input id="image" name="image" type="file" <?= $isEditing ? '' : 'required' ?>
                       accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                       class="block w-full text-sm text-charcoal/80 file:mr-4 file:rounded-full file:border-0 file:bg-sand file:px-4 file:py-2 file:font-semibold file:text-brown hover:file:bg-gold/30">
                <p class="text-xs text-charcoal/70 mt-1.5">JPG, PNG or WebP, up to 5 MB.<?= $isEditing ? ' Choosing a file replaces the current photo.' : '' ?></p>
            </div>

            <div>
                <label for="title" class="<?= $labelClass ?>">Title</label>
                <input id="title" name="title" type="text" required maxlength="150"
                       value="<?= e($form['title']) ?>" class="<?= $inputClass ?>">
            </div>

            <div>
                <label for="category" class="<?= $labelClass ?>">Category</label>
                <select id="category" name="category" required class="<?= $inputClass ?>">
                    <?php foreach (GALLERY_CATEGORIES as $value => $label): ?>
                        <option value="<?= e($value) ?>" <?= $form['category'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="caption" class="<?= $labelClass ?>">Caption (optional)</label>
                <textarea id="caption" name="caption" rows="3" maxlength="255" class="<?= $inputClass ?>"><?= e($form['caption']) ?></textarea>
                <p class="text-xs text-charcoal/70 mt-1.5">Shown under the photo when a visitor opens it.</p>
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-1">
                <button type="submit" class="btn-festive bg-deepRed hover:bg-brown text-white px-6 py-3 rounded-xl font-semibold transition">
                    <?= $isEditing ? 'Save changes' : 'Upload photo' ?>
                </button>
                <?php if ($isEditing): ?>
                    <a href="gallery.php" class="px-5 py-3 rounded-xl border border-gold/30 text-brown hover:border-gold font-semibold transition">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <!-- ================= PHOTO GRID (READ) ================= -->
    <section class="bg-white rounded-2xl shadow-lg border border-gold/15 p-6 md:p-7">
        <h2 class="font-serif text-2xl text-brown mb-5">All photos <span class="text-charcoal/70 text-lg">(<?= count($allPhotos) ?>)</span></h2>

        <?php if (!$allPhotos): ?>
            <p class="text-charcoal/70">The gallery is empty. Upload a photo to show it on the Gallery page.</p>
        <?php else: ?>
            <div class="grid sm:grid-cols-2 gap-5">
                <?php foreach ($allPhotos as $photo): ?>
                    <article class="rounded-xl border border-gold/15 overflow-hidden bg-sand/30 flex flex-col">
                        <img src="../../<?= e($photo['image']) ?>" alt="<?= e($photo['title']) ?>" class="w-full h-40 object-cover">
                        <div class="p-4 flex-1 flex flex-col">
                            <p class="text-xs text-deepRed font-semibold"><?= e(GALLERY_CATEGORIES[$photo['category']] ?? $photo['category']) ?></p>
                            <h3 class="font-semibold text-charcoal mt-1"><?= e($photo['title']) ?></h3>
                            <?php if ($photo['caption']): ?>
                                <p class="text-sm text-charcoal/70 mt-1"><?= e($photo['caption']) ?></p>
                            <?php endif; ?>

                            <div class="flex items-center gap-2 mt-auto pt-4">
                                <a href="gallery.php?edit=<?= (int) $photo['id'] ?>#form"
                                   class="px-4 py-2 rounded-full border border-gold/30 text-brown hover:border-gold bg-white text-sm font-semibold transition">Edit</a>

                                <form method="post" action="gallery.php"
                                      data-confirm="Delete the photo &quot;<?= e($photo['title']) ?>&quot;? This can't be undone.">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $photo['id'] ?>">
                                    <button type="submit" class="px-4 py-2 rounded-full text-deepRed hover:bg-deepRed hover:text-white text-sm font-semibold transition">Delete</button>
                                </form>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
