<?php
require 'includes/app.php';

$id = (int) get('id');
$self = "project_details.php?id=$id";
$load = fn() => query(
    'SELECT p.*, COALESCE(u.full_name, u.username) AS researcher_name, u.username, u.institution FROM projects p JOIN users u ON u.id = p.researcher_id WHERE p.id = ?',
    [$id]
)[0] ?? null;
$project = $load();
if (!$project) {
    http_response_code(404);
    public_start('Project not found');
    echo '<main class="container section"><h1>Project not found</h1><p><a href="projects.php">See all projects</a></p></main>';
    public_end();
    exit;
}

$is_owner = (int) $project['researcher_id'] === user_id();
$request = user_type() === 'collaborator' ? (query('SELECT status FROM collaborations WHERE project_id = ? AND collaborator_id = ?', [$id, user_id()])[0]['status'] ?? null) : null;
$can_join = user_type() === 'collaborator' && !$request && $project['status'] !== 'completed';
$can_invest = user_type() === 'investor' && $project['status'] === 'seeking_funding';
$can_review = user_id() && !$is_owner && $project['status'] === 'completed'
    && !query('SELECT id FROM reviews WHERE project_id = ? AND user_id = ?', [$id, user_id()]);

if (form_sent($self)) {
    require_login();
    $action = post('action');
    if ($action === 'join' && $can_join && post('details') !== '') {
        query('INSERT INTO collaborations (project_id, collaborator_id, contribution_details) VALUES (?, ?, ?)', [$id, user_id(), mb_substr(post('details'), 0, 2000)]);
        flash('Your request was sent to the researcher.');
    } elseif ($action === 'invest' && $can_invest && is_numeric(post('amount')) && post('amount') >= 1 && post('amount') <= 100000000) {
        $conn->begin_transaction();
        query('INSERT INTO investments (project_id, investor_id, amount) VALUES (?, ?, ?)', [$id, user_id(), post('amount')]);
        query('UPDATE projects SET funds_raised = funds_raised + ? WHERE id = ?', [post('amount'), $id]);
        $conn->commit();
        flash('Thank you! Your pledge was recorded. Message the researcher to arrange the payment.');
    } elseif ($action === 'review' && $can_review && in_array(post('rating'), ['1', '2', '3', '4', '5'], true) && post('comment') !== '') {
        query('INSERT INTO reviews (project_id, user_id, rating, comment) VALUES (?, ?, ?, ?)', [$id, user_id(), post('rating'), mb_substr(post('comment'), 0, 2000)]);
        flash('Thank you for your review!');
    } else {
        flash('That did not work. Please check the form and try again.', 'error');
    }
    redirect($self);
}

$reviews = query('SELECT r.*, COALESCE(u.full_name, u.username) AS reviewer_name FROM reviews r JOIN users u ON u.id = r.user_id WHERE r.project_id = ? ORDER BY r.id DESC', [$id]);
$team = query("SELECT u.id, COALESCE(u.full_name, u.username) AS name FROM collaborations c JOIN users u ON u.id = c.collaborator_id WHERE c.project_id = ? AND c.status = 'approved'", [$id]);
$percent = $project['funding_goal'] > 0 ? min(100, round($project['funds_raised'] / $project['funding_goal'] * 100)) : 0;
public_start($project['title']);
?>
<main class="container section">
    <?php show_flash(); ?>
    <span class="badge"><?= h($project['category'] ?: 'General') ?></span>
    <span class="badge status-<?= $project['status'] ?>"><?= PROJECT_STATUSES[$project['status']] ?></span>
    <h1><?= h($project['title']) ?></h1>
    <p>by <a href="profile.php?id=<?= $project['researcher_id'] ?>"><?= h($project['researcher_name']) ?></a><?= $project['institution'] ? ' at ' . h($project['institution']) : '' ?></p>
    <p class="project-description"><?= nl2br(h($project['description'])) ?></p>
    <p><strong><?= money($project['funds_raised']) ?></strong> pledged of <?= money($project['funding_goal']) ?> (<?= $percent ?>%)</p>
    <progress value="<?= $percent ?>" max="100"><?= $percent ?>%</progress>
    <?php if ($team): ?>
        <p><strong>Team:</strong>
            <?= implode(', ', array_map(fn($member) => '<a href="profile.php?id=' . $member['id'] . '">' . h($member['name']) . '</a>', $team)) ?></p>
    <?php endif; ?>

    <?php if ($is_owner): ?>
        <p><a href="manage_project.php?id=<?= $id ?>" class="btn btn-primary">Manage Project</a></p>
    <?php elseif (user_id()): ?>
        <p><a href="messages.php?folder=compose&amp;to=<?= urlencode($project['username']) ?>" class="btn btn-secondary">Message the Researcher</a></p>
    <?php else: ?>
        <p><a href="login.html">Log in</a> to collaborate on this project or fund it.</p>
    <?php endif; ?>

    <?php if ($request): ?>
        <p class="notice">Your request to join this project is <strong><?= $request ?></strong>.</p>
    <?php elseif ($can_join): ?>
        <h2>Request to Collaborate</h2>
        <form method="post" class="form-container">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="join">
            <div class="input-group"><label for="details">How can you help this project?</label><textarea id="details" name="details" rows="4" maxlength="2000" required></textarea></div>
            <button class="btn btn-primary">Send Request</button>
        </form>
    <?php elseif ($can_invest): ?>
        <h2>Invest in this Project</h2>
        <form method="post" class="form-container">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="invest">
            <div class="input-group"><label for="amount">Amount ($)</label><input type="number" id="amount" name="amount" min="1" max="100000000" step="0.01" required></div>
            <p>This records a pledge. No money is taken on this website.</p>
            <button class="btn btn-primary">Pledge</button>
        </form>
    <?php endif; ?>
</main>
<section class="container section">
    <h2>Reviews</h2>
    <?= review_list($reviews) ?>
    <?php if ($can_review): ?>
        <h3>Write a Review</h3>
        <?= review_form() ?>
    <?php endif; ?>
</section>
<?php public_end();
