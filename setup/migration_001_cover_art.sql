-- Migration: add cover art support to an existing bus-portal database.
-- Run this once in phpMyAdmin (SQL tab) on the "busportal" database.
-- Safe to run even if you've already uploaded videos/music — no data is lost.

ALTER TABLE videos ADD COLUMN cover_image VARCHAR(255) DEFAULT NULL AFTER filename;
ALTER TABLE music  ADD COLUMN cover_image VARCHAR(255) DEFAULT NULL AFTER filename;
