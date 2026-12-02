/* =========================================================
   js/events.js — Events page (html/events.html)
   ---------------------------------------------------------
   Gets the whole schedule from php/events.php and builds:
     - "Up next"  = the next event that hasn't started yet
     - filter buttons by category (All, Opening, Culture, ...)
     - the schedule grouped by day ("Tue, Dec 15"), with a
       "Highlight" badge on the main events, "Up next", and
       finished events grayed out with "Done"
   "Up next" and "Done" are worked out here from each event's
   date/time, so they stay correct every day (also on Vercel).
   All text is escaped with escapeHtml() (in js/script.js).
========================================================= */

// Today's date in the Philippines, e.g. "2026-12-02" (same for every visitor)
function manilaToday() {
  return new Date().toLocaleDateString('en-CA', { timeZone: 'Asia/Manila' });
}

// Has this event finished? (a whole day earlier, or more than 3 hours after its start)
function isEventDone(event, now, today) {
  if (event.date_iso < today) return true;
  return event.start_iso !== null && new Date(event.start_iso).getTime() + 3 * 3600 * 1000 < now;
}

// Has it not started yet? (events with "Time TBA" count as coming until their day is over)
function isEventComing(event, now, today) {
  if (event.start_iso === null) return event.date_iso >= today;
  return new Date(event.start_iso).getTime() >= now;
}

document.addEventListener('DOMContentLoaded', async () => {
  const feed = document.getElementById('events-feed');
  if (!feed) return;

  try {
    const { categories, events } = await loadData('../php/events.php');
    const now = Date.now();
    const today = manilaToday();

    // Empty state
    if (!events.length) {
      feed.innerHTML = `
        <section class="py-16 md:py-20 px-6 md:px-12">
          <div class="max-w-2xl mx-auto bg-white rounded-[1.5rem] shadow-lg border border-gold/15 p-8 text-center">
            <h3 class="font-serif text-2xl text-brown">The schedule hasn't been posted yet</h3>
            <p class="text-charcoal/75 leading-relaxed mt-3">Event times and venues will appear here once they are announced. Check the News page for the latest updates.</p>
            <a href="news.html" class="btn-festive inline-block mt-6 bg-deepRed hover:bg-orange text-white px-8 py-3.5 rounded-full font-semibold transition-all duration-300">Read the latest news</a>
          </div>
        </section>`;
      return;
    }

    // Mark each event once: done? up next?
    const next = events.find(event => isEventComing(event, now, today)) || null;
    events.forEach(event => {
      event.done = isEventDone(event, now, today);
      event.isNext = event === next;
    });

    let html = '';

    // UP NEXT (the next event that hasn't started)
    if (next) {
      html += `
        <section class="py-16 md:py-20 px-6 md:px-12">
          <div class="container mx-auto">
            <div class="bg-white rounded-[1.75rem] overflow-hidden shadow-2xl border border-gold/15">
              <div class="grid lg:grid-cols-[1fr_1fr] items-stretch">
                <div class="min-h-[260px] md:min-h-[380px]">
                  <img loading="lazy" decoding="async" src="../images/photos/ati.webp" alt="Binirayan festival performance" class="w-full h-full object-cover">
                </div>
                <div class="p-7 md:p-9 lg:p-10 flex flex-col justify-center">
                  <span class="inline-flex w-fit rounded-full bg-gold text-charcoal px-3 py-1.5 text-[11px] font-bold uppercase tracking-[0.18em]">Up next</span>
                  <div class="flex flex-wrap items-center gap-3 mt-4 text-sm text-charcoal/75">
                    <span>${escapeHtml(next.long_date)}</span>
                    <span class="w-1.5 h-1.5 rounded-full bg-gold"></span>
                    <span>${escapeHtml(next.time)}</span>
                  </div>
                  <h2 class="font-serif text-3xl md:text-4xl text-brown leading-tight mt-3">${escapeHtml(next.title)}</h2>
                  <p class="text-charcoal/80 text-base leading-relaxed mt-5">${textWithBreaks(next.description)}</p>
                  <div class="grid sm:grid-cols-2 gap-3 mt-7">
                    <div class="rounded-xl bg-sand/50 border border-gold/15 px-4 py-4">
                      <p class="text-[11px] uppercase tracking-[0.18em] text-deepRed font-semibold">Where</p>
                      <p class="text-sm text-charcoal/80 mt-2">${escapeHtml(next.venue)}</p>
                    </div>
                    <div class="rounded-xl bg-sand/50 border border-gold/15 px-4 py-4">
                      <p class="text-[11px] uppercase tracking-[0.18em] text-deepRed font-semibold">Category</p>
                      <p class="text-sm text-charcoal/80 mt-2">${escapeHtml(next.category || 'Festival event')}</p>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </section>`;
    }

    // FILTER BUTTONS (All + the categories that are used)
    const buttons = ['All', ...categories].map(cat => `
      <button type="button" class="event-filter ${cat === 'All' ? 'is-active' : ''}" data-category="${escapeHtml(cat)}" aria-pressed="${cat === 'All'}">${escapeHtml(cat)}</button>`).join('');

    // SCHEDULE grouped by day
    const days = [];
    events.forEach(event => {
      let day = days.find(d => d.date === event.date_iso);
      if (!day) {
        day = { date: event.date_iso, label: `${event.weekday}, ${event.month_day}`, events: [] };
        days.push(day);
      }
      day.events.push(event);
    });

    const dayBlocks = days.map(day => {
      const dayDone = day.events.every(event => event.done);
      const dayHighlight = day.events.some(event => event.highlight);
      const isToday = day.date === today;

      const rows = day.events.map(event => {
        let tag = '';
        if (event.isNext) {
          tag = '<span class="event-tag bg-gold text-charcoal">Up next</span>';
        } else if (event.done) {
          tag = '<span class="event-tag bg-charcoal/10 text-charcoal/80"><span aria-hidden="true">&#10003;</span> Done</span>';
        }
        return `
          <li class="event-row ${event.done ? 'is-done' : ''} ${event.isNext ? 'is-next' : ''} ${event.highlight ? 'is-highlight' : ''}" data-category="${escapeHtml(event.category)}">
            <p class="event-time">${escapeHtml(event.time)}</p>
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                ${tag}
                ${event.highlight ? '<span class="event-tag bg-deepRed text-white"><span aria-hidden="true">&#9733;</span> Highlight</span>' : ''}
                ${event.category ? `<span class="event-tag event-cat">${escapeHtml(event.category)}</span>` : ''}
              </div>
              <h4 class="font-serif text-xl md:text-2xl text-brown leading-snug mt-2">${escapeHtml(event.title)}</h4>
              <p class="text-sm text-charcoal/80 mt-1">${escapeHtml(event.venue)}</p>
            </div>
          </li>`;
      }).join('');

      // Calendar tile: "Dec" + "2", and the full weekday ("Wednesday")
      const first = day.events[0];
      const [month, dayNum] = first.month_day.split(' ');
      const weekday = first.long_date.split(',')[0];

      return `
        <section class="event-day ${dayDone ? 'is-done' : ''} ${dayHighlight ? 'is-highlight' : ''} ${isToday ? 'is-today' : ''}" data-date="${escapeHtml(day.date)}">
          <div class="patadyong-band" aria-hidden="true"></div>
          <h3 class="event-day-header">
            <span class="event-date-tile" aria-hidden="true">
              <span class="event-date-month">${escapeHtml(month)}</span>
              <span class="event-date-num">${escapeHtml(dayNum)}</span>
            </span>
            <span class="event-day-title">
              <span class="sr-only">${escapeHtml(day.label)}</span>
              <span aria-hidden="true">${escapeHtml(weekday)}</span>
              <span class="event-day-count">${day.events.length} ${day.events.length === 1 ? 'event' : 'events'}</span>
            </span>
            <span class="event-day-tags">
              ${isToday ? '<span class="event-tag bg-gold text-charcoal">Today</span>' : ''}
              ${dayHighlight ? '<span class="event-tag bg-white text-deepRed"><span aria-hidden="true">&#9733;</span> Highlight day</span>' : ''}
              ${dayDone ? '<span class="event-tag bg-white/20 text-white">Done</span>' : ''}
            </span>
          </h3>
          <ul class="event-list">${rows}</ul>
        </section>`;
    }).join('');

    html += `
      <section class="${next ? 'pb-16 md:pb-20' : 'py-16 md:py-20'} px-6 md:px-12">
        <div class="container mx-auto">
          <div class="text-center max-w-3xl mx-auto mb-8 md:mb-10">
            <span class="text-deepRed font-bold uppercase tracking-[0.24em] text-xs">Calendar of Activities</span>
            <h2 class="festive-heading font-serif text-3xl md:text-5xl text-brown mt-3 mb-4">Binirayan Festival 2026 schedule</h2>
            <p class="text-charcoal/80 text-base md:text-lg leading-relaxed">December 1&ndash;23, 2026, in San Jose de Buenavista and towns across Antique.</p>
          </div>

          <div class="flex flex-wrap justify-center gap-2.5 mb-8" role="group" aria-label="Filter events by category">${buttons}</div>

          <div id="event-days" class="space-y-6 max-w-5xl mx-auto">${dayBlocks}</div>
          <p id="event-filter-empty" class="hidden text-center text-charcoal/75 mt-6">No events in this category.</p>

          <p class="max-w-3xl mx-auto text-center text-sm text-charcoal/75 mt-10">
            Based on the official Binirayan Festival 2026 Calendar of Activities. Schedules may change; follow the Province of Antique's official announcements.
          </p>
        </div>
      </section>`;

    feed.innerHTML = html;

    // Filter buttons: show only that category (and hide days with nothing left)
    feed.querySelectorAll('.event-filter').forEach(button => {
      button.addEventListener('click', () => {
        const cat = button.dataset.category;
        feed.querySelectorAll('.event-filter').forEach(b => {
          b.classList.toggle('is-active', b === button);
          b.setAttribute('aria-pressed', String(b === button));
        });
        let shown = 0;
        feed.querySelectorAll('.event-day').forEach(day => {
          let dayShown = 0;
          day.querySelectorAll('.event-row').forEach(row => {
            const match = cat === 'All' || row.dataset.category === cat;
            row.hidden = !match;
            if (match) dayShown++;
          });
          day.hidden = dayShown === 0;
          shown += dayShown;
        });
        document.getElementById('event-filter-empty').classList.toggle('hidden', shown > 0);
      });
    });
  } catch (error) {
    showLoadError(feed, 'the event schedule');
  }
});
