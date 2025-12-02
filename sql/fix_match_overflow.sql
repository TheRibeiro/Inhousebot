-- Remove bots from match #52
DELETE FROM match_players 
WHERE match_id = 52 
AND user_id IN (
    SELECT id FROM users WHERE email LIKE 'bot%@rematch.test'
);

-- Verify the count after deletion
SELECT COUNT(*) as remaining_players FROM match_players WHERE match_id = 52;
