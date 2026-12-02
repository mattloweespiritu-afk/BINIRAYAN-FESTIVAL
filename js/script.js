document.addEventListener('DOMContentLoaded', () => {
  // Shared startup: each function safely exits when its page does not need it.
  initMobileMenu();
  initNavbarScroll();
  initHeroAudio();
  initSmoothScroll();
  initActiveNav();
  initGalleryFilters();
  initGalleryLightbox();
  initScrollButtons();
  initAdminLink();
});

/* =========================================
   Admin Portal link (footer)
   On XAMPP, php/admin/ is the real login page.
   On the online preview (Vercel / GitHub Pages) there is no PHP: the browser
   would DOWNLOAD the .php file. So first we check what the server sends back:
   a real web page (text/html) -> open this site's portal; anything else ->
   open the Admin Portal of the FULL website (PHP + MySQL host, FULL_SITE).
========================================= */
// The full website (PHP + MySQL) on InfinityFree: admin, contact form, live messages
const FULL_SITE = 'https://binirayan-festival.infinityfree.me';

function initAdminLink() {
  document.querySelectorAll('a[href$="php/admin/"]').forEach(link => {
    link.addEventListener('click', async e => {
      e.preventDefault();
      try {
        const response = await fetch(link.href + 'login.php', { method: 'HEAD' });
        const type = response.headers.get('Content-Type') || '';
        if (response.ok && type.includes('text/html')) {
          location.href = link.href;               // PHP is running: real Admin Portal
          return;
        }
      } catch (error) {
        // no answer: treat it like "no PHP here"
      }
      location.href = FULL_SITE + '/php/admin/';    // online preview: use the full website's admin
    });
  });
}

/* =========================================
   Scroll Up / Down Buttons
   Two round arrow buttons in the bottom-right corner:
   - "up" appears after you scroll down a little and jumps to the top
   - "down" shows while there is still page below and jumps to the bottom
   The buttons are created here, so no page needs extra HTML.
   Styles: .scroll-buttons / .scroll-btn in css/style.css
========================================= */
function initScrollButtons() {
  const wrap = document.createElement('div');
  wrap.className = 'scroll-buttons';
  wrap.innerHTML = `
    <button type="button" class="scroll-btn" id="scroll-up" aria-label="Scroll to top" title="Back to top">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 15l6-6 6 6"/></svg>
    </button>
    <button type="button" class="scroll-btn" id="scroll-down" aria-label="Scroll to bottom" title="Go to bottom">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
    </button>`;
  document.body.appendChild(wrap);

  const upBtn = document.getElementById('scroll-up');
  const downBtn = document.getElementById('scroll-down');

  // Jump instantly for visitors who prefer reduced motion, glide for everyone else
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const behavior = reduceMotion ? 'auto' : 'smooth';

  upBtn.addEventListener('click', () => {
    window.scrollTo({ top: 0, behavior });
  });

  downBtn.addEventListener('click', () => {
    window.scrollTo({ top: document.documentElement.scrollHeight, behavior });
  });

  // Show only the buttons that make sense for the current position
  function updateButtons() {
    const scrolled = window.scrollY;
    const maxScroll = document.documentElement.scrollHeight - window.innerHeight;

    upBtn.classList.toggle('is-visible', scrolled > 300);
    downBtn.classList.toggle('is-visible', scrolled < maxScroll - 300);
  }

  window.addEventListener('scroll', updateButtons, { passive: true });
  window.addEventListener('resize', updateButtons);
  updateButtons();
}

function initMobileMenu() {
  // Navbar guide: controls the small-screen sidebar menu.
  const menuBtn = document.getElementById('menu-btn');
  const closeBtn = document.getElementById('close-btn');
  const sidebar = document.getElementById('sidebar');
  if (!menuBtn || !sidebar) return;

  // "inert" = the closed menu can't be reached with the Tab key or a screen reader
  // (it is only moved off-screen, so without this its links could still get focus)
  sidebar.inert = true;
  let isOpen = false;

  const openMenu = () => {
    isOpen = true;
    sidebar.inert = false;
    sidebar.classList.remove('translate-x-full');
    document.body.classList.add('overflow-hidden');   // the page behind does not scroll
    menuBtn.setAttribute('aria-expanded', 'true');    // tells screen readers the menu is open
    closeBtn?.focus();                                // keyboard users start inside the menu
  };

  const closeMenu = () => {
    if (!isOpen) return;
    isOpen = false;
    sidebar.classList.add('translate-x-full');
    document.body.classList.remove('overflow-hidden');
    menuBtn.setAttribute('aria-expanded', 'false');
    sidebar.inert = true;
    menuBtn.focus();                                  // back to the button that opened it
  };

  menuBtn.addEventListener('click', openMenu);
  closeBtn?.addEventListener('click', closeMenu);
  sidebar.querySelectorAll('a').forEach(link => link.addEventListener('click', closeMenu));
  sidebar.addEventListener('click', e => { if (e.target === sidebar) closeMenu(); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') closeMenu(); });

  // If the screen gets wide (e.g. phone turned sideways) the sidebar is hidden by CSS: close it
  window.matchMedia('(min-width: 1024px)').addEventListener('change', e => { if (e.matches) closeMenu(); });
}

function initNavbarScroll() {
  // Navbar guide: gives the fixed navbar a lighter feel while scrolling.
  const navbar = document.getElementById('navbar');
  if (!navbar) return;

  let scrollTimeout;

  const removeBackground = () => {
    navbar.classList.add('bg-transparent');
    navbar.classList.remove('bg-charcoal');
    navbar.style.opacity = '1';
  };

  const addBackground = () => {
    navbar.classList.remove('bg-transparent');
    navbar.classList.add('bg-charcoal');
    navbar.style.opacity = window.scrollY === 0 ? '0.75' : '1';
  };

  const setInitialState = () => {
    addBackground();
  };

  setInitialState();

  window.addEventListener('scroll', () => {
    removeBackground();
    clearTimeout(scrollTimeout);
    scrollTimeout = setTimeout(addBackground, 150);
  });
}

function initHeroAudio() {
  // Home hero guide: syncs hidden music with the looping hero video.
  const hero = document.getElementById('hero-section');
  const video = document.getElementById('hero-video');
  const audio = document.getElementById('hero-audio');
  if (!hero || !video || !audio) return;

  let heroIsVisible = true;
  let previousVideoTime = 0;
  let firstStartDone = false;

  const resetAudio = () => {
    audio.currentTime = 0;
  };

  const resetHeroMedia = () => {
    video.currentTime = 0;
    resetAudio();
    previousVideoTime = 0;
  };

  const playHeroAudio = (reset = false) => {
    if (!heroIsVisible || video.paused) return;
    if (reset) resetAudio();
    audio.volume = 0.75;
    audio.play().catch(() => {});
  };

  const startHeroMedia = (reset = false) => {
    if (!heroIsVisible) return;
    if (reset) resetHeroMedia();

    video.play().catch(() => {});
    playHeroAudio(reset);
  };

  const startHeroMediaFromBeginning = () => {
    if (firstStartDone) return;
    firstStartDone = true;
    startHeroMedia(true);
  };

  const pauseHeroAudio = () => {
    audio.pause();
  };

  const syncWithHeroVisibility = entries => {
    const entry = entries[0];
    heroIsVisible = entry.isIntersecting && entry.intersectionRatio > 0.45;

    if (heroIsVisible) {
      startHeroMedia();
    } else {
      pauseHeroAudio();
    }
  };

  const syncAudioWithVideoLoop = () => {
    const videoLoopedBack = video.currentTime < previousVideoTime;
    previousVideoTime = video.currentTime;

    if (videoLoopedBack && heroIsVisible) {
      playHeroAudio(true);
    }
  };

  const observer = new IntersectionObserver(syncWithHeroVisibility, {
    threshold: [0, 0.45, 1],
  });

  observer.observe(hero);
  video.addEventListener('loadedmetadata', startHeroMediaFromBeginning);
  video.addEventListener('canplay', startHeroMediaFromBeginning);
  video.addEventListener('play', () => playHeroAudio(video.currentTime < 0.25));
  video.addEventListener('pause', pauseHeroAudio);
  video.addEventListener('ended', pauseHeroAudio);
  video.addEventListener('timeupdate', syncAudioWithVideoLoop);
  audio.addEventListener('ended', () => playHeroAudio(true));
  window.addEventListener('load', startHeroMediaFromBeginning);
  window.addEventListener('pageshow', event => {
    if (event.persisted) {
      firstStartDone = false;
      startHeroMediaFromBeginning();
    }
  });
  document.addEventListener('visibilitychange', () => {
    if (!document.hidden && heroIsVisible) startHeroMedia();
  });

  startHeroMediaFromBeginning();
}

function startCountdown(schedule) {
  // Home page Festival Countdown. "schedule" = every event from php/index.php
  // (date order, start_iso in Philippine time, null = Time TBA). Worked out here,
  // so it is right at the visitor's moment (also on the Vercel copy):
  //   before the festival -> counts down to the first event
  //   during the festival -> "happening now! Next up: ..." and counts down to it
  //   after the last event -> thank-you line
  const box = document.getElementById('countdown');
  if (!box) return;

  const days = document.getElementById('days');
  const hours = document.getElementById('hours');
  const minutes = document.getElementById('minutes');
  const seconds = document.getElementById('seconds');
  const message = document.getElementById('countdown-message');

  if (!schedule || !schedule.length) {
    box.classList.add('hidden');
    message.textContent = 'The festival schedule will be announced soon.';
    return;
  }

  // When an event starts ("Time TBA" events: the start of their day)
  const startOf = event => new Date(event.start_iso || event.date_iso + 'T00:00:00+08:00').getTime();
  const now = Date.now();
  const today = new Date().toLocaleDateString('en-CA', { timeZone: 'Asia/Manila' });
  const year = schedule[0].date_iso.slice(0, 4);

  // The next event that hasn't started ("Time TBA" events count until their day is over)
  const next = schedule.find(event => event.start_iso ? startOf(event) >= now : event.date_iso >= today);

  if (!next) {
    box.classList.add('hidden');
    message.textContent = "This year's festival has ended. Thank you for celebrating with us!";
    return;
  }

  const started = startOf(schedule[0]) <= now;
  message.textContent = started
    ? `The festival is happening now! Next up: ${next.title}, ${next.month_day}, ${next.time}`
    : `Countdown to Binirayan Festival ${year}`;

  const set = (el, value) => { el.textContent = String(value).padStart(2, '0'); };

  // A "Time TBA" event today: nothing exact to count down to
  if (!next.start_iso && next.date_iso <= today) {
    set(days, 0); set(hours, 0); set(minutes, 0); set(seconds, 0);
    return;
  }

  const target = startOf(next);
  const day = 1000 * 60 * 60 * 24;
  const hour = 1000 * 60 * 60;
  const minute = 1000 * 60;

  const updateCountdown = () => {
    const gap = target - Date.now();
    if (gap <= 0) {                      // it just started: move on to the next event
      clearInterval(timer);
      startCountdown(schedule);
      return;
    }
    set(days, Math.floor(gap / day));
    set(hours, Math.floor((gap % day) / hour));
    set(minutes, Math.floor((gap % hour) / minute));
    set(seconds, Math.floor((gap % minute) / 1000));
  };

  const timer = setInterval(updateCountdown, 1000);
  updateCountdown();
}

function initSmoothScroll() {
  // Body guide: supports links that jump to page sections, such as #festival-map.
  document.querySelectorAll('a[href^="#"]').forEach(link => {
    link.addEventListener('click', e => {
      const target = document.querySelector(link.getAttribute('href'));
      if (!target) return;
      e.preventDefault();
      target.scrollIntoView({ behavior: 'smooth' });
    });
  });
}

function initActiveNav() {
  // Navbar guide: highlights the current page link based on the file name.
  const currentPage = (window.location.pathname.split('/').pop() || 'index.php').toLowerCase();
  document.querySelectorAll('nav a[href]').forEach(link => {
    const href = link.getAttribute('href');
    if (!href || href.startsWith('#')) return;
    const page = href.split('/').pop().toLowerCase();
    if (page === currentPage) {
      link.classList.add('text-gold', 'active');
      link.setAttribute('aria-current', 'page');
    }
  });
}

function initGalleryFilters() {
  // Gallery guide: shows or hides gallery cards based on their data-category.
  const buttons = [...document.querySelectorAll('.gallery-filter-btn')];
  const items = [...document.querySelectorAll('.gallery-item')];
  if (!buttons.length || !items.length) return;

  const setFilter = filter => {
    buttons.forEach(btn => {
      const active = btn.dataset.filter === filter;
      btn.classList.toggle('active', active);
      btn.classList.toggle('bg-deepRed', active);
      btn.classList.toggle('text-white', active);
      btn.classList.toggle('bg-white', !active);
      btn.classList.toggle('text-brown', !active);
      btn.classList.toggle('border', !active);
      btn.classList.toggle('border-gold/20', !active);
    });

    items.forEach(item => {
      const show = filter === 'all' || item.dataset.category === filter;
      item.classList.toggle('hidden', !show);
    });
  };

  buttons.forEach(btn => btn.addEventListener('click', () => setFilter(btn.dataset.filter)));
}

function initGalleryLightbox() {
  // Gallery guide: opens selected gallery items in a keyboard-friendly viewer.
  const items = [...document.querySelectorAll('.gallery-item')];
  const lightbox = document.getElementById('lightbox');
  if (!items.length || !lightbox) return;

  const image = document.getElementById('lightbox-image');
  const title = document.getElementById('lightbox-title');
  const caption = document.getElementById('lightbox-caption');
  const counter = document.getElementById('lightbox-counter');
  const closeBtn = document.getElementById('lightbox-close');
  const prevBtn = document.getElementById('lightbox-prev');
  const nextBtn = document.getElementById('lightbox-next');

  let activeItems = items;
  let currentIndex = 0;

  const render = () => {
    const item = activeItems[currentIndex];
    image.src = item.dataset.image;
    image.alt = item.dataset.title;
    title.textContent = item.dataset.title;
    caption.textContent = item.dataset.caption;
    counter.textContent = `${currentIndex + 1} / ${activeItems.length}`;
  };

  const open = item => {
    activeItems = items.filter(el => !el.classList.contains('hidden'));
    currentIndex = Math.max(activeItems.indexOf(item), 0);
    render();
    lightbox.classList.remove('hidden');
    lightbox.classList.add('flex');
    document.body.classList.add('overflow-hidden');
  };

  const close = () => {
    lightbox.classList.add('hidden');
    lightbox.classList.remove('flex');
    document.body.classList.remove('overflow-hidden');
  };

  const move = step => {
    currentIndex = (currentIndex + step + activeItems.length) % activeItems.length;
    render();
  };

  items.forEach(item => item.addEventListener('click', () => open(item)));
  closeBtn?.addEventListener('click', close);
  prevBtn?.addEventListener('click', () => move(-1));
  nextBtn?.addEventListener('click', () => move(1));
  lightbox.addEventListener('click', e => { if (e.target === lightbox) close(); });

  document.addEventListener('keydown', e => {
    if (lightbox.classList.contains('hidden')) return;
    if (e.key === 'Escape') close();
    if (e.key === 'ArrowLeft') move(-1);
    if (e.key === 'ArrowRight') move(1);
  });
}

/* =========================================
   Shared helpers for pages that load data from php/
   (used by js/index.js, js/events.js, js/gallery.js, js/news.js, js/contact.js)
========================================= */

// SECURITY: turns special characters into safe text before it goes into the page.
// This is the JavaScript version of PHP's htmlspecialchars().
function escapeHtml(value) {
  const safe = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
  return String(value ?? '').replace(/[&<>"']/g, ch => safe[ch]);
}

// Path of a photo/video saved in the database, as seen from a page in html/.
// Usually a file in the website ("videos/clip.mp4" -> "../videos/clip.mp4").
// A full web address ("https://...") is used as it is (e.g. a big video kept
// on another host because free hosting limits file sizes).
function mediaUrl(path) {
  return /^https?:\/\//.test(path) ? path : '../' + path;
}

// Escaped text with line breaks kept (like PHP's nl2br(e($text)))
function textWithBreaks(value) {
  return escapeHtml(value).replace(/\n/g, '<br>');
}

// Pages that have a saved copy ("snapshot") in data/, made by tools/export_snapshot.php
const SNAPSHOT_PAGES = ['index', 'events', 'gallery', 'news'];

// Asks a PHP file for data and returns the JSON reply.
// On XAMPP, PHP answers with JSON from MySQL.
// On Vercel / GitHub Pages there is no PHP: the server answers 404 or sends the
// .php file as plain text. Then we read the snapshot in data/ instead
// (e.g. ../php/news.php -> ../data/news.json).
async function loadData(url) {
  const response = await fetch(url, { headers: { Accept: 'application/json' } });
  const isJson = (response.headers.get('Content-Type') || '').includes('application/json');

  if (isJson) {
    if (!response.ok) throw new Error(`Could not load ${url}`);   // real PHP error (e.g. MySQL stopped)
    return response.json();
  }

  // No PHP here: use the snapshot, if this page has one
  const page = (url.match(/php\/(\w+)\.php$/) || [])[1];
  if (!SNAPSHOT_PAGES.includes(page)) throw new Error(`No PHP and no snapshot for ${url}`);

  const snapshot = await fetch(url.replace(/php\/(\w+)\.php$/, 'data/$1.json'));
  if (!snapshot.ok) throw new Error(`Could not load the snapshot for ${url}`);
  return snapshot.json();
}

// Message shown when the data can't be loaded (for example MySQL is not running)
function showLoadError(container, what) {
  container.innerHTML = `
    <div class="max-w-2xl mx-auto my-12 bg-white rounded-[1.5rem] shadow-lg border border-gold/15 p-8 text-center text-charcoal">
      <h3 class="font-serif text-2xl text-brown">We couldn't load ${escapeHtml(what)}</h3>
      <p class="text-charcoal/75 leading-relaxed mt-3">Please refresh the page. If this keeps happening, check that Apache and MySQL are running in XAMPP.</p>
    </div>`;
}
