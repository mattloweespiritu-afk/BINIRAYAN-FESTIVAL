# Binirayan Festival Website: Defense Notes

Quick notes for the WS101 presentation: what to show, how it works, and answers to likely questions.

## 1. Links to open before you start

| What | Link |
|---|---|
| Full website (PHP + MySQL, works on any device) | https://binirayan-festival.infinityfree.me |
| Admin portal | https://binirayan-festival.infinityfree.me/php/admin/ |
| Static copy (Vercel, built from GitHub) | https://binirayan-festival.vercel.app |
| Local copy (XAMPP) | http://localhost/binirayan/ |

Use the **InfinityFree** links for the demo. They run the real database, so admin changes appear on the site at once.

## 2. Demo order (about 8 minutes)

1. **Home:** hero video and the festival theme. Point out the **countdown**: during the festival it reads "The festival is happening now! Next up: …" and counts to the next event.
2. **Events:** one card per festival day.
   - **Day blocks:** the woven day blocks show the day, and highlight days are red and gold.
   - **Category colours** mark the event type.
   - **Up next / ✓ Done / Today** change by themselves.
3. **History, About, Gallery, News:** quick scroll. Gallery has photos, a lightbox and videos.
4. **Contact:** send a message from your phone.
5. **Admin:** log in.
   - The message appears **without reloading** (live badge and pop-up). Open it and **reply**.
   - **Events:** add an event (time can be left empty for "Time TBA", pick a category, tick Highlight). Open the public Events page to show it. Delete it again.
   - **News / Gallery / Videos:** show add, edit and delete once.
   - **My profile:** change username or password, see all admins, **Remove** another admin.
6. **Phone view:** open the site on a phone, or press F12 and use the phone icon. Show the menu and the Events cards.

## 3. How it works (the one-minute version)

```
Browser (html/*.html) → js/<page>.js → php/<page>.php → MySQL
                       ←  JSON reply  ←  prepared SQL query
```

- **HTML** is the design. **JavaScript** asks PHP for data and builds the cards. **PHP** reads MySQL with PDO and answers in JSON.
- Every page uses the same file name in each folder: `html/events.html`, `css/events.css`, `js/events.js`, `php/events.php`.
- **Admin pages** (`php/admin/`) are normal PHP pages with forms. They use **Post/Redirect/Get**: after saving, the page redirects and shows a message, so refreshing never saves twice.

**Database tables:**
- `admins`
- `news`
- `events`
- `gallery`
- `videos`
- `messages`
- `login_attempts`, for the lockout
- `events_backup_20261202`, a copy of the old events kept before the 2026 update

## 4. CRUD summary

| Data | Create | Read | Update | Delete |
|---|---|---|---|---|
| Events | Admin → Events | Events page, homepage, countdown | Edit | Delete |
| News | Admin → News | News page, homepage | Edit | Delete |
| Gallery photos | Admin → Gallery (upload) | Gallery page | Edit caption, replace photo | Delete |
| Videos | Admin → Videos (upload) | Gallery, homepage hero | Edit, "Make hero video" | Delete |
| Messages | Visitor's Contact form | Admin → Messages (live) | Mark read or unread, Reply | Delete |
| Admin accounts | Create admin (needs admin code) | My profile | Change username or password | Remove another admin |

Visitors can only **read**, apart from sending a message. Every change needs a signed-in admin.

## 5. Security (say these clearly)

- **SQL injection:** every query uses **PDO prepared statements** (`db_query()`), so user input is never pasted into SQL.
- **XSS:** all output is escaped: `htmlspecialchars()` in PHP (`e()`) and `escapeHtml()` in JavaScript.
- **Passwords:** stored with `password_hash()` and checked with `password_verify()`. Nobody can read the real password, not even the admin.
- **CSRF:** every admin form and the contact form carry a secret token. A form from another site is rejected.
- **Brute force:** 5 wrong logins within 15 minutes lock that computer out for 5 minutes. The error never says which part was wrong.
- **Sessions:**
  - There's a new session id after login, and the admin is signed out after 30 minutes idle.
  - After a password change, or if the account is removed, other sessions are signed out on their next click.
- **Uploads:**
  - Only JPG, PNG and WebP photos (5 MB) and MP4 and WebM videos (35 MB) are accepted.
  - The **real file type** is checked, so a renamed `.exe` is rejected.
  - Each file gets a random name, and PHP can't run in `uploads/`.
- **Sign-up:** a new admin needs the **admin code**, so a visitor can't make themselves an admin.
- **Secrets:** the hosting database password lives in `includes/config.local.php` on the server only. It's in `.gitignore`, so it's not on GitHub.

## 6. "Automatic" parts (common question)

- **Up next, Done and Today** on the Events page, and the **countdown**, are **not stored in the database**. JavaScript computes them from each event's date and time in **Philippine time (Asia/Manila)**, so every visitor sees the same thing and nobody has to update it.
  - An event is **Done** 3 hours after it starts, or once its day has passed.
  - **Up next** is the first event that hasn't started yet.
  - The countdown moves to the next event by itself. After the last event (Dec 23) it shows a thank-you message.
- **Day numbers** are counted from the first event (Dec 1 = Day 1).
- **New messages** appear without reloading: the admin pages ask `messages_live.php` every 5 seconds for anything new.

## 7. Likely questions and answers

**Why PHP and MySQL instead of Firebase or Supabase?**
It's what the course uses. It runs on XAMPP offline and on any cheap PHP host online, and the SQL is easy to show and explain.

**Why are there three links?**
- **InfinityFree** runs PHP and MySQL, so it's the full site with the admin.
- **Vercel** and **GitHub Pages** only host static files. They show saved copies of the data, and the Admin link sends you to InfinityFree.
- Vercel also hosts the big hero video, because InfinityFree limits files to 10 MB.

**Where does the 2026 data come from?**
The Binirayan Festival 2026 Official Calendar of Activities from the Province of Antique (December 1–23, 2026). The schedule notes that times may change.

**What happens if the admin enters a bad value?**
PHP checks every field on the server:
- an empty title;
- an invalid time;
- a category that isn't in the list;
- the wrong file type.

The form comes back with a clear message, and nothing is saved.

**Can the admin reply to messages?**
Yes. The reply is saved with who sent it and when, and Gmail opens with everything filled in, ready to send.

**What if two admins edit at the same time?**
Each save is one SQL statement, so the last save wins. That's fine for a small festival team.

**Did you use a framework like React?**
No. It's plain HTML, Tailwind CSS through the CDN, vanilla JavaScript and plain PHP. Images were converted to WebP and lazy-loaded to keep pages fast.

**Is it mobile friendly?**
Yes. Every public and admin page was checked at phone width: no sideways scrolling, a slide-in menu, and stacked cards.

**How did you use AI?**
ChatGPT helped with the palette and layout ideas, Codex with code polishing, and Claude Code with the PHP and MySQL back end, security, testing and these notes. Every part was reviewed and can be explained.

## 8. If something goes wrong during the demo

- **A page shows old content:** press **Ctrl + F5**.
- **InfinityFree is slow or down:** use the **Vercel** link for the public pages, or start **XAMPP** (Apache + MySQL) and use http://localhost/binirayan/.
- **Locked out after wrong passwords:** wait 5 minutes, or use another admin account.
- **Video doesn't autoplay with sound:** browsers block sound until you click. Click once on the page.
