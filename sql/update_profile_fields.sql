-- Migration: Add social media links, bio, and improve position field
-- Date: 2025-11-29
-- Description: Adds fields for user profile customization and position display in queue

-- Add bio/description field
ALTER TABLE users ADD COLUMN IF NOT EXISTS bio TEXT NULL AFTER avatar;

-- Add social media links
ALTER TABLE users ADD COLUMN IF NOT EXISTS twitter_url VARCHAR(255) NULL AFTER bio;
ALTER TABLE users ADD COLUMN IF NOT EXISTS instagram_url VARCHAR(255) NULL AFTER twitter_url;
ALTER TABLE users ADD COLUMN IF NOT EXISTS twitch_url VARCHAR(255) NULL AFTER instagram_url;
ALTER TABLE users ADD COLUMN IF NOT EXISTS youtube_url VARCHAR(255) NULL AFTER twitch_url;
ALTER TABLE users ADD COLUMN IF NOT EXISTS discord_tag VARCHAR(100) NULL AFTER youtube_url;

-- Update position field to use the correct ENUM values (if not exists)
-- Position represents player's role: GK (Goleiro), FIXO (Zagueiro), ALA DEF, ALA OF, PIVO (Atacante)
ALTER TABLE users MODIFY COLUMN position ENUM('Goleiro', 'Fixo', 'Ala Def', 'Ala Of', 'Pivo') NULL;

-- Add comment to position column for clarity
ALTER TABLE users MODIFY COLUMN position ENUM('Goleiro', 'Fixo', 'Ala Def', 'Ala Of', 'Pivo') NULL
COMMENT 'Posição preferida do jogador: Goleiro (GK), Fixo (Defender), Ala Def (Defensive Wing), Ala Of (Offensive Wing), Pivo (Striker)';
