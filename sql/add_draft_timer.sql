-- Add timer fields to match_drafts table

ALTER TABLE match_drafts
ADD COLUMN pick_started_at TIMESTAMP NULL COMMENT 'When current pick started',
ADD COLUMN pick_deadline TIMESTAMP NULL COMMENT 'Deadline for current pick (30s after start)';
