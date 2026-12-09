-- Migration: group music into albums, the audio equivalent of series.
-- Run once in phpMyAdmin (SQL tab) on the "busportal" database.
-- Safe on an existing install — nothing already uploaded is touched.

ALTER TABLE music ADD COLUMN album_name   VARCHAR(150) DEFAULT NULL AFTER artist;
ALTER TABLE music ADD COLUMN track_number INT          DEFAULT NULL AFTER album_name;

CREATE INDEX idx_music_album ON music (album_name, track_number);
