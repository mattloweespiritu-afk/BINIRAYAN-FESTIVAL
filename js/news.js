/* =========================================================
   js/news.js — News page (html/news.html)
   ---------------------------------------------------------
   Gets every post from php/news.php and builds:
     - "Featured Update" = the newest post
     - "Update Board"    = all the other posts
   All text is escaped with escapeHtml() (in js/script.js).
========================================================= */
// "Today at a Glance": today's events from the real schedule (php/events.php).
// When nothing is on today, it shows the next festival day instead.
async function showToday() {
  const box = document.getElementById('today-events');
  if (!box) return;
  try {
    const { events } = await loadData('../php/events.php');
    const today = new Date().toLocaleDateString('en-CA', { timeZone: 'Asia/Manila' });
    let list = events.filter(event => event.date_iso === today);
    const label = document.getElementById('today-label');

    if (!list.length) {
      const nextDay = events.find(event => event.date_iso > today);
      if (!nextDay) {
        box.innerHTML = '<p class="text-center text-charcoal/75">No more festival events this year. Thank you for celebrating with us!</p>';
        return;
      }
      list = events.filter(event => event.date_iso === nextDay.date_iso);
      if (label) label.textContent = `Nothing is scheduled today. Next festival day: ${nextDay.weekday}, ${nextDay.month_day}.`;
    }

    box.innerHTML = '<div class="grid md:grid-cols-2 lg:grid-cols-3 gap-4">' + list.map(event => `
      <article class="bg-sand/40 border border-gold/15 rounded-2xl p-6">
        <p class="text-deepRed text-[11px] uppercase tracking-[0.2em] font-bold">${escapeHtml(event.month_day)} &middot; ${escapeHtml(event.time)}</p>
        <h3 class="font-serif text-2xl text-brown mt-3">${escapeHtml(event.title)}</h3>
        <p class="text-charcoal/75 text-sm leading-relaxed mt-3">${escapeHtml(event.venue)}</p>
      </article>`).join('') + '</div>';
  } catch (error) {
    box.innerHTML = '<p class="text-center text-charcoal/75">See the Events page for the festival schedule.</p>';
  }
}

document.addEventListener('DOMContentLoaded', async () => {
  const feed = document.getElementById('news-feed');
  if (!feed) return;

  // Posts saved without an image get this festive banner instead of a photo,
  // so every card has the same shape (logo on the woven deep-red pattern, css/news.css)
  const newsBanner = `
    <div class="news-banner h-44 flex items-center justify-center" aria-hidden="true">
      <img loading="lazy" decoding="async" src="../images/logo/ChatGPT Image Apr 2, 2026, 10_10_58 PM.webp" alt="" class="w-16 h-16 rounded-full border-2 border-white shadow-lg object-cover">
    </div>`;

  // Rotating pill colours for the update board
  const pillStyles = [
    'bg-deepRed/10 text-deepRed',
    'bg-gold/15 text-deepRed',
    'bg-seaBlue/10 text-seaBlue',
    'bg-brown/10 text-brown',
  ];

  try {
    const { news } = await loadData('../php/news.php');

    // Empty state: no news in the database yet
    if (!news.length) {
      feed.innerHTML = `
        <section class="py-16 md:py-20 px-6 md:px-12">
          <div class="container mx-auto">
            <div class="max-w-2xl mx-auto bg-white rounded-[1.75rem] shadow-2xl border border-gold/15 p-8 md:p-10 text-center">
              <h2 class="font-serif text-3xl text-brown">No updates posted yet</h2>
              <p class="text-charcoal/75 leading-relaxed mt-4">Festival announcements will appear here once they are published. In the meantime, check the schedule of events.</p>
              <a href="events.html" class="btn-festive inline-block mt-6 bg-deepRed hover:bg-orange text-white px-8 py-3.5 rounded-full font-semibold transition-all duration-300">View event schedule</a>
            </div>
          </div>
        </section>`;
      return;
    }

    const featured = news[0];
    const boardPosts = news.slice(1);
    const featuredImage = '../' + (featured.image || 'images/photos/488227200_1076942467811309_5477980145151033462_n.webp');

    // FEATURED UPDATE (newest post)
    let html = `
      <section class="py-16 md:py-20 px-6 md:px-12">
        <div class="container mx-auto">
          <div class="bg-white rounded-[1.75rem] overflow-hidden shadow-2xl border border-gold/15">
            <div class="grid lg:grid-cols-[1fr_1fr] items-stretch">
              <div class="min-h-[300px] md:min-h-[420px]">
                <img loading="lazy" decoding="async" src="${escapeHtml(featuredImage)}" alt="${escapeHtml(featured.title)}" class="w-full h-full object-cover">
              </div>
              <div class="p-7 md:p-9 lg:p-10 flex flex-col justify-center">
                <span class="inline-flex w-fit rounded-full bg-deepRed/10 text-deepRed px-3 py-1.5 text-[11px] font-semibold uppercase tracking-[0.18em]">Featured Update</span>
                <div class="flex flex-wrap items-center gap-3 mt-4 text-sm text-charcoal/75"><span>${escapeHtml(featured.date)}</span></div>
                <h2 class="font-serif text-3xl md:text-4xl text-brown leading-tight mt-3">${escapeHtml(featured.title)}</h2>
                <p class="text-charcoal/80 text-base leading-relaxed mt-5">${textWithBreaks(featured.content)}</p>
                <div class="grid sm:grid-cols-2 gap-3 mt-7">
                  <div class="rounded-xl bg-sand/50 border border-gold/15 px-4 py-4">
                    <p class="text-[11px] uppercase tracking-[0.18em] text-deepRed font-semibold">Last Updated</p>
                    <p class="text-sm text-charcoal/80 mt-2">${escapeHtml(featured.updated)}</p>
                  </div>
                  <div class="rounded-xl bg-sand/50 border border-gold/15 px-4 py-4">
                    <p class="text-[11px] uppercase tracking-[0.18em] text-deepRed font-semibold">Related Page</p>
                    <a href="events.html" class="inline-block text-sm text-brown font-semibold mt-2 hover:text-gold transition">View event schedule</a>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>`;

    // UPDATE BOARD (all other posts)
    if (boardPosts.length) {
      const cards = boardPosts.map((post, i) => `
        <article class="news-board-card festival-card bg-white rounded-2xl shadow-lg border border-gold/15 overflow-hidden flex flex-col">
          ${post.image
            ? `<img loading="lazy" decoding="async" src="${escapeHtml('../' + post.image)}" alt="${escapeHtml(post.title)}" class="w-full h-44 object-cover">`
            : newsBanner}
          <div class="p-6">
            <span class="inline-flex rounded-full ${pillStyles[i % pillStyles.length]} px-3 py-1.5 text-[11px] font-semibold uppercase tracking-[0.18em]">${escapeHtml(post.date)}</span>
            <h3 class="font-serif text-2xl text-brown mt-4 leading-snug">${escapeHtml(post.title)}</h3>
            <p class="text-sm text-charcoal/75 leading-relaxed mt-4">${textWithBreaks(post.content)}</p>
          </div>
        </article>`).join('');

      html += `
        <section class="pb-16 md:pb-20 px-6 md:px-12">
          <div class="container mx-auto">
            <div class="text-center max-w-3xl mx-auto mb-10 md:mb-12">
              <span class="text-deepRed font-bold uppercase tracking-[0.24em] text-xs">Update Board</span>
              <h2 class="festive-heading font-serif text-3xl md:text-5xl text-brown mt-3 mb-4">What’s happening now</h2>
              <p class="text-charcoal/80 text-base md:text-lg leading-relaxed">Clear updates for announcements, festival highlights, recent activities, and upcoming events.</p>
            </div>
            <!-- flex + justify-center: an unfinished last row is centred (css/news.css) -->
            <div class="news-board">${cards}</div>
          </div>
        </section>`;
    }

    feed.innerHTML = html;
    showToday();
  } catch (error) {
    showLoadError(feed, 'the news');
  }
});
