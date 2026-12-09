-- Migration: let the operator pull news in from the internet ("Fetch news
-- now" on the admin News page) instead of typing every story by hand.
-- Run once in phpMyAdmin (SQL tab) on the "busportal" database.
-- Safe on an existing install — nothing already posted is touched.

ALTER TABLE news ADD COLUMN source     VARCHAR(120) DEFAULT NULL AFTER description;
ALTER TABLE news ADD COLUMN source_url VARCHAR(500) DEFAULT NULL AFTER source;
ALTER TABLE news ADD COLUMN guid       VARCHAR(300) DEFAULT NULL AFTER source_url;

CREATE UNIQUE INDEX idx_news_guid ON news (guid);
