/* =========================================================
   js/gallery.js — Gallery page (html/gallery.html)
   ---------------------------------------------------------
   Gets the photos, categories and videos from php/gallery.php and builds
   the filter buttons, the photo mosaic and the video section. Afterwards it starts
   the filters and the lightbox from js/script.js.
   All text is escaped with escapeHtml() (in js/script.js).
========================================================= */

/* ---------------------------------------------------------
   MOSAIC LAYOUT — no empty gaps, whatever the photo count
   Grid: 1 column on phones, 2 on tablets (sm), 3 on laptops (lg).
     - The FIRST visible photo is the big feature tile.
     - The LAST visible photo stretches to fill its row,
       so the grid never ends with a lonely photo and a gap.
   Runs again after every filter click, because the visible
   photos change.
--------------------------------------------------------- */
// Size classes are defined in css/gallery.css
const TILE_SIZES = ['is-feature', 'fill-sm', 'tall-lg', 'fill-lg-2', 'fill-lg-3'];

function layoutGallery() {
  const visible = [...document.querySelectorAll('.gallery-item:not(.hidden)')];
  const count = visible.length;

  // Start clean: every visible photo back to normal size
  visible.forEach(tile => tile.classList.remove(...TILE_SIZES));
  if (!count) return;

  const first = visible[0];
  const last = visible[count - 1];

  // 1. Big feature tile: full width on tablets, 2x2 on laptops
  first.classList.add('is-feature');

  // 2. Tablets (2 columns): the big tile fills row 1, then 2 photos per row.
  //    An odd photo left at the end stretches to fill the row.
  if (count > 1 && (count - 1) % 2 === 1) last.classList.add('fill-sm');

  // 3. Laptops (3 columns): the big tile + 2 photos fill the first two rows,
  //    then 3 photos per row. Stretch the last photo over the empty cells.
  if (count === 1) {
    first.classList.add('fill-lg-3');                // only one photo: full width
  } else if (count === 2) {
    last.classList.add('tall-lg');                   // fills the space beside the big tile
  } else {
    const leftOver = (count - 3) % 3;                // photos in the last, unfinished row
    if (leftOver === 1) last.classList.add('fill-lg-3');
    if (leftOver === 2) last.classList.add('fill-lg-2');
  }
}

/* ---------------------------------------------------------
   VIDEOS — the newest video is shown big, the others in a grid
   (videos come from the "videos" table, managed in the admin)
--------------------------------------------------------- */
function showVideos(videos) {
  const box = document.getElementById('video-feed');
  if (!box) return;

  if (!videos.length) {
    box.innerHTML = `
      <div class="max-w-2xl mx-auto bg-white rounded-[1.5rem] shadow-lg border border-gold/15 p-8 text-center">
        <h3 class="font-serif text-2xl text-brown">No videos yet</h3>
        <p class="text-charcoal/75 leading-relaxed mt-3">Festival videos will be added here soon.</p>
      </div>`;
    return;
  }

  // One video player (preload="metadata" = only loads the first frame until Play is pressed)
  const player = (video, big) => `
    <figure class="rounded-3xl overflow-hidden shadow-2xl border-4 border-white/70 bg-charcoal">
      <video controls preload="metadata" class="w-full ${big ? 'h-[320px] sm:h-[420px] md:h-[560px] lg:h-[640px]' : 'h-[260px] md:h-[320px]'} object-contain bg-black">
        <source src="${escapeHtml(mediaUrl(video.file))}">
        Your browser does not support the video tag.
      </video>
      <figcaption class="px-5 py-4 md:px-6 text-white">
        <h3 class="font-serif ${big ? 'text-2xl' : 'text-xl'}">${escapeHtml(video.title)}</h3>
        ${video.caption ? `<p class="text-sand/85 text-sm leading-relaxed mt-1">${escapeHtml(video.caption)}</p>` : ''}
      </figcaption>
    </figure>`;

  const [featured, ...others] = videos;
  box.innerHTML = `
    <div class="max-w-6xl mx-auto">
      ${player(featured, true)}
      ${others.length ? `<div class="grid md:grid-cols-2 gap-6 mt-6">${others.map(v => player(v, false)).join('')}</div>` : ''}
    </div>`;
}

document.addEventListener('DOMContentLoaded', async () => {
  const feed = document.getElementById('gallery-feed');
  if (!feed) return;

  try {
    const { categories, photos, videos } = await loadData('../php/gallery.php');
    showVideos(videos);

    // Empty state: no photos yet
    if (!photos.length) {
      feed.innerHTML = `
        <section class="mb-20 md:mb-24">
          <div class="max-w-2xl mx-auto bg-white rounded-[1.5rem] shadow-lg border border-gold/15 p-8 text-center">
            <h3 class="font-serif text-2xl text-brown">No photos yet</h3>
            <p class="text-charcoal/75 leading-relaxed mt-3">Festival photos will be added here soon. You can still watch the featured video below.</p>
          </div>
        </section>`;
      return;
    }

    // FILTER BUTTONS (same category list the admin uses)
    const filterButtons = Object.entries(categories).map(([value, label]) => `
      <button class="gallery-filter-btn px-5 py-2.5 rounded-full bg-white text-brown text-sm font-semibold border border-gold/20" data-filter="${escapeHtml(value)}">${escapeHtml(label)}</button>`).join('');

    // PHOTO TILES (data-* attributes are read by the lightbox and filters)
    const tiles = photos.map(photo => {
      const src = '../' + photo.image;
      return `
        <button class="gallery-item group relative overflow-hidden text-left"
                data-category="${escapeHtml(photo.category)}"
                data-image="${escapeHtml(src)}"
                data-title="${escapeHtml(photo.title)}"
                data-caption="${escapeHtml(photo.caption)}">
          <img loading="lazy" decoding="async" src="${escapeHtml(src)}" alt="${escapeHtml(photo.title)}" class="w-full h-full object-cover transition duration-500 group-hover:scale-105">
          <!-- Dark fade behind the text so white titles stay readable on bright photos -->
          <div class="gallery-shade absolute inset-0"></div>
          <div class="gallery-caption absolute bottom-0 left-0 right-0 p-4 md:p-5">
            <span class="inline-block rounded-full bg-gold/90 text-charcoal text-[11px] font-bold uppercase tracking-[0.18em] px-2.5 py-1">${escapeHtml(photo.category_label)}</span>
            <h3 class="gallery-title font-serif text-white text-xl md:text-2xl mt-2 leading-tight">${escapeHtml(photo.title)}</h3>
          </div>
        </button>`;
    }).join('');

    feed.innerHTML = `
      <section class="mb-10">
        <div class="flex flex-wrap justify-center gap-3">
          <button class="gallery-filter-btn active px-5 py-2.5 rounded-full bg-deepRed text-white text-sm font-semibold" data-filter="all">All</button>
          ${filterButtons}
        </div>
      </section>
      <section class="mb-20 md:mb-24">
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4 auto-rows-[240px]">${tiles}</div>
      </section>`;

    // The photos exist now, so start the filter buttons and the lightbox (js/script.js)
    initGalleryFilters();
    initGalleryLightbox();

    // Arrange the mosaic now, and again after each filter click
    layoutGallery();
    document.querySelectorAll('.gallery-filter-btn').forEach(btn => btn.addEventListener('click', layoutGallery));
  } catch (error) {
    showLoadError(feed, 'the photos');
    const videoBox = document.getElementById('video-feed');
    if (videoBox) showLoadError(videoBox, 'the videos');
  }
});
