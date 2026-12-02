-- =====================================================================
--  database/update_2026.sql  -  OFFICIAL Binirayan Festival 2026 calendar
--  ---------------------------------------------------------------------
--  Import this ONCE in phpMyAdmin (binirayan_db > Import). It does NOT
--  delete news, gallery, videos, messages or admin accounts.
--
--  What it does:
--   1. Saves a copy of the old events in the table events_backup_20261202.
--   2. Makes the start time optional (NULL = "Time TBA") and adds
--      category (for the filter buttons) and is_highlight (main days).
--   3. Replaces the old sample events with the official 2026 calendar.
--   4. Adds 4 news posts about the 2026 festival.
--  Source: Binirayan Festival 2026 Official Calendar of Activities,
--          Province of Antique (December 1-23, 2026).
-- =====================================================================

-- The file is UTF-8 (for letters like the ñ in Antiqueños)
SET NAMES utf8mb4;

-- 1. Backup of the old events
DROP TABLE IF EXISTS events_backup_20261202;
CREATE TABLE events_backup_20261202 AS SELECT * FROM events;

-- 2. Optional time, category and highlight
ALTER TABLE events
    MODIFY event_time TIME NULL DEFAULT NULL,
    ADD COLUMN category VARCHAR(20) NULL DEFAULT NULL AFTER venue,
    ADD COLUMN is_highlight TINYINT(1) NOT NULL DEFAULT 0 AFTER category;

-- 3. The official 2026 calendar
DELETE FROM events;
INSERT INTO events (title, description, event_date, event_time, venue, category, is_highlight) VALUES
('Opening of Binirayan Food Festival 2026', 'The festival season opens with food stalls and local flavors from across Antique.', '2026-12-01', '15:00:00', 'EBJ Freedom Park, San Jose de Buenavista', 'Opening', 1),
('Fireworks Display', 'Fireworks light up the opening night of Binirayan Festival 2026.', '2026-12-01', '19:30:00', 'EBJ Freedom Park, San Jose de Buenavista', 'Opening', 1),
('Opening Art Exhibit', 'An art exhibit opens as part of the festival program.', '2026-12-02', '13:00:00', 'City Mall, San Jose, Antique', 'Culture', 0),
('Awarding of Binirayan Pioneers Batch 2', 'Recognition of the second batch of Binirayan Pioneers.', '2026-12-02', '19:00:00', 'EBJ Freedom Park, San Jose de Buenavista', 'Community', 0),
('Sashing of Datu kang Antique 2026 & Lin-ay kang Antique 2026', 'The official candidates of Datu kang Antique and Lin-ay kang Antique 2026 receive their sashes.', '2026-12-02', '19:00:00', 'EBJ Freedom Park, San Jose de Buenavista', 'Pageant', 0),
('Binirayan sa Kabarangayan', 'The festival visits the barangays, bringing Binirayan to local communities.', '2026-12-04', '08:30:00', 'Tigunhao, Laua-an, Antique', 'Community', 0),
('Binirayan sa Kabarangayan', 'The festival visits the barangays, bringing Binirayan to local communities.', '2026-12-05', '08:30:00', 'Tordesillas, Sibalom, Antique', 'Community', 0),
('Binirayan sa Kabarangayan', 'The festival visits the barangays, bringing Binirayan to local communities.', '2026-12-07', '08:30:00', 'Tobias Fornier, Antique', 'Community', 0),
('Binirayan sa Kabarangayan', 'The festival visits the barangays, bringing Binirayan to local communities.', '2026-12-09', '08:30:00', 'Sagua, Anini-y, Antique', 'Community', 0),
('Antique Athletic League (AAL) Championship Games (Day 1)', 'Championship games of the Antique Athletic League.', '2026-12-09', NULL, 'Binirayan Sports Complex (University of Antique)', 'Sports', 0),
('Binirayan sa Kabarangayan', 'The festival visits the barangays, bringing Binirayan to local communities.', '2026-12-10', '08:30:00', 'Alvarez, Patnongon, Antique', 'Community', 0),
('AAL Championship Games (Day 2)', 'Second day of the Antique Athletic League championship games.', '2026-12-10', NULL, 'Binirayan Sports Complex, San Jose de Buenavista', 'Sports', 0),
('Binirayan Badminton Tournament (Day 1)', 'First day of the Binirayan Badminton Tournament.', '2026-12-11', '08:00:00', 'San Jose, Antique', 'Sports', 0),
('AAL Closing and Awarding', 'Closing program and awarding of the Antique Athletic League.', '2026-12-11', NULL, 'University of Antique', 'Sports', 0),
('Sintas ni Poloy', 'A festival activity named after Poloy, the Binirayan mascot.', '2026-12-12', '08:00:00', 'University of Antique, Sibalom, Antique', 'Community', 0),
('Binirayan Badminton Tournament (Day 2)', 'Second day of the Binirayan Badminton Tournament.', '2026-12-12', '08:00:00', 'San Jose, Antique', 'Sports', 0),
('Binirayan Trail Festival (Day 1)', 'First day of the Binirayan Trail Festival in Anini-y.', '2026-12-12', NULL, 'Anini-y, Antique', 'Sports', 0),
('Balangay sa Binirayan 2026 Dart Tournament (Day 1)', 'First day of the Balangay sa Binirayan dart tournament.', '2026-12-12', NULL, 'Kampo Bar, Bantiwan St., Brgy. 2, San Jose de Buenavista', 'Sports', 0),
('Balangay sa Binirayan 2026 Dart Tournament (Day 2)', 'Second day of the Balangay sa Binirayan dart tournament.', '2026-12-13', NULL, 'Kampo Bar, Bantiwan St., Brgy. 2, San Jose de Buenavista', 'Sports', 0),
('Binirayan Badminton Tournament (Day 3)', 'Third day of the Binirayan Badminton Tournament.', '2026-12-13', '08:00:00', 'San Jose, Antique', 'Sports', 0),
('Binirayan Thanksgiving Mass', 'A thanksgiving mass for the Binirayan Festival.', '2026-12-13', '07:00:00', 'Cathedral and IFI, San Jose de Buenavista', 'Community', 0),
('Binirayan Trail Festival (Day 2)', 'Second day of the Binirayan Trail Festival in Anini-y.', '2026-12-13', NULL, 'Anini-y, Antique', 'Sports', 0),
('Regional Tourism Summit', 'A regional summit on tourism held during the festival.', '2026-12-14', NULL, 'EBJ Freedom Park, San Jose de Buenavista', 'Community', 0),
('1st Province of Antique Bamboo Summit', 'The first Bamboo Summit of the Province of Antique.', '2026-12-14', '08:00:00', 'Venue to be confirmed', 'Community', 0),
('Liki sa Binirayan', 'A folk dance showcase new to the 2026 festival.', '2026-12-14', NULL, 'EBJ Freedom Park, San Jose de Buenavista', 'Culture', 0),
('Opening of Pasundayag', 'Opening of the Pasundayag exhibits of products and destinations from around Antique.', '2026-12-15', '09:00:00', 'City Mall, San Jose de Buenavista', 'Culture', 0),
('Grand Opening: Panakayun, Pangalaw sa Binirayan & Madia-as Confederation', 'Panakayun (fluvial parade), Pagpasad kang Olangan, Pangalaw sa Binirayan (the official declaration of the grand opening) and Pagpasad kang Madia-as Confederation (the oath of good governance and lighting of the unity torch).', '2026-12-15', '14:00:00', 'Malandog, Hamtic', 'Opening', 1),
('Panakayun kang Kasanag sa Harum-an', 'A torch parade from Malandog to the capital and the lighting of the 4K''s: Kalinungan, Kahilwayan, Katarungan and Kadungganan.', '2026-12-15', '17:30:00', 'Malandog, Hamtic to EBJ Freedom Park', 'Opening', 1),
('Fireworks Display', 'Fireworks celebrate the grand opening of the festival.', '2026-12-15', '19:00:00', 'EBJ Freedom Park, San Jose de Buenavista', 'Opening', 0),
('Bugal kang Antique 2026 & Layas Antiqueños Night (OKM Concert)', 'An evening honoring the pride of Antique, with a concert.', '2026-12-16', '19:00:00', 'EBJ Freedom Park, San Jose de Buenavista', 'Culture', 0),
('Preliminary Interview of Datu kang Antique & Lin-ay kang Antique 2026', 'Preliminary interview of the Datu kang Antique and Lin-ay kang Antique 2026 candidates.', '2026-12-16', NULL, 'Venue to be confirmed', 'Pageant', 0),
('Lin-ay kang Antique 2026 Festival Attire Competition', 'The Lin-ay kang Antique 2026 candidates compete in festival attire.', '2026-12-16', NULL, 'EBJ Freedom Park, San Jose de Buenavista', 'Pageant', 0),
('Coronation Night: Datu kang Antique 2026', 'Coronation night of Datu kang Antique 2026.', '2026-12-18', '19:00:00', 'EBJ Freedom Park, San Jose de Buenavista', 'Pageant', 1),
('Parada ng Lahi', 'A parade celebrating the people and heritage of Antique.', '2026-12-19', '07:00:00', 'Antique National School to EBJ Freedom Park', 'Culture', 0),
('The Search for Antique PPO''s Best Patrol Car 2026', 'The Antique Police Provincial Office search for the best patrol car.', '2026-12-19', NULL, 'EBJ Freedom Park, San Jose de Buenavista', 'Community', 0),
('Coronation Night: Lin-ay kang Antique 2026', 'Coronation night of Lin-ay kang Antique 2026.', '2026-12-19', '19:00:00', 'EBJ Gym, Binirayan Sports Complex', 'Pageant', 1),
('Sirindya Kabataan (Sangguniang Kabataan and Youth Day)', 'A day for the youth and the Sangguniang Kabataan of Antique.', '2026-12-22', '09:30:00', 'Binirayan Sports Complex, San Jose de Buenavista', 'Community', 0),
('Battle of Festivals: Malay-Ati Competition 2026', 'The Malay-Ati street dance competition, one of the most awaited events of Binirayan.', '2026-12-22', '14:00:00', 'Selected streets of San Jose & EBJ Freedom Park', 'Culture', 1),
('Binirayan Concert', 'An evening concert for the festival.', '2026-12-22', '19:00:00', 'Binirayan Sports Complex, San Jose de Buenavista', 'Culture', 0),
('Karsadyahan sa Binirayan & Drumbeating Contest', 'Street celebration and drumbeating contest on the last day of the festival.', '2026-12-23', '14:00:00', 'Selected streets of San Jose & EBJ Freedom Park', 'Closing', 1),
('Closing Awarding Ceremonies & Fireworks Display', 'The awarding ceremonies and fireworks that close Binirayan Festival 2026.', '2026-12-23', '19:00:00', 'EBJ Freedom Park, San Jose de Buenavista', 'Closing', 1);

-- 4. News about the 2026 festival (your existing posts are kept)
INSERT INTO news (title, content, image, published_date) VALUES
('Binirayan Festival 2026 kicks off with a food festival and fireworks', 'The Binirayan Festival 2026 season opened on December 1 at EBJ Freedom Park in San Jose de Buenavista. The Binirayan Food Festival welcomed visitors in the afternoon, and a fireworks display lit up the park that evening. The festival runs until December 23, with activities in the capital and in barangays across the province.

Source: Binirayan Festival 2026 Official Calendar of Activities, Province of Antique', 'images/photos/488227200_1076942467811309_5477980145151033462_n.webp', '2026-12-01'),
('Grand opening and Madia-as Confederation oath set for December 15 in Malandog, Hamtic', 'The official grand opening of Binirayan 2026 will be held on December 15 in Malandog, Hamtic, where the ten Datus are remembered to have landed. The program includes the Panakayun fluvial parade, Pangalaw sa Binirayan, and the Pagpasad kang Madia-as Confederation, an oath of good governance with the lighting of the unity torch. At 5:30 PM, a torch parade travels to EBJ Freedom Park for the lighting of the 4K''s: Kalinungan, Kahilwayan, Katarungan and Kadungganan.

Source: Binirayan Festival 2026 Official Calendar of Activities, Province of Antique', 'images/photos/530936795_1086006340338670_1975303508160695955_n.webp', '2026-12-02'),
('Datu and Lin-ay kang Antique 2026 coronation nights on December 18 and 19', 'The search for Datu kang Antique and Lin-ay kang Antique 2026 ends with two coronation nights. Datu kang Antique 2026 will be crowned on December 18 at EBJ Freedom Park, and Lin-ay kang Antique 2026 on December 19 at the EBJ Gym of the Binirayan Sports Complex. Both programs start at 7:00 PM.

Source: Binirayan Festival 2026 Official Calendar of Activities, Province of Antique', 'images/photos/600276454_1435629227929225_4529162008260032033_n.webp', '2026-12-02'),
('Malay-Ati "Battle of Festivals" on December 22, closing ceremonies on December 23', 'The Malay-Ati Competition, the Battle of Festivals, fills selected streets of San Jose and EBJ Freedom Park on December 22 from 2:00 PM. The festival ends on December 23 with Karsadyahan sa Binirayan and a drumbeating contest in the afternoon, followed by the closing awarding ceremonies and fireworks at 7:00 PM.

Source: Binirayan Festival 2026 Official Calendar of Activities, Province of Antique', 'images/photos/7217076_begjnq4689_l.webp', '2026-12-02');
