/* =========================================================
   js/index.js — Home page (html/index.html)
   ---------------------------------------------------------
   Asks php/index.php for the home page data, then:
     1. starts the Festival Countdown (startCountdown() in js/script.js)
        from the festival schedule in the database
        and plays the homepage video chosen in the admin (setHeroVideo below)
     2. fills the "News & Updates" preview with the 3 newest posts:
          - the newest post  -> big featured card
          - the other two    -> small cards on the right
   All text is escaped with escapeHtml() (in js/script.js).
========================================================= */
// Homepage background video chosen in the admin (Gallery > Videos).
// The HTML already has a default video; only switch when the admin picked another one.
function setHeroVideo(file) {
  const video = document.getElementById('hero-video');
  if (!video || !file) return;

  const source = video.querySelector('source');
  const wanted = new URL(mediaUrl(file), location.href).href;   // mediaUrl(): js/script.js
  if (source && source.src === wanted) return;   // already playing this one

  source.src = wanted;
  video.load();                                  // load the new file
  video.play().catch(() => {});                  // muted video, so autoplay is allowed
}

// "Highlights of the Celebration" cards: the events marked "Highlight" in Admin > Events
// (if none are marked, all events are shown). All text is escaped with escapeHtml().
function showSchedule(schedule) {
  const box = document.getElementById('home-schedule');
  if (!box) return;

  if (!schedule || !schedule.length) {
    box.innerHTML = '<p class="text-center text-charcoal/75">The festival schedule will be announced soon.</p>';
    return;
  }

  const highlights = schedule.filter(event => event.highlight);
  const cards = highlights.length ? highlights : schedule;

  box.innerHTML = cards.map(event => {
    const label = escapeHtml(event.weekday) + ', ' + escapeHtml(event.month_day);
    return `
      <article class="home-schedule-card festive-card bg-sand/50 border border-gold/20 rounded-2xl p-8 shadow-lg">
        <span class="text-xs uppercase tracking-[0.25em] text-deepRed font-bold">${label}</span>
        <h3 class="font-serif text-2xl text-brown mt-3 mb-3">${escapeHtml(event.title)}</h3>
        <p class="text-sm text-charcoal/75 leading-relaxed">${escapeHtml(event.description)}</p>
        <p class="text-xs text-brown font-semibold mt-4">${escapeHtml(event.time)} &middot; ${escapeHtml(event.venue)}</p>
      </article>`;
  }).join('');
}

document.addEventListener('DOMContentLoaded', async () => {
  const box = document.getElementById('home-news');
  if (!box) return;

  try {
    const data = await loadData('../php/index.php');

    startCountdown(data.schedule);
    setHeroVideo(data.hero_video);
    showSchedule(data.schedule);

    const news = data.news;

    // Empty state: no news in the database yet
    if (!news.length) {
      box.innerHTML = `
        <div class="max-w-2xl mx-auto bg-white/5 border border-white/10 rounded-2xl p-8 text-center">
          <h3 class="font-serif text-2xl mb-3">No updates posted yet</h3>
          <p class="text-sand/70">Festival announcements will appear here once they are published. Check the events schedule in the meantime.</p>
        </div>`;
      return;
    }

    const featured = news[0];
    const others = news.slice(1);
    const image = '../' + (featured.image || 'images/photos/Binirayan_Festival_of_Antique.webp');

    const sideCards = others.map(post => `
      <article class="bg-white/5 border border-white/10 rounded-2xl p-6 md:p-7 shadow-lg min-h-[180px] flex flex-col justify-center">
        <span class="text-gold uppercase tracking-[0.2em] text-[11px] font-bold mb-4">${escapeHtml(post.date)}</span>
        <h3 class="font-serif text-xl md:text-2xl leading-snug mb-3">${escapeHtml(post.title)}</h3>
        <p class="text-sm md:text-base text-sand/70 leading-relaxed">${textWithBreaks(post.content)}</p>
      </article>`).join('');

    box.innerHTML = `
      <div class="grid ${others.length ? 'lg:grid-cols-[minmax(0,1.9fr)_minmax(320px,0.8fr)]' : ''} gap-6 xl:gap-8 items-start">
        <article class="bg-white/5 border border-white/10 rounded-2xl overflow-hidden shadow-2xl">
          <img loading="lazy" decoding="async" src="${escapeHtml(image)}" alt="${escapeHtml(featured.title)}" class="w-full h-72 md:h-[380px] lg:h-[420px] object-cover">
          <div class="p-6 md:p-8">
            <span class="text-gold uppercase tracking-[0.22em] text-[11px] md:text-xs font-bold block mb-4">
              Featured Story &bull; ${escapeHtml(featured.date)}
            </span>
            <h3 class="font-serif text-2xl md:text-4xl leading-tight mb-4">${escapeHtml(featured.title)}</h3>
            <p class="text-sand/75 leading-relaxed text-sm md:text-base max-w-3xl mb-6">${textWithBreaks(featured.content)}</p>
            <a href="news.html" class="inline-flex items-center text-gold font-bold hover:underline">Read Full Story &rarr;</a>
          </div>
        </article>
        ${others.length ? `<div class="grid gap-5">${sideCards}</div>` : ''}
      </div>`;
  } catch (error) {
    showLoadError(box, 'the latest news');
    // Countdown can't load either: say so instead of showing 00 00 00 00
    const message = document.getElementById('countdown-message');
    if (message) message.textContent = 'See the Events page for the festival schedule.';
  }
});
