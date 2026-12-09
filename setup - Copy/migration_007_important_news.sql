-- Migration: let the operator mark an announcement "important" so it pops up
-- on every passenger page (not just the News list) until read or dismissed.
-- Run once in phpMyAdmin (SQL tab) on the "busportal" database.
-- Safe on an existing install — nothing already posted is touched.

ALTER TABLE news ADD COLUMN is_important TINYINT(1) NOT NULL DEFAULT 0 AFTER guid;
