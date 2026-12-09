-- Bus Portal database schema
-- Import via phpMyAdmin (Import tab) or: mysql -u root < schema.sql

CREATE DATABASE IF NOT EXISTS busportal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE busportal;

CREATE TABLE users (
  user_id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role VARCHAR(20) NOT NULL DEFAULT 'admin',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Default login: admin / admin123
-- Stored as plain text ONLY until first login; the app upgrades it to a bcrypt hash automatically.
-- Change the password after first login.
INSERT INTO users (username, password, role) VALUES ('admin', 'admin123', 'admin');

CREATE TABLE videos (
  video_id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  category VARCHAR(50) NOT NULL DEFAULT 'Movies',
  series_name VARCHAR(150) DEFAULT NULL,
  season_number INT DEFAULT NULL,
  episode_number INT DEFAULT NULL,
  filename VARCHAR(255) NOT NULL,
  cover_image VARCHAR(255) DEFAULT NULL,
  duration VARCHAR(20) DEFAULT NULL,
  size_bytes BIGINT DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_videos_series (series_name, season_number, episode_number)
) ENGINE=InnoDB;

CREATE TABLE music (
  music_id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  artist VARCHAR(100) NOT NULL DEFAULT 'Unknown artist',
  album_name VARCHAR(150) DEFAULT NULL,
  track_number INT DEFAULT NULL,
  filename VARCHAR(255) NOT NULL,
  cover_image VARCHAR(255) DEFAULT NULL,
  size_bytes BIGINT DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_music_album (album_name, track_number)
) ENGINE=InnoDB;

CREATE TABLE news (
  news_id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  description TEXT NOT NULL,
  source VARCHAR(120) DEFAULT NULL,     -- set only on stories pulled in via "Fetch news now"; NULL means the operator wrote it
  source_url VARCHAR(500) DEFAULT NULL,
  guid VARCHAR(300) DEFAULT NULL,       -- de-dupe key from the feed, so re-fetching never posts the same story twice
  is_important TINYINT(1) NOT NULL DEFAULT 0, -- shown as a popup on every passenger page, not just the News list
  news_date DATE NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE INDEX idx_news_guid (guid)
) ENGINE=InnoDB;

CREATE TABLE advertisements (
  advert_id INT AUTO_INCREMENT PRIMARY KEY,
  company VARCHAR(120) NOT NULL,
  image VARCHAR(255) NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE emergency_contacts (
  contact_id INT AUTO_INCREMENT PRIMARY KEY,
  institution VARCHAR(120) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE faqs (
  faq_id INT AUTO_INCREMENT PRIMARY KEY,
  question VARCHAR(255) NOT NULL,
  answer TEXT NOT NULL,
  sort_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE safety_tips (
  tip_id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  body TEXT NOT NULL,
  sort_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE route_stops (
  stop_id INT AUTO_INCREMENT PRIMARY KEY,
  stop_name VARCHAR(120) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE settings (
  setting_key VARCHAR(60) PRIMARY KEY,
  setting_value VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

-- ---------- Seed data so the portal demos immediately ----------

INSERT INTO settings (setting_key, setting_value) VALUES
  ('bus_name', 'STC Intercity Coach 07'),
  ('route_label', 'Accra to Kumasi'),
  ('wifi_name', 'Bus_Free_WiFi');

INSERT INTO route_stops (stop_name, sort_order) VALUES
  ('Accra (Tudu Terminal)', 1),
  ('Nsawam', 2),
  ('Nkawkaw', 3),
  ('Konongo', 4),
  ('Kumasi (Adum Terminal)', 5);

INSERT INTO emergency_contacts (institution, phone, sort_order) VALUES
  ('Police emergency', '191', 1),
  ('Ambulance service', '193', 2),
  ('Fire service', '192', 3),
  ('Bus operator helpline', '0302 000 000', 4);

INSERT INTO safety_tips (title, body, sort_order) VALUES
  ('Keep your seatbelt fastened', 'Wear your seatbelt whenever the bus is moving. It is the single most effective protection in the event of sudden braking or an accident.', 1),
  ('Keep the aisle clear', 'Store bags in the overhead rack or under the seat in front of you. Bags in the aisle block the exits for everyone in an emergency.', 2),
  ('Know your exits', 'Take a moment to note the emergency exits nearest to your seat. Exit locations are marked in red above the windows.', 3);

INSERT INTO faqs (question, answer, sort_order) VALUES
  ('Do I need internet or mobile data to use this?', 'No. Everything on this portal is stored on the bus itself and streams over the bus Wi-Fi. It costs you no data and works even where there is no network signal.', 1),
  ('Why does my browser say there is no internet?', 'That is normal. The bus Wi-Fi is a local network, not an internet connection. This portal will keep working; other apps that need the internet will not.', 2),
  ('Will the video stop if many people watch at once?', 'The on-board server is built to serve many passengers at the same time. If playback stutters, pause for a few seconds and continue.', 3),
  ('Can I download the movies to my phone?', 'Content plays directly from the bus and is not available for download. It will be here for you on your next trip.', 4);

INSERT INTO news (title, description, news_date) VALUES
  ('Welcome aboard', 'Thank you for travelling with us today. This portal gives you free movies, music, news and travel information for the whole journey, with no mobile data needed. Tap Movies or Music to begin, or check Info for your route and safety guidance. We wish you a comfortable trip.', CURDATE()),
  ('How to use the bus portal', 'Connect to the bus Wi-Fi network, open your browser, and visit the portal address shown on the sticker by your seat. Choose what you want to watch or listen to, and it streams straight from the bus. If you lose the page, simply type the address again. The portal is free for all passengers.', CURDATE());
