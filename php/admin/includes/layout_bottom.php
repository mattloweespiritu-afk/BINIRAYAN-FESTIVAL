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

    <!-- Centered "Are you sure?" box (used by every form with data-confirm) -->
    <dialog id="confirm-dialog" class="confirm-dialog" aria-labelledby="confirm-title" aria-describedby="confirm-text">
        <div class="patadyong-band" aria-hidden="true"></div>
        <div class="p-6 md:p-7 text-center">
            <div class="mx-auto w-14 h-14 rounded-full bg-deepRed/10 text-deepRed flex items-center justify-center" aria-hidden="true">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/></svg>
            </div>
            <h2 id="confirm-title" class="font-serif text-2xl text-brown mt-4">Are you sure?</h2>
            <p id="confirm-text" class="text-charcoal/80 leading-relaxed mt-2"></p>
            <div class="flex flex-col-reverse sm:flex-row justify-center gap-3 mt-6">
                <button type="button" id="confirm-cancel" class="px-6 py-3 rounded-xl font-semibold border border-gold/40 text-brown hover:border-gold hover:bg-sand/60 transition">Cancel</button>
                <button type="button" id="confirm-ok" class="btn-festive bg-deepRed hover:bg-brown text-white px-6 py-3 rounded-xl font-semibold transition">Delete</button>
            </div>
        </div>
    </dialog>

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

        // 2. Confirmation before deleting, in a box CENTERED on the screen
        //    (the browser's own confirm() pop-up always sits at the top).
        //    One listener on the whole page, so it also works for messages
        //    that were added live after the page loaded.
        (function () {
            const dialog  = document.getElementById('confirm-dialog');
            const text    = document.getElementById('confirm-text');
            const okBtn   = document.getElementById('confirm-ok');
            let pending   = null;                        // the form waiting for an answer

            document.addEventListener('submit', e => {
                const form = e.target.closest('form[data-confirm]');
                if (!form) return;
                if (form.dataset.confirmed === '1') {    // already said "Yes": let it submit
                    delete form.dataset.confirmed;
                    return;
                }
                e.preventDefault();
                pending = form;
                text.textContent = form.dataset.confirm; // textContent: the text is never run as HTML
                okBtn.textContent = form.dataset.confirmButton || 'Delete';
                dialog.showModal();                      // centered, page behind is blocked
                okBtn.focus();
            });

            okBtn.addEventListener('click', () => {
                dialog.close();
                if (pending) {
                    pending.dataset.confirmed = '1';
                    pending.requestSubmit();             // submit again, this time for real
                    pending = null;
                }
            });
            document.getElementById('confirm-cancel').addEventListener('click', () => dialog.close());
            dialog.addEventListener('close', () => { pending = null; });     // Esc also cancels
            dialog.addEventListener('click', e => { if (e.target === dialog) dialog.close(); }); // click outside
        })();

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
    <script src="../../js/festive.js?v=39"></script>
</body>
</html>
