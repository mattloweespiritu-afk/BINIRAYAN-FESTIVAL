/* =========================================================
   Binirayan Festival - Confetti
   ---------------------------------------------------------
   Drops a short burst of confetti ONCE:
     1. on the homepage hero (when #hero-section exists)
     2. in the admin panel, when a success message is shown
        (show_flash() marks success messages with data-confetti)
   The pieces are styled in css/festive.css (.confetti-piece).
   Nothing happens if the visitor prefers reduced motion.
========================================================= */
(function () {
    // Respect the "reduce motion" setting of the device
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    // Colours from js/tailwind-config.js
    const COLORS = ['#D4A017', '#D96C1F', '#8C2F1B', '#1E5A7A', '#F2E3C6'];

    function launchConfetti() {
        const layer = document.createElement('div');
        layer.className = 'confetti-layer';
        layer.setAttribute('aria-hidden', 'true');

        // Fewer pieces on phones
        const count = window.innerWidth < 640 ? 30 : 60;

        for (let i = 0; i < count; i++) {
            const piece = document.createElement('span');
            piece.className = 'confetti-piece';
            piece.style.left = (Math.random() * 100) + '%';
            piece.style.background = COLORS[i % COLORS.length];

            // Random speed, start delay, spin and sideways drift
            piece.style.setProperty('--fall-duration', (1.8 + Math.random() * 1.4).toFixed(2) + 's');
            piece.style.setProperty('--fall-delay', (Math.random() * 0.6).toFixed(2) + 's');
            piece.style.setProperty('--spin', Math.round(Math.random() * 720 - 360) + 'deg');
            piece.style.setProperty('--drift', Math.round(Math.random() * 120 - 60) + 'px');

            layer.appendChild(piece);
        }

        document.body.appendChild(layer);

        // Clean up after the longest piece has landed
        setTimeout(function () {
            layer.remove();
        }, 4000);
    }

    // 1. Homepage hero
    if (document.getElementById('hero-section')) {
        launchConfetti();
    }

    // 2. Admin success messages ("News post added." etc.)
    if (document.querySelector('.admin-body [data-confetti]')) {
        launchConfetti();
    }
})();
