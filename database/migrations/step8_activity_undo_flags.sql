-- Step 8: these actions have no safe reversal implementation.
-- Leave already-undone history unchanged to satisfy chk_logs_flags.
UPDATE activity_logs
   SET is_undoable = 0
 WHERE is_undoable = 1
   AND is_undone = 0
   AND action_type NOT IN ('add_book', 'add_category');
