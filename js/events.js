/* =========================================================
   js/events.js — Events page (html/events.html)
   ---------------------------------------------------------
   Gets the schedule from php/events.php and builds:
     - "Next Event"  = the next event that hasn't started yet
     - "Day-by-day festival schedule" = every event, each with
       its festival day ("Day 15" = 15th day since the first event)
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

// Has it not started yet? ("Time TBA" events count as coming until their day is over)
function isEventComing(event, now, today) {
  if (event.start_iso === null) return event.date_iso >= today;
  return new Date(event.start_iso).getTime() >= now;
}

document.addEventListener('DOMContentLoaded', async () => {
  const feed = document.getElementById('events-feed');
  if (!feed) return;

  // Day block colours, in order (dark enough for white text): Day 1 deep red, Day 2 sea blue, ...
  const dayColors = ['bg-deepRed', 'bg-seaBlue', 'bg-brown', 'bg-charcoal'];

  try {
    const { events } = await loadData('../php/events.php');
    const now = Date.now();
    const today = manilaToday();

    // Festival day number: the first event's date is "Day 1"
    const firstDay = events.length ? new Date(events[0].date_iso + 'T00:00:00') : null;
    events.forEach(event => {
      event.day = Math.round((new Date(event.date_iso + 'T00:00:00') - firstDay) / 86400000) + 1;
      event.weekdayLong = event.long_date.split(',')[0];   // "Tuesday"
      event.done = isEventDone(event, now, today);
    });
    const featured = events.find(event => isEventComing(event, now, today)) || null;

    let html = '';

    // FEATURED EVENT (next event that hasn't started)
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
                    <span>${escapeHtml(featured.month_day)}, ${escapeHtml(featured.date_iso.slice(0, 4))}</span>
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
      // One card per festival DAY: the coloured day block once, and every
      // event of that day listed on the right (in time order)
      const days = [];
      events.forEach(event => {
        const last = days[days.length - 1];
        if (last && last.date === event.date_iso) {
          last.events.push(event);
        } else {
          days.push({ date: event.date_iso, events: [event] });
        }
      });

      schedule = '<div class="space-y-6">' + days.map(dayGroup => {
        const first = dayGroup.events[0];
        const color = dayColors[(first.day - 1) % dayColors.length];
        const dayDone = dayGroup.events.every(event => event.done);
        const hasNext = dayGroup.events.includes(featured);
        const dayHighlight = dayGroup.events.some(event => event.highlight);
        const isToday = dayGroup.date === today;

        const items = dayGroup.events.map((event, i) => {
          // Status tag: "Up next" (gold), "Done" (grey) or nothing
          let tag = '';
          if (event === featured) {
            tag = '<span class="inline-flex items-center rounded-full bg-gold text-charcoal px-3 py-1 text-xs font-bold uppercase tracking-[0.14em]">Up next</span>';
          } else if (event.done) {
            tag = '<span class="inline-flex items-center gap-1 rounded-full bg-charcoal/10 text-charcoal/80 px-3 py-1 text-xs font-bold uppercase tracking-[0.14em]"><span aria-hidden="true">&#10003;</span> Done</span>';
          }
          // Festive tags: main event star + category colour (css/events.css)
          const star = event.highlight ? '<span class="event-tag event-tag--star"><span aria-hidden="true">&#9733;</span> Highlight</span>' : '';
          const cat = event.category ? `<span class="event-tag event-cat" data-category="${escapeHtml(event.category)}">${escapeHtml(event.category)}</span>` : '';
          return `
            <div class="event-item ${event.done ? 'is-past' : ''} ${event === featured ? 'is-next' : ''} ${i > 0 ? 'has-divider' : ''}">
              <div class="flex flex-wrap items-center gap-3 text-sm text-charcoal/75">
                ${tag}${star}${cat}
                <span>${escapeHtml(event.time)}</span>
                <span class="w-1.5 h-1.5 rounded-full bg-gold"></span>
                <span>${escapeHtml(event.venue)}</span>
              </div>
              <h4 class="font-serif text-3xl text-brown mt-4">${escapeHtml(event.title)}</h4>
              <p class="text-charcoal/80 leading-relaxed mt-4">${textWithBreaks(event.description)}</p>
            </div>`;
        }).join('');

        return `
          <article class="event-card ${hasNext ? 'is-next' : ''} ${dayDone ? 'is-past' : ''} ${dayHighlight ? 'is-highlight' : ''} ${isToday ? 'is-today' : ''} bg-white rounded-[1.5rem] shadow-lg border border-gold/15 overflow-hidden">
            <div class="patadyong-band event-card-band" aria-hidden="true"></div>
            <div class="grid lg:grid-cols-[210px_1fr]">
              <div class="event-day-block ${dayDone ? 'bg-charcoal/70' : color} text-white px-6 py-7 md:px-7 md:py-8">
                <p class="text-[11px] uppercase tracking-[0.18em] font-semibold">${escapeHtml(first.month_day)}</p>
                <h3 class="font-serif text-3xl mt-3">Day ${Number(first.day)}</h3>
                <p class="text-white/90 text-sm mt-3">${escapeHtml(first.weekdayLong)}</p>
                ${dayGroup.events.length > 1 ? `<p class="text-white/90 text-xs mt-4">${dayGroup.events.length} events</p>` : ''}
                ${isToday ? '<p class="mt-4"><span class="event-tag bg-gold text-charcoal">Today</span></p>' : ''}
                ${dayHighlight ? '<p class="mt-3"><span class="event-tag bg-white text-deepRed"><span aria-hidden="true">&#9733;</span> Highlight day</span></p>' : ''}
              </div>
              <div class="p-6 md:p-8">${items}</div>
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
          <p class="max-w-3xl mx-auto text-center text-sm text-charcoal/75 mt-10">
            Based on the official Binirayan Festival 2026 Calendar of Activities. Schedules may change; follow the Province of Antique's official announcements.
          </p>
        </div>
      </section>`;

    feed.innerHTML = html;
  } catch (error) {
    showLoadError(feed, 'the event schedule');
  }
});
