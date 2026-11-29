<?php
/**
 * php/admin/includes/layout_bottom.php
 * ------------------------------------------------------------------
 * Closes the admin layout and adds small scripts:
 *  1. Open/close the sidebar on mobile.
 *  2. Ask "Are you sure?" before any form marked with data-confirm
 *     (used on every Delete button).
 *  3. LIVE MESSAGES: every 5 seconds, ask messages_live.php if a new
 *     Contact-form message arrived. If yes: update the unread badges,
 *     show a small pop-up, and on the Messages page add the message to
 *     the top of the list, all without reloading the page.
 */
?>
            </div>
        </main>
    </div>

    <script>
        // 1. Mobile sidebar toggle
        (function () {
            const btn = document.getElementById('admin-menu-btn');
            const sidebar = document.getElementById('admin-sidebar');
            const overlay = document.getElementById('admin-overlay');
            if (!btn || !sidebar || !overlay) return;

            const setOpen = open => {
                sidebar.classList.toggle('-translate-x-full', !open);
                overlay.classList.toggle('hidden', !open);
                btn.setAttribute('aria-expanded', String(open));
            };

            btn.addEventListener('click', () => setOpen(true));
            overlay.addEventListener('click', () => setOpen(false));
            document.addEventListener('keydown', e => { if (e.key === 'Escape') setOpen(false); });
        })();

        // 2. Confirmation before deleting. One listener on the whole page, so it
        //    also works for messages that were added live after the page loaded.
        document.addEventListener('submit', e => {
            const form = e.target.closest('form[data-confirm]');
            if (form && !confirm(form.dataset.confirm)) e.preventDefault();
        });

        // 2b. REPLY: when "Send reply" is clicked, open Gmail with the reply ready
        //     (XAMPP can't send email). The form then saves the reply in the database.
        document.addEventListener('submit', e => {
            const form = e.target.closest('form[data-reply]');
            if (!form || e.defaultPrevented) return;
            const reply = form.querySelector('textarea[name="reply"]').value.trim();
            if (!reply) return;                         // the server shows "Write your reply first."
            const url = 'https://mail.google.com/mail/?view=cm&fs=1'
                + '&to=' + encodeURIComponent(form.dataset.to)
                + '&su=' + encodeURIComponent(form.dataset.subject)
                + '&body=' + encodeURIComponent(reply + form.dataset.quote);
            window.open(url, '_blank', 'noopener');     // new tab (allowed: it comes from a click)
        });

        // 2c. The website sends the reply email itself: show "Sending..." (it can take a few seconds)
        document.addEventListener('submit', e => {
            const form = e.target.closest('form[data-reply-direct]');
            if (!form || e.defaultPrevented) return;
            const button = form.querySelector('button[type="submit"]');
            button.disabled = true;
            button.textContent = 'Sending…';
        });

        // 3. LIVE MESSAGES (see messages_live.php)
        (function () {
            const CHECK_EVERY = 5000;                                   // 5 seconds
            let latestId = Number(document.body.dataset.latestMessage) || 0;
            const list = document.getElementById('message-list');      // only on messages.php
            const filter = list ? list.dataset.filter : 'all';

            // Small pop-up in the corner (textContent = shown as plain text, safe)
            const toastBox = document.createElement('div');
            toastBox.className = 'live-toast-box';
            toastBox.setAttribute('aria-live', 'polite');                // screen readers announce it
            document.body.appendChild(toastBox);

            function showToast(message) {
                const toast = document.createElement('div');
                toast.className = 'live-toast';
                const text = document.createElement('p');
                text.textContent = 'New message from ' + message.name + ': ' + message.subject;
                toast.appendChild(text);
                if (!list) {                                            // other pages: link to Messages
                    const link = document.createElement('a');
                    link.href = 'messages.php';
                    link.textContent = 'Open';
                    toast.appendChild(link);
                }
                toastBox.appendChild(toast);
                setTimeout(() => toast.remove(), 8000);
            }

            // Write a number into every element marked data-live="..."
            function setLive(name, value) {
                document.querySelectorAll('[data-live="' + name + '"]').forEach(el => { el.textContent = value; });
            }

            function updateCounts(data) {
                const label = data.unread + ' unread ' + (data.unread === 1 ? 'message' : 'messages');
                setLive('unread-number', data.unread);
                setLive('unread-label', label);
                setLive('unread-tile', data.unread);
                setLive('unread-tab', data.unread);
                setLive('total', data.total);
                document.getElementById('live-unread-badge')?.classList.toggle('hidden', data.unread === 0);
                document.getElementById('live-unread-dot')?.classList.toggle('hidden', data.unread === 0);
            }

            async function check() {
                if (document.hidden) return;                            // tab not visible: skip
                try {
                    const response = await fetch('messages_live.php?after=' + latestId + '&filter=' + filter,
                                                 { headers: { Accept: 'application/json' } });
                    const data = await response.json();

                    if (response.status === 401) {                      // signed out (timeout, password changed)
                        clearInterval(timer);
                        location.href = data.login;
                        return;
                    }

                    updateCounts(data);

                    data.new.forEach(message => {
                        latestId = Math.max(latestId, message.id);
                        showToast(message);
                        if (list && !list.querySelector('[data-message-id="' + message.id + '"]')) {
                            document.getElementById('message-empty')?.remove();
                            // The HTML was made on the server by message_item.php (all text escaped with e())
                            list.insertAdjacentHTML('afterbegin', message.html);
                            list.firstElementChild.classList.add('live-new');
                        }
                    });
                    latestId = Math.max(latestId, data.latest_id);
                } catch (error) {
                    // Server not reachable for a moment (e.g. Apache restarting): try again next time
                }
            }

            const timer = setInterval(check, CHECK_EVERY);
            document.addEventListener('visibilitychange', () => { if (!document.hidden) check(); });
        })();
    </script>

    <!-- 3. Confetti when a success message is shown -->
    <script src="../../js/festive.js?v=28"></script>
</body>
</html>
