-- Migration: aggregate play counts, for a popularity-based recommender.
-- Run once in phpMyAdmin (SQL tab) on the "busportal" database.
-- Safe on an existing install -- nothing already stored is touched.
--
-- Same privacy shape as search_analytics: one row per content item holding
-- a running count, never a row per play, so there is no per-passenger trail
-- to store or query -- just "how many times has this been played on this bus".

CREATE TABLE IF NOT EXISTS plays (
  content_type  ENUM('movie', 'music') NOT NULL,
  content_id    INT NOT NULL,
  play_count    INT NOT NULL DEFAULT 0,
  first_played  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  last_played   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (content_type, content_id)
) ENGINE=InnoDB;
