-- =====================================================================
--  Binirayan Festival Website - Database Setup
--  WS101 School Project
--
--  HOW TO USE:
--  1. Start Apache and MySQL in the XAMPP Control Panel.
--  2. Open http://localhost/phpmyadmin
--  3. Click the "Import" tab, choose this file, then click "Import" / "Go".
--
--  This file creates the database "binirayan_db", its 5 tables,
--  and some sample rows taken from the original website content.
--  NOTE: No admin account is inserted here. Create it with
--        admin/create_admin.php so the password is properly hashed.
-- =====================================================================

-- Create the database (utf8mb4 supports special characters like ñ)
CREATE DATABASE IF NOT EXISTS binirayan_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE binirayan_db;

-- Drop old tables so this file can be re-imported cleanly
DROP TABLE IF EXISTS admins;
DROP TABLE IF EXISTS news;
DROP TABLE IF EXISTS events;
DROP TABLE IF EXISTS gallery;
DROP TABLE IF EXISTS videos;
DROP TABLE IF EXISTS messages;
DROP TABLE IF EXISTS login_attempts;


-- ---------------------------------------------------------------------
--  TABLE: admins
--  Stores admin accounts. Passwords are NEVER stored as plain text,
--  only as a hash made by PHP's password_hash().
-- ---------------------------------------------------------------------
CREATE TABLE admins (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username      VARCHAR(50)  NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
--  TABLE: news
--  News posts shown on html/news.html and the home page preview.
--  "image" stores a path relative to the website root,
--  e.g. "images/photos/photo.webp" or "uploads/news_abc123.jpg".
-- ---------------------------------------------------------------------
CREATE TABLE news (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title          VARCHAR(200) NOT NULL,
    content        TEXT         NOT NULL,
    image          VARCHAR(255) NULL DEFAULT NULL,
    published_date DATE         NOT NULL,
    created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
--  TABLE: events
--  Festival schedule shown on html/events.html (sorted by date/time).
-- ---------------------------------------------------------------------
CREATE TABLE events (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title       VARCHAR(200) NOT NULL,
    description TEXT         NOT NULL,
    event_date  DATE         NOT NULL,
    event_time  TIME         NOT NULL,
    venue       VARCHAR(200) NOT NULL,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
--  TABLE: gallery
--  Photos shown on html/gallery.html.
--  "category" powers the filter buttons on the gallery page.
--  ENUM means only these 4 values are allowed.
-- ---------------------------------------------------------------------
CREATE TABLE gallery (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title      VARCHAR(150) NOT NULL,
    image      VARCHAR(255) NOT NULL,
    caption    VARCHAR(255) NULL DEFAULT NULL,
    category   ENUM('performances', 'heritage', 'community', 'festival') NOT NULL DEFAULT 'festival',
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
--  TABLE: videos
--  Videos shown in the "Festival in Motion" part of html/gallery.html.
--  "file" is the path from the website root, e.g. uploads/video_....mp4
--  "is_hero" = 1 marks the ONE video that plays behind the homepage
--  (html/index.html). The others are shown on the Gallery page.
-- ---------------------------------------------------------------------
CREATE TABLE videos (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title      VARCHAR(150) NOT NULL,
    file       VARCHAR(255) NOT NULL,
    caption    VARCHAR(255) NULL DEFAULT NULL,
    is_hero    TINYINT(1)   NOT NULL DEFAULT 0,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
--  TABLE: messages
--  Messages sent by visitors from the contact form (html/contact.html).
--  is_read: 0 = unread, 1 = read (changed by the admin).
--  reply / replied_at / replied_by: the admin's answer (NULL = not replied yet).
-- ---------------------------------------------------------------------
CREATE TABLE messages (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name       VARCHAR(100) NOT NULL,
    email      VARCHAR(150) NOT NULL,
    subject    VARCHAR(150) NOT NULL,
    message    TEXT         NOT NULL,
    is_read    TINYINT(1)   NOT NULL DEFAULT 0,
    reply      TEXT         NULL DEFAULT NULL,
    replied_at DATETIME     NULL DEFAULT NULL,
    replied_by VARCHAR(50)  NULL DEFAULT NULL,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  TABLE: login_attempts
--  One row for every FAILED admin login. Used for rate limiting:
--  5 failed attempts from the same IP within 15 minutes locks the
--  login form for that IP for 5 minutes. A successful login deletes
--  that IP's rows, and rows older than 1 day are cleaned up.
-- ---------------------------------------------------------------------
CREATE TABLE login_attempts (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ip_address   VARCHAR(45)  NOT NULL,   -- 45 chars fits IPv6 too
    attempted_at DATETIME     NOT NULL,
    PRIMARY KEY (id),
    INDEX idx_ip_time (ip_address, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
--  SAMPLE DATA (taken from the original static pages)
-- =====================================================================

-- News: newest first will be shown on the website
INSERT INTO news (title, content, image, published_date) VALUES
('Opening lights and public festival activity begin the celebration period',
 'Visitors can expect the start of public festival activity, including opening visuals, community presence, and stronger movement around the main San Jose event area at Evelio B. Javier Freedom Park.',
 'images/photos/488227200_1076942467811309_5477980145151033462_n.webp',
 '2026-12-01'),

('Festival Week Preparations Highlight Antique''s Shared Pride',
 'Organizers, local groups, and performers continue preparations for a celebration that brings together heritage, artistry, and public participation across the province.',
 'images/photos/Binirayan_Festival_of_Antique.webp',
 '2026-11-30'),

('Municipal booths and Pasundayag exhibits are now in place',
 'Product exhibits and destination showcases at Freedom Park strengthen the festival''s public information and tourism atmosphere.',
 'images/photos/600276454_1435629227929225_4529162008260032033_n.webp',
 '2026-11-29'),

('Opening Program Guidelines Released',
 'Public reminders and attendance guidance have been shared ahead of the opening day celebration.',
 'images/photos/ati.webp',
 '2026-11-28'),

('School Groups Prepare for Cultural Showcase',
 'Student performers and community artists continue rehearsals for heritage-inspired presentations.',
 'images/photos/7217076_begjnq4689_l.webp',
 '2026-11-26'),

('Festival Viewing Areas Announced',
 'Visitors are encouraged to review designated viewing points and activity zones across major areas.',
 'images/photos/binirayan_sports_complex_grandstand.webp',
 '2026-11-24');


-- Events: the festival week schedule
INSERT INTO events (title, description, event_date, event_time, venue) VALUES
('Opening Ceremony and Fluvial Tribute',
 'A ceremonial opening that honors Antique''s remembered heritage through symbolic activity, public gathering, and opening festival rites.',
 '2026-12-20', '08:00:00', 'Malandog Beach, Hamtic'),

('Malay-Ati Competition',
 'One of the most anticipated festival events, featuring dramatic performance, movement, costume, and community representation.',
 '2026-12-21', '17:00:00', 'Evelio B. Javier Freedom Park'),

('Lin-ay kang Antique Pageant',
 'A signature pageant event that celebrates grace, representation, and festival pride through a major evening program.',
 '2026-12-22', '19:00:00', 'Binirayan Gym'),

('Street Performances and Cultural Presentations',
 'Public performances and local presentations fill the festival with rhythm, movement, visibility, and community energy.',
 '2026-12-23', '14:00:00', 'Major streets and public grounds'),

('Closing Program and Community Celebration',
 'A concluding festival program of gratitude, reflection, and shared celebration that closes the week with community pride.',
 '2026-12-24', '18:00:00', 'Provincial Capitol Grounds');


-- Gallery: the existing photos with their filter categories
INSERT INTO gallery (title, image, caption, category) VALUES
('Binirayan Showcase',   'images/photos/Binirayan_Festival_of_Antique.webp',                         'A vibrant festival highlight capturing movement, costume, and celebration.', 'festival'),
('Heritage Monument',    'images/photos/530936795_1086006340338670_1975303508160695955_n.webp',       'A strong visual symbol of Antique''s remembered history and identity.',       'heritage'),
('Dance Performance',    'images/photos/7217076_begjnq4689_l.webp',                                   'Movement, rhythm, and costume come together in festival performance.',       'performances'),
('Festival Celebration', 'images/photos/488227200_1076942467811309_5477980145151033462_n.webp',       'A festival moment filled with public energy and celebration.',                'community'),
('Festival Atmosphere',  'images/photos/600276454_1435629227929225_4529162008260032033_n.webp',       'A colorful scene that reflects the excitement of Binirayan.',                 'festival'),
('Ati Heritage',         'images/photos/ati.webp',                                                    'A cultural image reflecting the heritage dimension of the festival story.',   'heritage'),
('Festival Scene',       'images/photos/binirayan festival.webp',                                     'A lively look into the visual identity of the celebration.',                  'festival'),
('Festival Highlights',  'images/photos/images (2) (1).webp',                                         'A visual highlight from the broader celebration.',                            'festival'),
('Performance Detail',   'images/photos/messengercreationa491d525-c15f-4ad0-b8ef-eaa160b7ad0d.webp',  'A closer look at movement, costume, and stage presence.',                     'performances');


-- Videos: the homepage background video + the video on the Gallery page
INSERT INTO videos (title, file, caption, is_hero) VALUES
('Homepage background', 'videos/AQOSZ5Fg8iqethlPfujHWCHJHyvoBMXc-Txc7EnBqqzMu2zer3rrdjMPtLD4QlLLPfjqqT_mi5d4WasRpg8IAdEPWCwUmsXO5P-QvSBqZXLWsA.mp4', 'Plays at the top of the homepage.', 1),
('Festival in Motion', 'videos/snaptik_7588341116596931847_v3.mp4', 'A featured Binirayan performance: the movement, music, and atmosphere of the celebration.', 0);
