-- =====================================================================
--  add_login_attempts.sql
--  Adds ONLY the login_attempts table to an existing binirayan_db.
--  Safe to import in phpMyAdmin: it does NOT drop or change any of
--  your other tables or data (admins, news, events, gallery, messages).
--
--  How: phpMyAdmin > click "binirayan_db" > Import > choose this file > Go
-- =====================================================================

USE binirayan_db;

-- One row for every FAILED admin login (used for the 5-attempt lockout).
CREATE TABLE IF NOT EXISTS login_attempts (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ip_address   VARCHAR(45)  NOT NULL,   -- 45 chars fits IPv6 too
    attempted_at DATETIME     NOT NULL,
    PRIMARY KEY (id),
    INDEX idx_ip_time (ip_address, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
