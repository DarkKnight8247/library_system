<?php
require_once __DIR__ . '/../../includes/init.php';
require_role('admin');

$postAction = post_str('operation');
if ($postAction === '') {
    $postAction = post_str('action');
}

if (is_post() && $postAction === 'undo') {
    if (!csrf_verify()) {
        flash_set('error', 'Your session expired. Please try again.');
    } else {
        $logId = ctype_digit(post_str('log_id')) ? (int) post_str('log_id') : 0;
        try {
            if ($logId < 1) {
                throw new InvalidArgumentException('Choose a valid undo action.');
            }
            ActivityModel::undoLatest(current_user()['user_id'], $logId);
            flash_set('success', 'The action was undone successfully.');
        } catch (InvalidArgumentException $ex) {
            flash_set('error', $ex->getMessage());
        }
    }
    redirect('admin/logs/index.php');
}

$linkedList = ActivityModel::historyLinkedList();
$searchId = is_post() ? post_str('search_id') : input_str($_GET, 'search_id');

if (is_post() && $postAction === 'delete_node') {
    $requestedWith = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');
    $accept = strtolower($_SERVER['HTTP_ACCEPT'] ?? '');
    $isAjaxRequest = $requestedWith === 'xmlhttprequest'
        || strpos($accept, 'application/json') !== false;
    $result = ['success' => false, 'message' => 'The linked-list node could not be removed.'];
    $responseCode = 200;

    if (!csrf_verify()) {
        $result['message'] = 'Your session expired. Please reload the page and try again.';
        $responseCode = 403;
    } else {
        $logIdText = post_str('log_id');
        if (!ctype_digit($logIdText) || (int) $logIdText < 1) {
            $result['message'] = 'Choose a valid activity node.';
            $responseCode = 422;
        } elseif ($linkedList->delete((int) $logIdText)) {
            $check = db()->prepare('SELECT COUNT(*) FROM activity_logs WHERE log_id = ?');
            $check->execute([(int) $logIdText]);
            if ((int) $check->fetchColumn() === 1) {
                $result = [
                    'success' => true,
                    'logId' => (int) $logIdText,
                    'remaining' => $linkedList->count(),
                    'message' => 'The node was removed from this in-memory list. The database record is unchanged.'
                ];
            } else {
                $result['message'] = 'The database record was not found; no database changes were made.';
                $responseCode = 409;
            }
        } else {
            $result['message'] = 'That activity node was not found in the linked list.';
            $responseCode = 404;
        }
    }

    if ($isAjaxRequest) {
        http_response_code($responseCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    flash_set(
        $result['success'] ? 'success' : 'error',
        $result['success']
            ? 'The linked-list delete requires JavaScript to update only the current page. The database record is unchanged.'
            : $result['message']
    );
    redirect('admin/logs/index.php');
} elseif (is_post() && $postAction !== 'undo') {
    flash_set('error', 'Invalid Activity Logs action.');
}

$history = ActivityModel::historyStack();
$activities = $linkedList->traverse();
$undoStack = ActivityModel::undoStack();
$undoTop = $undoStack->peek();
$searchNode = null;
$searchError = false;
if ($searchId !== '') {
    if (ctype_digit($searchId) && (int) $searchId > 0) {
        $searchNode = $linkedList->search((int) $searchId);
    } else {
        $searchError = true;
    }
}
$pageTitle = 'Activity Logs';
$activeMenu = 'logs';
$pageStyles = ['css/admin.css'];
$pageScripts = ['js/activity-logs.js'];
include BASE_PATH . '/includes/header.php';
?>
<div class="page-header">
    <div>
        <h1>Activity Logs</h1>
        <div class="muted">Newest activity is at the top of the history stack.</div>
    </div>
</div>

<section class="card" aria-labelledby="undoStackTitle">
    <div class="card-head">
        <h2 id="undoStackTitle">Undo Stack Preview</h2>
        <span class="badge badge-info"><?= (int) $undoStack->count() ?> eligible</span>
    </div>
<?php if ($undoTop === null): ?>
    <div class="empty-note">No actions are currently eligible for undo.</div>
<?php else: ?>
    <p><strong>Top action #<?= (int) $undoTop['log_id'] ?>:</strong>
        <?= e($undoTop['description']) ?> &middot;
        <?= e(format_datetime($undoTop['created_at'])) ?></p>
    <p class="muted">Undo processes only this top eligible action. Older eligible actions remain below it.</p>
    <form method="post" data-confirm="Undo the newest eligible action? This cannot be redone automatically.">
        <?= csrf_field() ?>
        <input type="hidden" name="operation" value="undo">
        <input type="hidden" name="log_id" value="<?= (int) $undoTop['log_id'] ?>">
        <button type="submit" class="btn btn-danger">Undo Top Action</button>
    </form>
<?php endif; ?>
</section>

<section class="card">
    <div class="card-head" data-linked-list>
        <h2>Activity History · Linked List Traversal</h2>
        <span id="linkedListCount" class="badge badge-info"><?= (int) $linkedList->count() ?> nodes</span>
    </div>
    <p class="muted">
        On page load, database records are read oldest-first and inserted at the beginning of a singly linked list.
        This table is rendered by traversing each node from HEAD to NULL. Removing a node below affects only
        this request; refreshing rebuilds the list from the unchanged database history.
    </p>
    <form method="get" class="form-row">
        <label for="activitySearchId">Search linked list by activity ID</label>
        <input id="activitySearchId" name="search_id" type="number" min="1" class="form-control"
               value="<?= e($searchId) ?>" placeholder="Enter a log ID">
        <button type="submit" class="btn btn-secondary">Search</button>
        <a class="btn btn-secondary" href="<?= e(url('admin/logs/index.php')) ?>">Clear</a>
    </form>
    <div id="linkedListFeedback" class="alert" role="status" hidden><span></span></div>
<?php if ($searchId !== ''): ?>
    <div id="linkedListSearchResult" class="alert alert-<?= $searchError || $searchNode === null ? 'error' : 'success' ?>" role="status">
        <span>
<?php if ($searchError): ?>
            Enter a valid positive activity ID.
<?php elseif ($searchNode === null): ?>
            Activity #<?= e($searchId) ?> was not found in the linked list.
<?php else: ?>
            Found activity #<?= (int) $searchNode->data['log_id'] ?> using LinkedList::search().
            <?= e($searchNode->data['description']) ?>
<?php endif; ?>
        </span>
    </div>
<?php endif; ?>
    <p id="linkedListChain" class="muted">
        HEAD
<?php foreach ($activities as $activity): ?>
        &rarr; #<?= (int) $activity['log_id'] ?>
<?php endforeach; ?>
        &rarr; NULL
    </p>
    <div id="linkedListEmptyState" class="empty-note" <?= $activities ? 'hidden' : '' ?>>No activity has been recorded yet.</div>
    <div id="linkedListTableWrap" class="table-wrap" <?= !$activities ? 'hidden' : '' ?>>
        <table class="table">
            <thead>
                <tr><th>Position</th><th>Log ID</th><th>Date and Time</th><th>Administrator / Member</th><th>Action Type</th><th>Description</th><th>Undo Status</th><th>Linked List</th></tr>
            </thead>
            <tbody>
<?php foreach ($activities as $index => $activity):
    $eligible = (int) $activity['is_undoable'] === 1 && (int) $activity['is_undone'] === 0;
    $isTop = $eligible && $undoTop !== null && (int) $undoTop['log_id'] === (int) $activity['log_id'];
?>
                <tr data-log-id="<?= (int) $activity['log_id'] ?>">
                    <td><?= (int) $index + 1 ?></td>
                    <td><?= (int) $activity['log_id'] ?></td>
                    <td><?= e(format_datetime($activity['created_at'])) ?></td>
                    <td><?= e($activity['actor_name']) ?></td>
                    <td><?= e(ucwords(str_replace('_', ' ', $activity['action_type']))) ?></td>
                    <td>
                        <?= e($activity['description']) ?>
                        <details>
                            <summary>Details</summary>
                            <div>Entity: <?= e($activity['entity_type'] ?? '—') ?><?= $activity['entity_id'] !== null ? ' #' . (int) $activity['entity_id'] : '' ?></div>
                            <div>Undoable flag: <?= (int) $activity['is_undoable'] ? 'Yes' : 'No' ?></div>
                        </details>
                    </td>
                    <td>
<?php if ((int) $activity['is_undone'] === 1): ?>
                        <span class="badge badge-info">Undone</span>
<?php elseif ($isTop): ?>
                        <span class="badge badge-success">Undoable · top</span>
<?php elseif ($eligible): ?>
                        <span class="badge badge-warning">Undoable · waiting</span>
<?php else: ?>
                        <span class="badge">Not undoable</span>
<?php endif; ?>
                    </td>
                    <td>
                        <form method="post" data-linked-list-delete data-confirm="Remove this node from the in-memory list only? The database activity record will remain.">
                            <?= csrf_field() ?>
                            <input type="hidden" name="operation" value="delete_node">
                            <input type="hidden" name="log_id" value="<?= (int) $activity['log_id'] ?>">
                            <input type="hidden" name="search_id" value="<?= e($searchId) ?>">
                            <button type="submit" class="btn btn-secondary">Delete node</button>
                        </form>
                    </td>
                </tr>
<?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php include BASE_PATH . '/includes/footer.php'; ?>
