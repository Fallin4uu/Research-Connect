<?php
// Researchers create, edit and delete their projects here, and answer collaboration requests
require 'includes/app.php';
require_login('researcher');

$id = (int) get('id');
$project = ['title' => '', 'category' => '', 'funding_goal' => '', 'description' => '', 'status' => 'seeking_funding'];
if ($id) {
    $project = query('SELECT * FROM projects WHERE id = ? AND researcher_id = ?', [$id, user_id()])[0] ?? null;
    if (!$project) {
        flash('That project was not found.', 'error');
        redirect('researcher_dashboard.php');
    }
}
$self = 'manage_project.php' . ($id ? "?id=$id" : '');
$error = '';

if (form_sent($self)) {
    $action = post('action');
    if ($action === 'delete' && $id) {
        query('DELETE FROM projects WHERE id = ?', [$id]);
        flash('The project was deleted.');
        redirect('researcher_dashboard.php');
    }
    if (in_array($action, ['approved', 'rejected'], true) && $id) {
        query('UPDATE collaborations SET status = ? WHERE id = ? AND project_id = ?', [$action, (int) post('request_id'), $id]);
        flash("The request was $action.");
        redirect($self);
    }
    foreach (['title', 'category', 'funding_goal', 'description', 'status'] as $field) {
        $project[$field] = post($field);
    }
    if ($project['title'] === '' || mb_strlen($project['title']) > 255 || $project['description'] === '' || strlen($project['description']) > 60000) {
        $error = 'Please enter a title and a description.';
    } elseif (!in_array($project['category'], CATEGORIES, true) || !isset(PROJECT_STATUSES[$project['status']])) {
        $error = 'Please choose a category and a status.';
    } elseif (!is_numeric($project['funding_goal']) || $project['funding_goal'] < 0 || $project['funding_goal'] > 999999999) {
        $error = 'Please enter a valid funding goal.';
    } else {
        $values = [$project['title'], $project['category'], $project['funding_goal'], $project['description'], $project['status']];
        if ($id) {
            query('UPDATE projects SET title = ?, category = ?, funding_goal = ?, description = ?, status = ? WHERE id = ?', [...$values, $id]);
        } else {
            query('INSERT INTO projects (title, category, funding_goal, description, status, researcher_id) VALUES (?, ?, ?, ?, ?, ?)', [...$values, user_id()]);
        }
        flash('The project was saved.');
        redirect('researcher_dashboard.php');
    }
}

$requests = query('SELECT c.*, COALESCE(u.full_name, u.username) AS name FROM collaborations c JOIN users u ON u.id = c.collaborator_id WHERE c.project_id = ? ORDER BY c.id DESC', [$id]);
$pledges = query('SELECT i.*, COALESCE(u.full_name, u.username) AS name FROM investments i JOIN users u ON u.id = i.investor_id WHERE i.project_id = ? ORDER BY i.id DESC', [$id]);
dashboard_start($id ? 'Manage Project' : 'New Project');
?>
<?php if ($error): ?><p class="notice notice-error" role="alert"><?= h($error) ?></p><?php endif; ?>
<form method="post" class="form-container">
    <?= csrf_field() ?>
    <div class="input-group"><label for="title">Project Title</label><input type="text" id="title" name="title" maxlength="255" value="<?= h($project['title']) ?>" required></div>
    <div class="input-group"><label for="category">Category</label><select id="category" name="category" required><?= options(['' => 'Choose one'] + array_combine(CATEGORIES, CATEGORIES), (string) $project['category']) ?></select></div>
    <div class="input-group"><label for="funding_goal">Funding Goal ($)</label><input type="number" id="funding_goal" name="funding_goal" min="0" max="999999999" step="0.01" value="<?= h($project['funding_goal']) ?>" required></div>
    <div class="input-group"><label for="status">Status</label><select id="status" name="status"><?= options(PROJECT_STATUSES, $project['status']) ?></select></div>
    <div class="input-group"><label for="description">Description</label><textarea id="description" name="description" rows="6" required><?= h($project['description']) ?></textarea></div>
    <button name="action" value="save" class="btn btn-primary">Save Project</button>
</form>

<?php if ($id): ?>
    <h2>Collaboration Requests</h2>
    <?php if (!$requests): ?><p>No requests yet.</p><?php endif; ?>
    <?php foreach ($requests as $request): ?>
        <div class="review-card">
            <p><a href="profile.php?id=<?= $request['collaborator_id'] ?>"><?= h($request['name']) ?></a> <span class="badge"><?= $request['status'] ?></span></p>
            <p><?= nl2br(h($request['contribution_details'])) ?></p>
            <?php if ($request['status'] === 'pending'): ?>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="request_id" value="<?= $request['id'] ?>">
                    <button name="action" value="approved" class="btn btn-primary small-btn">Approve</button>
                    <button name="action" value="rejected" class="btn btn-secondary small-btn">Reject</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <h2>Pledges</h2>
    <?php if (!$pledges): ?><p>No pledges yet.</p><?php endif; ?>
    <?php foreach ($pledges as $pledge): ?>
        <p><?= money($pledge['amount']) ?> from <a href="profile.php?id=<?= $pledge['investor_id'] ?>"><?= h($pledge['name']) ?></a> on <?= date('M j, Y', strtotime($pledge['invested_at'])) ?></p>
    <?php endforeach; ?>

    <h2>Delete Project</h2>
    <form method="post" onsubmit="return confirm('Delete this project with its requests, pledges and reviews? This cannot be undone.');">
        <?= csrf_field() ?>
        <button name="action" value="delete" class="btn btn-danger">Delete this Project</button>
    </form>
<?php endif; ?>
<?php dashboard_end();
