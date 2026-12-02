# Binirayan Festival Website

**Designer:** Matt Lowe O. Espiritu / BSIT-3B

## Short Overview of the Project

The **Binirayan Festival Website** is an informational and promotional website about the Binirayan Festival of Antique, Philippines. It was created to introduce visitors to the festival's history, cultural meaning, activities, event highlights, gallery, news, and contact information. This project presents Binirayan not only as a yearly celebration, but also as a way of remembering Antique's heritage and community identity.

## Framework Used

The main framework used in this project is **Tailwind CSS**, loaded through CDN. Other technologies include HTML5, Custom CSS, Vanilla JavaScript, Google Fonts, Google Maps Embed, and WebP images, MP4 video, and audio assets.

The back end uses **PHP 8** (8.2) with **PDO** for safe database access, and **MySQL (MariaDB 10.4)**, both running locally through **XAMPP**. It powers the news, events, gallery, contact messages and the admin portal.

## URL/Domain

**Local (XAMPP):** http://localhost/binirayan/

**Admin Portal:** http://localhost/binirayan/php/admin/

**GitHub Pages:** https://mattloweespiritu-afk.github.io/BINIRAYAN-FESTIVAL/

**Vercel:** https://binirayan-festival.vercel.app/

**Full website online (PHP + MySQL, admin works):** https://binirayan-festival.infinityfree.me/

**Admin Portal online:** https://binirayan-festival.infinityfree.me/php/admin/

> Note: GitHub Pages and Vercel only host static files. The pages that load data from the database (news, events, gallery, contact form, admin) need a PHP + MySQL host such as XAMPP.

## Folder Structure

Every page uses the **same name in each folder**:

| Page    | Design (HTML)       | Page styles (CSS)  | Loads data (JS)   | Database (PHP)     |
|---------|---------------------|--------------------|-------------------|--------------------|
| Home    | `html/index.html`   | `css/index.css`    | `js/index.js`     | `php/index.php`    |
| About   | `html/about.html`   | `css/about.css`    | –                 | –                  |
| History | `html/history.html` | `css/history.css`  | –                 | –                  |
| Events  | `html/events.html`  | `css/events.css`   | `js/events.js`    | `php/events.php`   |
| Gallery | `html/gallery.html` | `css/gallery.css`  | `js/gallery.js`   | `php/gallery.php`  |
| News    | `html/news.html`    | `css/news.css`     | `js/news.js`      | `php/news.php`     |
| Contact | `html/contact.html` | `css/contact.css`  | `js/contact.js`   | `php/contact.php`  |

About and History have no JS/PHP file because they don't use database data.

```
binirayan/
├── index.php        → opens html/index.html
├── html/            → all pages (pure HTML)
├── css/             → style.css, festive.css, admin.css + one file per page
├── js/              → script.js, festive.js, password-toggle.js, tailwind-config.js + one file per page
├── php/             → one data file per page (returns JSON)
│   └── admin/       → Admin Portal: login, sign up, forgot password, dashboard, news, events,
│                      gallery.php + videos.php (photos / videos), messages, profile.php (My profile)
├── includes/        → db.php (database settings), functions.php (shared helpers)
├── database/        → binirayan_db.sql, binirayan_db_full.sql, add_login_attempts.sql, add_videos.sql
├── uploads/         → photos and videos uploaded from the admin panel
└── images/, audio/, videos/
```

**How a page loads its data:** `html/news.html` shows the design → `js/news.js` asks `php/news.php` → PHP reads MySQL with a prepared statement and replies with JSON → JavaScript builds the cards (every value is escaped first).

## How to Run Locally

1. Install **XAMPP**, then open the **XAMPP Control Panel** and click **Start** for **Apache** and **MySQL**.
2. Put the whole `binirayan` folder inside `C:\xampp\htdocs\`.
3. Open http://localhost/phpmyadmin → **Import** → choose **`database/binirayan_db.sql`** → **Go**.
   Then import **`database/update_2026.sql`** the same way. It adds the official 2026 calendar (41 events) and the 2026 news.
   Make the first admin with **Create an admin account** on the portal (needs the admin code).
   *(On the developer's computer, `binirayan_db_full.sql` is a full backup with real data. It is not uploaded to GitHub on purpose.)*
4. Open the website: http://localhost/binirayan/
5. Open the admin portal: http://localhost/binirayan/php/admin/ (or click **Admin Portal** in the footer).

If a page shows **ERR_CONNECTION_REFUSED**, Apache is not running. Start it again in the XAMPP Control Panel.

**Database files:**
- `binirayan_db_full.sql` (local only, not on GitHub): full backup with all data and the admin account.
- `update_2026.sql`: the official Binirayan Festival 2026 calendar (Dec 1–23), the event categories and highlight days, and 4 news posts. Saves a copy of the old events first.
- `binirayan_db.sql`: clean start with sample data only, and no admin account. Make the first admin with **Create an admin account** on the portal.
- `add_login_attempts.sql`: adds only the login-lockout table to an existing database, without deleting anything.
- `add_message_replies.sql`: adds the reply columns to the messages table of an existing database, without deleting anything.
- `add_videos.sql`: adds only the gallery videos table (with the original festival video) to an existing database, without deleting anything.

Database settings (host, name, user, password) are at the top of `includes/db.php`.

## Admin Portal

- Open it from **Admin Portal** in the footer (lock icon), or go to http://localhost/binirayan/php/admin/
- Manage **news** (with optional image), **events**, **gallery** photos (upload, caption, category) and **videos** (MP4 or WebM up to 35 MB, title, caption; the newest is shown big), using the Photos / Videos tabs on the admin Gallery page and **messages** (read, mark as read, delete). New messages appear **live**: every 5 seconds the admin pages ask `php/admin/messages_live.php` for new messages, then update the unread badge, show a small pop-up and add the message to the Messages list without reloading. **Reply** from inside a message: the reply is saved (with a *Replied* tag, who and when) and Gmail opens with the visitor's address, subject, your reply and their message filled in. Press Send in Gmail. If a Gmail App Password is set in `includes/config.local.php`, the website sends the reply itself with PHPMailer, and visitors see **Binirayan Festival** as the sender.
- **Sign up:** **"No account yet? Create an admin account"** on the portal (`php/admin/create_admin.php`). Enter a username, password (twice) and the **admin code**. The password is saved as a hash, then you are sent to the login page.
- **My profile:** click your name at the bottom of the sidebar (`php/admin/profile.php`). See your account (member since, signed-in time) and every admin account, and change your **username** or **password**. Both need your current password; wrong tries count toward the login lockout. After a password change, your other signed-in devices are signed out.
- **Remove an admin:** on My profile, every other admin has a **Remove** button (asks first). You can't remove yourself, so there is always one admin left. A removed admin is signed out on their next click.
- **Events:** start time is optional ("Time TBA"), each event has a **category** (Opening, Culture, Pageant, Sports, Community, Closing) and can be marked as a **highlight** (★, shown on the homepage). The *Up next*, *Done* and *Today* labels and the homepage countdown are **not stored**: JavaScript works them out from each event's date and time in Philippine time (Asia/Manila), so they change by themselves every day.
- **Forgot password:** the **"Forgot password?"** link under the password field (`php/admin/forgot_password.php`). Enter your username, the **admin code** and a new password. XAMPP can't send e-mails, so the admin code takes the place of a reset e-mail.
- **Admin code:** on XAMPP it is `BINIRAYAN-2026` (the default at the top of `includes/functions.php`). The **online site uses a different, secret code** set in `includes/config.local.php`, which never goes to GitHub. Only festival staff should know it. It stops a random visitor from making themselves an admin or changing someone's password.

## Security

- **PDO prepared statements** for every database query (prevents SQL injection).
- **Escaping** of all output: `htmlspecialchars()` in PHP and `escapeHtml()` in JavaScript (prevents XSS).
- **Passwords** saved with `password_hash()` and checked with `password_verify()`.
- **Sessions:** new session id after login (`session_regenerate_id`), HttpOnly cookie, automatic sign-out after **30 minutes** without activity. Every admin page also checks that the account still exists and its password hasn't changed; if it has (profile page or "Forgot password"), old sessions are signed out.
- **Login lockout:** 5 wrong attempts from the same IP within 15 minutes locks the login for **5 minutes**. The same "Invalid username or password." message is shown for any wrong login. Wrong admin codes on the sign-up and forgot-password pages count toward the same lockout.
- **CSRF tokens** on every admin form, the logout button and the contact form.
- **Upload checks:** photos only JPG/PNG/WebP up to 5 MB, videos only MP4/WebM up to 35 MB; the real file type is checked, files get random names and are saved in `uploads/` (PHP cannot run there).
- **Server-side validation** of every form.
- `includes/` and `database/` cannot be opened from the browser (`.htaccess`).

The lockout and timeout numbers and the admin code can be changed at the top of `includes/functions.php`.

## Use of AI Tool

ChatGPT, Codex, and Claude (Claude Code)

## How it is used

- **ChatGPT:** Used for UI design, color palette development, spacing, layout suggestions, and visual direction guidance.
- **Codex:** Used for code polishing and refinement.
- **Claude (Claude Code):** Used to plan and build the PHP + MySQL CRUD features (news, events, gallery, contact messages), the admin portal and login flow, security measures (prepared statements, password hashing, CSRF tokens, login rate limiting, session timeout), the festive UI refinements, and automated testing. Also used to plan the user flow diagram and prepare defense notes.

## Prompt

- "Use gold, orange, deep red, brown, sand, sea blue, and charcoal as my main color palette"
- "Be consistent with the design and color palette"
- "Make sure you will be consistent and the flow of our UI design and fix the navbar inconsistent design make sure to follow the index.html navbar and use it to the forms"
- "Consumed everything the file that i layout for our web UI design especially the UI and the flow of Binirayan Festival"
- "Add also in the footer that the location 'Provincial Capitol Ground, San Jose de Buenavista, Antique, Philippines' is clickable when it click it will redirect to contact.html will directly to the festival location make sure it will direct to the festival location when the location is click"
- "Make sure navbar especially index to other forms is href connected"
- "can put that in all forms and UI at navbar is inconsistent to all forms make it consistent same from index, about.html, contact.html, events.html. gallery.html. history.html. news.html make it consistent and i want also in all forms that it will stay solid if if i dont scroll down then if i scroll down it will go transparent"
- "can you make it a little bit transparent when the scroll bar is on top?"
- "I put a new file audio <audio controls src="audio/Antiqueño Ako.mp3" title=" "></audio> insert it to the index.html at <header id="hero-section" class="relative h-screen w-full overflow-hidden">
            <video id="hero-video" autoplay muted loop playsinline class="absolute inset-0 w-full h-full object-cover z-0">
                <source src="videos/AQOSZ5Fg8iqethlPfujHWCHJHyvoBMXc-Txc7EnBqqzMu2zer3rrdjMPtLD4QlLLPfjqqT_mi5d4WasRpg8IAdEPWCwUmsXO5P-QvSBqZXLWsA.mp4" type="video/mp4">
            </video>
            <audio id="hero-audio" autoplay preload="auto" loop aria-hidden="true">
                <source src="audio/Antiqueño Ako.mp3" type="audio/mpeg">
            </audio>
        </header>

        When the video is played the audio will autoplay but when its scrolled down it will go off automatically make sure it has no audio icon and not clickable play audio"
- "add also to the footer a link social media fb, instagram, youtube can you find also the official website or site for the binirayan thank you"
- "Be consistent with the UI design make it more festivity"

**Prompts used with Claude (Claude Code):**

- "Build PHP + MySQL CRUD on XAMPP for news, events, gallery and contact messages, using PDO prepared statements, an admin login with password_hash / password_verify, CSRF tokens and safe image uploads"
- "Make the whole website UI more festive and celebratory, while keeping it clean, readable, and respectful of Antique's culture"
- "Build the final admin flow: an Admin Portal link in the footer, a portal login page, lock the login after 5 failed attempts, a 30-minute session timeout, and logout with a CSRF token"
- "Polish the admin panel: add small inline SVG icons to the sidebar links, show an unread count badge next to Messages, and gray out events whose date has passed with a 'Past' label"
- "Put every HTML page in the html folder and separate the PHP, using the same file name for each page's HTML, CSS, JS and PHP"

## How it was applied

ChatGPT's suggestions for the color palette (gold, orange, deep red, brown, sand, sea blue, and charcoal) were applied throughout the entire website to create a cohesive visual identity that reflects the cultural significance of the Binirayan Festival. The design consistency was maintained across all pages through careful application of these colors in backgrounds, text, buttons, and accent elements.

Codex was used to polish the HTML, CSS, and JavaScript code, improving code structure, enhancing functionality, and ensuring best practices were followed. Together, both tools helped elevate the website's overall quality, making it more visually appealing and technically sound for presentation as a WS101 front-end project.

Claude Code was used to add the PHP and MySQL back end: the database tables, the CRUD pages in the admin portal, the login security (hashed passwords, CSRF tokens, lockout and session timeout), and automated tests that checked every page, form and upload.

## Data Sources

- **Events and 2026 news:** Binirayan Festival 2026 Official Calendar of Activities, Province of Antique (December 1–23, 2026). Schedules may change; the site says so under the schedule.
- **History and festival background:** Province of Antique public information about Binirayan and the Malandog landing.

## Online Hosting

- **InfinityFree** (free PHP + MySQL host) runs the full website and the admin portal online, so it works from any phone or laptop without XAMPP. The database password is kept in `includes/config.local.php` on the host only (that file is in `.gitignore` and never goes to GitHub).
- **Vercel** builds from GitHub. It can't run PHP, so it shows saved copies of the data (`data/*.json`) and sends the Admin link to InfinityFree. It also serves the big homepage video, which is too large for InfinityFree's 10 MB file limit.

## Photo Credits

Festival photos without a listed source were shared publicly by the Province of Antique and festival participants. They are used here only for a non-commercial school project, and all rights stay with their owners. A short credits note is also shown on the Gallery page.

- `images/photos/Binirayan_Festival_of_Antique.webp`: "Binirayan Festival of Antique" by Ranieljosecastaneda, [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/), via [Wikimedia Commons](https://commons.wikimedia.org/wiki/File:Binirayan_Festival_of_Antique.jpg). Converted to WebP.
- `images/photos/binirayan_sports_complex_grandstand.webp`: "Binirayan Sports Complex Grandstand", Provincial Government (Philippine government work, public domain), via [Wikimedia Commons](https://commons.wikimedia.org/wiki/File:Binirayan_Sports_Complex_Grandstand.jpg). Converted to WebP.
