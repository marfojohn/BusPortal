-- Migration: group multi-episode content (series) under one card.
-- Run once in phpMyAdmin (SQL tab) on the "busportal" database.
-- Safe on an existing install — nothing already uploaded is touched.

ALTER TABLE videos ADD COLUMN series_name    VARCHAR(150) DEFAULT NULL AFTER category;
ALTER TABLE videos ADD COLUMN season_number  INT          DEFAULT NULL AFTER series_name;
ALTER TABLE videos ADD COLUMN episode_number INT          DEFAULT NULL AFTER season_number;

-- Episodes of the same series are always read together, so index them together.
CREATE INDEX idx_videos_series ON videos (series_name, season_number, episode_number);
