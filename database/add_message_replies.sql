-- =====================================================================
--  database/add_message_replies.sql
--  ---------------------------------------------------------------------
--  Adds the admin's reply to the "messages" table of an EXISTING
--  binirayan_db, without deleting anything.
--
--  How to run: phpMyAdmin > binirayan_db > Import > choose this file.
--  (A fresh install with binirayan_db.sql already has these columns.)
--
--  reply      = the text the admin wrote (NULL = not replied yet)
--  replied_at = when the reply was written
--  replied_by = username of the admin who replied
-- =====================================================================

ALTER TABLE messages
    ADD COLUMN IF NOT EXISTS reply      TEXT        NULL DEFAULT NULL AFTER is_read,
    ADD COLUMN IF NOT EXISTS replied_at DATETIME    NULL DEFAULT NULL AFTER reply,
    ADD COLUMN IF NOT EXISTS replied_by VARCHAR(50) NULL DEFAULT NULL AFTER replied_at;
