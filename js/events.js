/* =========================================================
   js/events.js — Events page (html/events.html)
   ---------------------------------------------------------
   Gets the schedule from php/events.php and builds:
     - "Next Event"  = the soonest upcoming event
     - "Day-by-day festival schedule" = every event
   PHP already worked out the dates, "Day 3" and past/upcoming.
   All text is escaped with escapeHtml() (in js/script.js).
========================================================= */
document.addEventListener('DOMContentLoaded', async () => {
  const feed = document.getElementById('events-feed');
  if (!feed) return;

  // Day block colours, in order (dark enough for white text): Day 1 deep red, Day 2 sea blue, ...
  const dayColors = ['bg-deepRed', 'bg-seaBlue', 'bg-brown', 'bg-charcoal'];

  try {
    const { featured, events } = await loadData('../php/events.php');
    let html = '';

    // FEATURED EVENT (soonest upcoming event)
    if (featured) {
      html += `
        <section class="py-16 md:py-20 px-6 md:px-12">
          <div class="container mx-auto">
            <div class="bg-white rounded-[1.75rem] overflow-hidden shadow-2xl border border-gold/15">
              <div class="grid lg:grid-cols-[1fr_1fr] items-stretch">
                <div class="min-h-[300px] md:min-h-[420px]">
                  <img loading="lazy" decoding="async" src="../images/photos/ati.webp" alt="Binirayan festival performance" class="w-full h-full object-cover">
                </div>
                <div class="p-7 md:p-9 lg:p-10 flex flex-col justify-center">
                  <span class="inline-flex w-fit rounded-full bg-deepRed/10 text-deepRed px-3 py-1.5 text-[11px] font-semibold uppercase tracking-[0.18em]">Next Event</span>
                  <div class="flex flex-wrap items-center gap-3 mt-4 text-sm text-charcoal/75">
                    <span>${escapeHtml(featured.date)}</span>
                    <span class="w-1.5 h-1.5 rounded-full bg-gold"></span>
                    <span>${escapeHtml(featured.time)}</span>
                    <span class="w-1.5 h-1.5 rounded-full bg-gold"></span>
                    <span>${escapeHtml(featured.venue)}</span>
                  </div>
                  <h2 class="font-serif text-3xl md:text-4xl text-brown leading-tight mt-3">${escapeHtml(featured.title)}</h2>
                  <p class="text-charcoal/80 text-base leading-relaxed mt-5">${textWithBreaks(featured.description)}</p>
                  <div class="grid sm:grid-cols-2 gap-3 mt-7">
                    <div class="rounded-xl bg-sand/50 border border-gold/15 px-4 py-4">
                      <p class="text-[11px] uppercase tracking-[0.18em] text-deepRed font-semibold">When</p>
                      <p class="text-sm text-charcoal/80 mt-2">${escapeHtml(featured.long_date)}</p>
                    </div>
                    <div class="rounded-xl bg-sand/50 border border-gold/15 px-4 py-4">
                      <p class="text-[11px] uppercase tracking-[0.18em] text-deepRed font-semibold">Festival Day</p>
                      <p class="text-sm text-charcoal/80 mt-2">Day ${Number(featured.day)} of the celebration</p>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </section>`;
    }

    // DAILY SCHEDULE (all events, or an empty state)
    let schedule;
    if (!events.length) {
      schedule = `
        <div class="max-w-2xl mx-auto bg-white rounded-[1.5rem] shadow-lg border border-gold/15 p-8 text-center">
          <h3 class="font-serif text-2xl text-brown">The schedule hasn't been posted yet</h3>
          <p class="text-charcoal/75 leading-relaxed mt-3">Event times and venues will appear here once they are announced. Check the News page for the latest updates.</p>
          <a href="news.html" class="btn-festive inline-block mt-6 bg-deepRed hover:bg-orange text-white px-8 py-3.5 rounded-full font-semibold transition-all duration-300">Read the latest news</a>
        </div>`;
    } else {
      // The first event that is not over yet gets the "Up next" tag
      const nextIndex = events.findIndex(event => !event.is_past);

      schedule = '<div class="space-y-6">' + events.map((event, i) => {
        const color = dayColors[(event.day - 1) % dayColors.length];
        const isNext = i === nextIndex;

        // Status tag: "Up next" (gold), "Done" (grey) or nothing
        let tag = '';
        if (isNext) {
          tag = '<span class="inline-flex items-center rounded-full bg-gold text-charcoal px-3 py-1 text-xs font-bold uppercase tracking-[0.14em]">Up next</span>';
        } else if (event.is_past) {
          tag = '<span class="inline-flex items-center gap-1 rounded-full bg-charcoal/10 text-charcoal/80 px-3 py-1 text-xs font-bold uppercase tracking-[0.14em]"><span aria-hidden="true">&#10003;</span> Done</span>';
        }
        return `
          <article class="event-card ${isNext ? 'is-next' : ''} ${event.is_past ? 'is-past' : ''} bg-white rounded-[1.5rem] shadow-lg border border-gold/15 overflow-hidden">
            <div class="grid lg:grid-cols-[210px_1fr]">
              <div class="${event.is_past ? 'bg-charcoal/70' : color} text-white px-6 py-7 md:px-7 md:py-8">
                <p class="text-[11px] uppercase tracking-[0.18em] font-semibold">${escapeHtml(event.month_day)}</p>
                <h3 class="font-serif text-3xl mt-3">Day ${Number(event.day)}</h3>
                <p class="text-white/90 text-sm mt-3">${escapeHtml(event.weekday)}</p>
              </div>
              <div class="p-6 md:p-8">
                <div class="flex flex-wrap items-center gap-3 text-sm text-charcoal/75">
                  ${tag}
                  <span>${escapeHtml(event.time)}</span>
                  <span class="w-1.5 h-1.5 rounded-full bg-gold"></span>
                  <span>${escapeHtml(event.venue)}</span>
                </div>
                <h4 class="font-serif text-3xl text-brown mt-4">${escapeHtml(event.title)}</h4>
                <p class="text-charcoal/80 leading-relaxed mt-4">${textWithBreaks(event.description)}</p>
              </div>
            </div>
          </article>`;
      }).join('') + '</div>';
    }

    html += `
      <section class="${featured ? 'pb-16 md:pb-20' : 'py-16 md:py-20'} px-6 md:px-12">
        <div class="container mx-auto">
          <div class="text-center max-w-3xl mx-auto mb-10 md:mb-12">
            <span class="text-deepRed font-bold uppercase tracking-[0.24em] text-xs">Daily Program</span>
            <h2 class="festive-heading font-serif text-3xl md:text-5xl text-brown mt-3 mb-4">Day-by-day festival schedule</h2>
            <p class="text-charcoal/80 text-base md:text-lg leading-relaxed">A clear schedule of major daily events, including time, venue, and event type.</p>
          </div>
          ${schedule}
        </div>
      </section>`;

    feed.innerHTML = html;
  } catch (error) {
    showLoadError(feed, 'the event schedule');
  }
});
