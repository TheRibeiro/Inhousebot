-- Cleanup queue_entries table
-- Remove all entries that are NOT 'EM_FILA'
DELETE FROM queue_entries WHERE status != 'EM_FILA';

-- Optional: Verify if any 'EM_FILA' users are actually in a match or draft and remove them too?
-- For now, let's just clean the history as requested.
