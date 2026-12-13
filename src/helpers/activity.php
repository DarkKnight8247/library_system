<?php
/**
 * src/helpers/activity.php
 * Writes one row to activity_logs, the persistent history behind the Activity Stack.
 * Newest row = top of the stack. Pass $undoable=true only for actions supported by ActivityModel::undoLatest().
 */
if (!defined('BASE_PATH')) { http_response_code(403); exit('Direct access not allowed.'); }

function log_activity(?int $userId, string $actionType, string $description,
                      ?string $entityType = null, ?int $entityId = null, bool $undoable = false): int
{
    $description = function_exists('mb_substr') ? mb_substr($description, 0, 255, 'UTF-8') : substr($description, 0, 255);

    $st = db()->prepare(
        'INSERT INTO activity_logs (user_id, action_type, description, entity_type, entity_id, is_undoable)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $st->execute([$userId, $actionType, $description, $entityType, $entityId, $undoable ? 1 : 0]);
    return (int) db()->lastInsertId();
}
