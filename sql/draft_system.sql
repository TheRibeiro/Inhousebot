-- Migration: Draft System for Match Creation
-- Date: 2025-11-29
-- Description: Implements ABBAABBA draft system where goalkeepers pick their teams

-- 1. Add DRAFT status to matches table
ALTER TABLE matches
MODIFY COLUMN status ENUM('DRAFT', 'CRIADA', 'FINALIZADA', 'CANCELADA') DEFAULT 'CRIADA';

-- 2. Create match_drafts table to store draft state
CREATE TABLE IF NOT EXISTS match_drafts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    match_id INT NOT NULL,

    -- Captains (the 2 goalkeepers)
    captain_a_id INT NOT NULL COMMENT 'First goalkeeper (Team A)',
    captain_b_id INT NOT NULL COMMENT 'Second goalkeeper (Team B)',

    -- Pool of available players (JSON array of user_ids)
    pool_json TEXT NOT NULL COMMENT 'JSON array of available player IDs to pick from',

    -- Draft order (ABBAABBA pattern)
    pick_order_json TEXT NOT NULL COMMENT 'JSON array defining pick order [A,B,B,A,A,B,B,A]',

    -- Current state
    current_pick INT DEFAULT 0 COMMENT 'Index of current pick (0-7, 8 = completed)',
    status ENUM('IN_PROGRESS', 'COMPLETED', 'CANCELLED') DEFAULT 'IN_PROGRESS',

    -- Teams being built
    team_a_picks JSON COMMENT 'Array of player IDs picked by captain A',
    team_b_picks JSON COMMENT 'Array of player IDs picked by captain B',

    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL,

    FOREIGN KEY (match_id) REFERENCES matches(id) ON DELETE CASCADE,
    FOREIGN KEY (captain_a_id) REFERENCES users(id),
    FOREIGN KEY (captain_b_id) REFERENCES users(id),

    INDEX idx_status (status),
    INDEX idx_match (match_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Create draft_picks table to log each pick (audit trail)
CREATE TABLE IF NOT EXISTS draft_picks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    draft_id INT NOT NULL,
    pick_number INT NOT NULL COMMENT 'Pick number in sequence (0-7)',
    captain_id INT NOT NULL COMMENT 'ID of captain who made this pick',
    player_id INT NOT NULL COMMENT 'ID of player who was picked',
    team ENUM('TEAM_A', 'TEAM_B') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (draft_id) REFERENCES match_drafts(id) ON DELETE CASCADE,
    FOREIGN KEY (captain_id) REFERENCES users(id),
    FOREIGN KEY (player_id) REFERENCES users(id),

    INDEX idx_draft (draft_id),
    UNIQUE KEY unique_pick (draft_id, pick_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Add index to queue_entries for better draft queries
ALTER TABLE queue_entries
ADD INDEX idx_status_role (status, role, created_at);

-- 5. Migration complete message
SELECT 'Draft system tables created successfully!' as message;
