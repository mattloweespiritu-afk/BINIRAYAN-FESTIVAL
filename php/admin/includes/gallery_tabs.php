<?php
// Photos | Videos tabs (both pages belong to "Gallery" in the sidebar)
$photoCount = (int) db_query($pdo, 'SELECT COUNT(*) FROM gallery')->fetchColumn();
$videoCount = (int) db_query($pdo, 'SELECT COUNT(*) FROM videos')->fetchColumn();
$tabClass = fn(bool $on) => $on ? 'bg-deepRed text-white shadow-md' : 'bg-white text-brown border border-gold/25 hover:border-gold';
?>
<nav aria-label="Gallery sections" class="flex flex-wrap gap-3 mb-6">
    <a href="gallery.php" class="px-5 py-2.5 rounded-full text-sm font-semibold transition <?= $tabClass($galleryTab === 'photos') ?>"
       <?= $galleryTab === 'photos' ? 'aria-current="page"' : '' ?>>Photos (<?= $photoCount ?>)</a>
    <a href="videos.php" class="px-5 py-2.5 rounded-full text-sm font-semibold transition <?= $tabClass($galleryTab === 'videos') ?>"
       <?= $galleryTab === 'videos' ? 'aria-current="page"' : '' ?>>Videos (<?= $videoCount ?>)</a>
</nav>
