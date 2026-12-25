<?php
// Researchers create, edit and delete their projects here, post updates, and answer collaboration requests
require 'includes/app.php';
require_login('researcher');

$id = (int) get('id');
$project = ['title' => '', 'category' => '', 'skills_needed' => '', 'funding_goal' => '', 'deadline' => '', 'description' => '', 'status' => 'seeking_funding'];
if ($id) {
    $project = query('SELECT * FROM projects WHERE id = ? AND researcher_id = ?', [$id, user_id()])[0] ?? null;
    if (!$project) {
        flash('That project was not found.', 'error');
        redirect('researcher_dashboard.php');
    }
}
$self = 'manage_project.php' . ($id ? "?id=$id" : '');

if (form_sent($self)) {
    $action = post('action');
    if ($id && $action === 'delete') {
        query('DELETE FROM projects WHERE id = ?', [$id]);
        flash('The project was deleted.');
        redirect('researcher_dashboard.php');
    }
    if ($id && in_array($action, ['approved', 'rejected'], true)) {
        $who = (int) value('SELECT collaborator_id FROM collaborations WHERE id = ? AND project_id = ?', [(int) post('request_id'), $id]);
        if ($who) {
            query('UPDATE collaborations SET status = ? WHERE id = ?', [$action, (int) post('request_id')]);
            send_message(user_id(), $who, "Your request: {$project['title']}", $action === 'approved' ? 'Welcome to the team!' : 'Thank you for your interest. It does not fit this time.');
            flash($action === 'approved' ? 'They are on the team now.' : 'They are not on the team. We told them kindly.');
        }
        redirect($self);
    }
    if ($id && $action === 'update') {
        if (post('body') === '' || mb_strlen(post('body')) > 3000) {
            fail($self, 'Please write an update of up to 3,000 characters.');
        }
        query('INSERT INTO project_updates (project_id, body) VALUES (?, ?)', [$id, post('body')]);
        flash('Your update is on the project page.');
        redirect($self);
    }
    if ($id && $action === 'delete_update') {
        query('DELETE FROM project_updates WHERE id = ? AND project_id = ?', [(int) post('update_id'), $id]);
        flash('The update was deleted.');
        redirect($self);
    }

    $new = [];
    foreach (array_keys(array_intersect_key($project, array_flip(['title', 'category', 'skills_needed', 'funding_goal', 'deadline', 'description', 'status']))) as $field) {
        $new[$field] = post($field);
    }
    $day = DateTime::createFromFormat('!Y-m-d', $new['deadline']);
    if ($new['title'] === '' || mb_strlen($new['title']) > 255 || $new['description'] === '' || strlen($new['description']) > 60000) {
        fail($self, 'Please enter a title and a description.');
    }
    if (!isset(CATEGORIES[$new['category']], PROJECT_STATUSES[$new['status']])) {
        fail($self, 'Please choose a field and a stage.');
    }
    if (!is_numeric($new['funding_goal']) || $new['funding_goal'] < 0 || $new['funding_goal'] > 999999999) {
        fail($self, 'Please enter a valid funding goal.');
    }
    if ($new['deadline'] !== '' && (!$day || $day->format('Y-m-d') !== $new['deadline'] || ($new['deadline'] !== $project['deadline'] && $new['deadline'] < date('Y-m-d')))) {
        fail($self, 'The last day for pledges must be today or later.');
    }
    $new['skills_needed'] = implode(', ', array_slice(skills($new['skills_needed']), 0, 8));
    if (mb_strlen($new['skills_needed']) > 255) {
        fail($self, 'Please shorten the list of skills.');
    }
    $values = [$new['title'], $new['category'], $new['skills_needed'] ?: null, $new['funding_goal'], $new['deadline'] ?: null, $new['description'], $new['status']];
    if ($id) {
        query('UPDATE projects SET title = ?, category = ?, skills_needed = ?, funding_goal = ?, deadline = ?, description = ?, status = ? WHERE id = ?', [...$values, $id]);
    } else {
        query('INSERT INTO projects (title, category, skills_needed, funding_goal, deadline, description, status, researcher_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [...$values, user_id()]);
        $id = $conn->insert_id;
    }
    flash('Saved. This is how others see it.');
    redirect("project_details.php?id=$id");
}

$people = fn(string $status) => query('SELECT c.*, u.username, u.full_name, u.user_type, u.profile_picture_url FROM collaborations c JOIN users u ON u.id = c.collaborator_id WHERE c.project_id = ? AND c.status = ? ORDER BY c.id', [$id, $status]);
$pledges = query('SELECT i.*, COALESCE(u.full_name, u.username) AS name, u.username FROM investments i JOIN users u ON u.id = i.investor_id WHERE i.project_id = ? ORDER BY i.id DESC', [$id]);
$updates = query('SELECT * FROM project_updates WHERE project_id = ? ORDER BY created_at DESC, id DESC', [$id]);
$v = fn(string $field): string => h(old($field, $project[$field]));
page_start($id ? 'Manage project' : 'New project');
page_head($id ? $project['title'] : 'New project', $id ? '' : 'Write for somebody outside your field. They may be the one who can help.', $id ? '<div class="row"><a class="btn light" href="project_details.php?id=' . $id . '">See the page</a></div>' : '');
?>
<div class="band tight"><div class="in <?= $id ? 'aside' : 'narrow' ?>">
<form class="panel form" method="post"><?= csrf_field() ?>
<label class="f">Title <input name="title" maxlength="255" value="<?= $v('title') ?>" required></label>
<label class="f">What it is about <textarea name="description" rows="9" required><?= $v('description') ?></textarea><small>The problem, how you work, and what the money is for</small></label>
<label class="f">Skills you need <input name="skills_needed" maxlength="255" value="<?= $v('skills_needed') ?>" placeholder="Statistics, Field work"><small>With commas between them. People find your project by these words.</small></label>
<div class="pair"><label class="f">Field <select name="category" required><?= options(['' => 'Choose one'] + array_combine(array_keys(CATEGORIES), array_keys(CATEGORIES)), old('category', $project['category'])) ?></select></label><label class="f">Stage <select name="status"><?= options(PROJECT_STATUSES, old('status', $project['status'])) ?></select></label></div>
<div class="pair"><label class="f">Funding goal in dollars <input type="number" name="funding_goal" min="0" max="999999999" step="0.01" value="<?= h(old('funding_goal', $project['funding_goal'] === '' ? '' : (float) $project['funding_goal'])) ?>" required></label><label class="f">Last day for pledges <input type="date" name="deadline" value="<?= $v('deadline') ?>"><small>Optional</small></label></div>
<div class="row"><button class="btn act" name="action" value="save">Save project</button><?php if ($id): ?><button class="btn no" name="action" value="delete" formnovalidate data-confirm="The project disappears with its requests, pledges and reviews. This cannot be undone.">Delete project</button><?php endif; ?></div></form>
<?php if ($id): $pending = $people('pending'); $team = $people('approved'); ?>
<div class="stack-l side">
<section><h2 class="mid">Post an update</h2><form class="form" method="post"><?= csrf_field() ?><textarea name="body" rows="3" maxlength="3000" aria-label="Your update" placeholder="What happened since last time?" required><?= h(old('body')) ?></textarea><div><button class="btn" name="action" value="update">Post update</button></div></form>
<?php if ($updates): ?><ul class="items small"><?php foreach ($updates as $n): ?><li><div><small class="mute"><?= date('j F Y', strtotime($n['created_at'])) ?></small><p><?= h(shorten($n['body'], 120)) ?></p></div><form method="post"><?= csrf_field() ?><input type="hidden" name="update_id" value="<?= $n['id'] ?>"><button class="btn line sm" name="action" value="delete_update" data-confirm="The update is removed from the project page.">Delete</button></form></li><?php endforeach; ?></ul><?php endif; ?></section>
<section><h2 class="mid">Requests</h2><?php if ($pending): ?><ul class="items"><?php foreach ($pending as $r): ?><li class="one"><div class="with"><?= face($r) ?><div><h3><a href="profile.php?id=<?= $r['collaborator_id'] ?>"><?= h($r['full_name'] ?: $r['username']) ?></a></h3><p class="quote"><?= nl2br(h($r['contribution_details'])) ?></p></div></div><form class="row" method="post"><?= csrf_field() ?><input type="hidden" name="request_id" value="<?= $r['id'] ?>"><button class="btn act sm" name="action" value="approved">Accept</button><button class="btn line sm" name="action" value="rejected">Decline</button></form></li><?php endforeach; ?></ul><?php else: ?><p class="mute">Nobody is waiting for an answer.</p><?php endif; ?></section>
<?php if ($team): ?><section><h2 class="mid">Team</h2><ul class="items small"><?php foreach ($team as $r): ?><li><div class="with"><?= face($r) ?><b><a href="profile.php?id=<?= $r['collaborator_id'] ?>"><?= h($r['full_name'] ?: $r['username']) ?></a></b></div><form method="post"><?= csrf_field() ?><input type="hidden" name="request_id" value="<?= $r['id'] ?>"><button class="btn line sm" name="action" value="rejected" data-confirm="They leave the team and get a short message about it.">Remove</button></form></li><?php endforeach; ?></ul></section><?php endif; ?>
<section><h2 class="mid">Pledges</h2><?php if ($pledges): ?><ul class="items small"><?php foreach ($pledges as $g): ?><li><div><b><?= money($g['amount']) ?></b> from <a href="profile.php?id=<?= $g['investor_id'] ?>"><?= h($g['name']) ?></a><br><small class="mute"><?= date('j F Y', strtotime($g['invested_at'])) ?></small></div><a class="btn line sm" href="messages.php?folder=compose&amp;to=<?= urlencode($g['username']) ?>&amp;subject=<?= urlencode('Your pledge: ' . $project['title']) ?>">Write</a></li><?php endforeach; ?></ul><?php else: ?><p class="mute">No pledges yet.</p><?php endif; ?></section>
</div>
<?php endif; ?>
</div></div>
<?php page_end();
