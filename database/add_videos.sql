-- =====================================================================
--  database/add_videos.sql
--  ---------------------------------------------------------------------
--  Adds the "videos" table to an EXISTING binirayan_db, without touching
--  your other tables or data (admins, news, events, gallery, messages).
--
--  How to run: phpMyAdmin > binirayan_db > Import > choose this file.
--  (A fresh install with binirayan_db.sql already includes this table.)
-- =====================================================================

-- ---------------------------------------------------------------------
--  TABLE: videos
--  Videos shown in the "Festival in Motion" part of html/gallery.html.
--  "file" is the path from the website root, e.g. uploads/video_....mp4
--  "is_hero" = 1 marks the ONE video that plays behind the homepage
--  (html/index.html). The others are shown on the Gallery page.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS videos (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title      VARCHAR(150) NOT NULL,
    file       VARCHAR(255) NOT NULL,
    caption    VARCHAR(255) NULL DEFAULT NULL,
    is_hero    TINYINT(1)   NOT NULL DEFAULT 0,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- The video that was already on the Gallery page (only added if the table is empty)
INSERT INTO videos (title, file, caption)
SELECT 'Festival in Motion',
       'videos/snaptik_7588341116596931847_v3.mp4',
       'A featured Binirayan performance: the movement, music, and atmosphere of the celebration.'
WHERE NOT EXISTS (SELECT 1 FROM videos);

-- If the table was made before "is_hero" existed, add the column now
ALTER TABLE videos ADD COLUMN IF NOT EXISTS is_hero TINYINT(1) NOT NULL DEFAULT 0 AFTER caption;

-- The homepage background video (only added if there is no homepage video yet)
INSERT INTO videos (title, file, caption, is_hero)
SELECT 'Homepage background',
       'videos/AQOSZ5Fg8iqethlPfujHWCHJHyvoBMXc-Txc7EnBqqzMu2zer3rrdjMPtLD4QlLLPfjqqT_mi5d4WasRpg8IAdEPWCwUmsXO5P-QvSBqZXLWsA.mp4',
       'Plays at the top of the homepage.',
       1
WHERE NOT EXISTS (SELECT 1 FROM videos WHERE is_hero = 1);
