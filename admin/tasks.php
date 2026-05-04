<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $action = sanitizeInput($_POST['action'] ?? '');

    if ($action === 'create' || $action === 'edit') {
        $title        = sanitizeInput($_POST['title'] ?? '');
        $instructions = sanitizeInput($_POST['instructions'] ?? '');
        $reward       = (float)($_POST['reward'] ?? 0);
        $category     = sanitizeInput($_POST['category'] ?? 'general');
        $status       = in_array($_POST['status']??'', ['active','inactive']) ? $_POST['status'] : 'active';

        if (!$title || !$instructions || $reward <= 0) {
            $error = 'Please fill all required fields.';
        } else {
            if ($action === 'create') {
                addRecord('tasks', compact('title','instructions','reward','category','status'));
                $success = 'Task created.';
            } else {
                $taskId = sanitizeInput($_POST['task_id'] ?? '');
                updateById('tasks', $taskId, compact('title','instructions','reward','category','status'));
                $success = 'Task updated.';
            }
        }
    } elseif ($action === 'delete') {
        deleteById('tasks', sanitizeInput($_POST['task_id'] ?? ''));
        $success = 'Task deleted.';
    }
}

$tasks = readJson('tasks');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tasks – Admin</title>
<link rel="stylesheet" href="/assets/css/admin.css">
<meta name="csrf-token" content="<?= sanitize(generateCsrfToken()) ?>">
</head>
<body>
<div class="admin-layout">
<?php include __DIR__ . '/partials/sidebar.php'; ?>
<div class="admin-main">
    <div class="admin-topbar">
        <div style="display:flex;align-items:center;gap:10px;">
            <button class="sidebar-toggle" id="sidebar-toggle">☰</button>
            <h1>Tasks Management</h1>
        </div>
        <div class="topbar-actions">
            <button class="btn btn-primary btn-sm" onclick="openModal('create-task-modal')">+ New Task</button>
        </div>
    </div>
    <div class="admin-content">

        <?php if ($error): ?><div class="alert alert-danger"><?= sanitize($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?= sanitize($success) ?></div><?php endif; ?>

        <div class="admin-table-wrap">
            <div class="admin-table-header"><h3>All Tasks (<?= count($tasks) ?>)</h3></div>
            <table>
                <thead><tr><th>Title</th><th>Category</th><th>Reward</th><th>Status</th><th>Created</th><th>Actions</th></tr></thead>
                <tbody>
                <?php if (empty($tasks)): ?>
                <tr><td colspan="6" style="text-align:center;padding:20px;color:var(--admin-muted);">No tasks yet.</td></tr>
                <?php else: foreach ($tasks as $task): ?>
                <tr>
                    <td>
                        <strong><?= sanitize($task['title']) ?></strong>
                        <div style="font-size:.75rem;color:var(--admin-muted);margin-top:2px;"><?= sanitize(substr($task['instructions'],0,60)) ?>...</div>
                    </td>
                    <td><span class="badge badge-info"><?= sanitize($task['category']??'general') ?></span></td>
                    <td style="color:var(--admin-gold);">Rs <?= number_format($task['reward']) ?></td>
                    <td><span class="badge <?= ($task['status']??'')=='active'?'badge-success':'badge-warning' ?>"><?= sanitize($task['status']??'') ?></span></td>
                    <td style="font-size:.78rem;color:var(--admin-muted);"><?= date('d M Y', strtotime($task['created_at'])) ?></td>
                    <td>
                        <div class="table-actions">
                            <button class="btn btn-outline btn-sm" onclick="openEditTaskModal(<?= htmlspecialchars(json_encode($task), ENT_QUOTES) ?>)">Edit</button>
                            <form method="POST" style="display:inline;">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="task_id" value="<?= sanitize($task['id']) ?>">
                                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Delete this task?')">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</div>

<!-- Create Task Modal -->
<div class="modal-backdrop" id="create-task-modal">
    <div class="modal-box">
        <h3>Create New Task</h3>
        <form method="POST">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="create">
            <div class="form-group"><label>Title</label><input type="text" name="title" class="form-control" required></div>
            <div class="form-group"><label>Instructions</label><textarea name="instructions" class="form-control" rows="4" required></textarea></div>
            <div class="form-group"><label>Reward (Rs)</label><input type="number" name="reward" class="form-control" min="1" required></div>
            <div class="form-group"><label>Category</label>
                <select name="category" class="form-control">
                    <option value="social">Social Media</option>
                    <option value="review">Review</option>
                    <option value="referral">Referral</option>
                    <option value="general">General</option>
                </select>
            </div>
            <div class="form-group"><label>Status</label><select name="status" class="form-control"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('create-task-modal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Create</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Task Modal -->
<div class="modal-backdrop" id="edit-task-modal">
    <div class="modal-box">
        <h3>Edit Task</h3>
        <form method="POST">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="task_id" id="edit-task-id">
            <div class="form-group"><label>Title</label><input type="text" name="title" id="edit-task-title" class="form-control" required></div>
            <div class="form-group"><label>Instructions</label><textarea name="instructions" id="edit-task-instructions" class="form-control" rows="4" required></textarea></div>
            <div class="form-group"><label>Reward (Rs)</label><input type="number" name="reward" id="edit-task-reward" class="form-control" min="1" required></div>
            <div class="form-group"><label>Category</label>
                <select name="category" id="edit-task-category" class="form-control">
                    <option value="social">Social Media</option>
                    <option value="review">Review</option>
                    <option value="referral">Referral</option>
                    <option value="general">General</option>
                </select>
            </div>
            <div class="form-group"><label>Status</label><select name="status" id="edit-task-status" class="form-control"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('edit-task-modal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>

<script src="/assets/js/admin.js"></script>
<script>
function openEditTaskModal(task) {
    document.getElementById('edit-task-id').value = task.id;
    document.getElementById('edit-task-title').value = task.title;
    document.getElementById('edit-task-instructions').value = task.instructions;
    document.getElementById('edit-task-reward').value = task.reward;
    document.getElementById('edit-task-category').value = task.category || 'general';
    document.getElementById('edit-task-status').value = task.status;
    openModal('edit-task-modal');
}
</script>
</body>
</html>
