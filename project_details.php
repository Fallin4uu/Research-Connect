<?php
require 'includes/app.php';

$id = (int) get('id');
$self = "project_details.php?id=$id";
$project = query('SELECT p.*, COALESCE(u.full_name, u.username) AS researcher_name, u.username, u.institution, u.is_active FROM projects p JOIN users u ON u.id = p.researcher_id WHERE p.id = ?', [$id])[0] ?? null;
$is_owner = $project && (int) $project['researcher_id'] === user_id();
if (!$project || (($project['is_hidden'] || !$project['is_active']) && !$is_owner && user_type() !== 'admin')) {
    http_response_code(404);
    page_start('Project not found');
    page_head('This project is not here', 'It may have been removed by its owner.', '<div class="row"><a class="btn light" href="projects.php">See all projects</a></div>');
    page_end();
    exit;
}

$request = user_type() === 'collaborator' ? (value('SELECT status FROM collaborations WHERE project_id = ? AND collaborator_id = ?', [$id, user_id()])) : null;
$can_join = user_type() === 'collaborator' && !$request && $project['status'] !== 'completed';
$can_invest = user_type() === 'investor' && is_open($project);
$my_pledge = user_type() === 'investor' ? (float) value('SELECT COALESCE(SUM(amount), 0) FROM investments WHERE project_id = ? AND investor_id = ?', [$id, user_id()]) : 0.0;
$can_review = user_id() && !$is_owner && user_type() !== 'admin' && $project['status'] === 'completed'
    && !query('SELECT id FROM reviews WHERE project_id = ? AND user_id = ?', [$id, user_id()]);

if (form_sent($self)) {
    require_login();
    $action = post('action');
    $owner = (int) $project['researcher_id'];
    if ($action === 'join' && $can_join) {
        if (post('details') === '') {
            fail($self, 'Please write how you can help.');
        }
        $text = mb_substr(post('details'), 0, 2000);
        query('INSERT IGNORE INTO collaborations (project_id, collaborator_id, contribution_details) VALUES (?, ?, ?)', [$id, user_id(), $text]);
        send_message(user_id(), $owner, "Request to join: {$project['title']}", $text);
        flash('Your request was sent to the researcher.');
    } elseif ($action === 'leave' && in_array($request, ['pending', 'approved'], true)) {
        query('DELETE FROM collaborations WHERE project_id = ? AND collaborator_id = ?', [$id, user_id()]);
        flash($request === 'pending' ? 'Your request was taken back.' : 'You left the team.');
    } elseif ($action === 'invest' && $can_invest) {
        $amount = post('amount');
        if (!is_numeric($amount) || $amount < 1 || $amount > 100000000) {
            fail($self, 'Please enter an amount of at least $1.');
        }
        $conn->begin_transaction();
        query('INSERT INTO investments (project_id, investor_id, amount) VALUES (?, ?, ?)', [$id, user_id(), $amount]);
        query('UPDATE projects SET funds_raised = funds_raised + ? WHERE id = ?', [$amount, $id]);
        send_message(user_id(), $owner, "Pledge for: {$project['title']}", 'I pledged ' . money($amount) . '. Please write to me to arrange the payment.');
        $conn->commit();
        flash('Thank you! Your pledge was recorded. The researcher will write to you about the payment.');
    } elseif ($action === 'withdraw' && $my_pledge > 0 && $project['status'] === 'seeking_funding') {
        $conn->begin_transaction();
        query('DELETE FROM investments WHERE project_id = ? AND investor_id = ?', [$id, user_id()]);
        query('UPDATE projects SET funds_raised = GREATEST(0, funds_raised - ?) WHERE id = ?', [$my_pledge, $id]);
        send_message(user_id(), $owner, "Pledge withdrawn: {$project['title']}", 'I withdrew my pledge of ' . money($my_pledge) . '.');
        $conn->commit();
        flash('Your pledge was withdrawn.');
    } elseif ($action === 'review' && $can_review && in_array(post('rating'), ['1', '2', '3', '4', '5'], true) && post('comment') !== '') {
        query('INSERT INTO reviews (project_id, user_id, rating, comment) VALUES (?, ?, ?, ?)', [$id, user_id(), post('rating'), mb_substr(post('comment'), 0, 2000)]);
        flash('Thank you for your review!');
    } else {
        fail($self, 'That did not work. Please check the form and try again.');
    }
    redirect($self);
}

$reviews = query('SELECT r.*, COALESCE(u.full_name, u.username) AS reviewer_name FROM reviews r JOIN users u ON u.id = r.user_id WHERE r.project_id = ? ORDER BY r.id DESC', [$id]);
$updates = query('SELECT * FROM project_updates WHERE project_id = ? ORDER BY created_at DESC, id DESC', [$id]);
$team = query("SELECT u.id, u.username, u.full_name, u.user_type, u.profile_picture_url, u.headline FROM users u WHERE u.id = ? UNION ALL
    SELECT u.id, u.username, u.full_name, u.user_type, u.profile_picture_url, u.headline FROM collaborations c JOIN users u ON u.id = c.collaborator_id WHERE c.project_id = ? AND c.status = 'approved' AND u.is_active = 1", [$project['researcher_id'], $id]);
$backers = (int) value('SELECT COUNT(DISTINCT investor_id) FROM investments WHERE project_id = ?', [$id]);
$needs = $project['status'] === 'completed' ? [] : skills($project['skills_needed']);
page_start($project['title'], shorten(preg_replace('/\s+/', ' ', $project['description']), 150));
?>
<header class="head project" style="--field:<?= colour($project) ?>;--on-field:var(--ink)"><div class="in"><h1><?= h($project['title']) ?></h1>
<p class="lead">by <?= user_id() ? '<a href="profile.php?id=' . $project['researcher_id'] . '">' . h($project['researcher_name']) . '</a>' : h($project['researcher_name']) ?><?= $project['institution'] ? ', ' . h($project['institution']) : '' ?></p>
<div class="row"><a class="tag" href="projects.php?category=<?= urlencode((string) $project['category']) ?>"><?= h($project['category'] ?: 'Other') ?></a><span class="tag"><?= PROJECT_STATUSES[$project['status']] ?></span><?php if ($project['is_hidden']): ?><span class="tag off">Hidden by an admin</span><?php endif; ?></div></div></header>
<div class="band tight"><div class="in aside">
<div class="stack-l">
<section class="text story"><p><?= implode('</p><p>', array_map(fn($t) => nl2br(h($t)), preg_split('/\R{2,}/', trim($project['description'])))) ?></p></section>
<?php if ($needs): ?><section><h2 class="mid">Looking for</h2><div class="tags big"><?php foreach ($needs as $skill): ?><a class="tag" href="projects.php?q=<?= urlencode($skill) ?>"><?= h($skill) ?></a><?php endforeach; ?></div></section><?php endif; ?>
<section id="updates"><h2 class="mid">Updates</h2><?php if ($updates): ?><ol class="steps" style="--c:<?= colour($project) ?>"><?php foreach ($updates as $n): ?><li><time datetime="<?= date('Y-m-d', strtotime($n['created_at'])) ?>"><?= date('j F Y', strtotime($n['created_at'])) ?></time><p><?= nl2br(h($n['body'])) ?></p></li><?php endforeach; ?></ol><?php else: ?><p class="mute">No updates yet.</p><?php endif; ?></section>
<section><h2 class="mid">Team</h2><ul class="crew"><?php foreach ($team as $i => $m): ?><li><?= face($m) ?><div><b><?= user_id() ? '<a href="profile.php?id=' . $m['id'] . '">' . h($m['full_name'] ?: $m['username']) . '</a>' : h($m['full_name'] ?: $m['username']) ?></b><p class="mute"><?= h($m['headline'] ?: ($i ? 'Collaborator' : 'Researcher')) ?></p></div></li><?php endforeach; ?></ul></section>
<?php if ($project['status'] === 'completed'): ?><section><h2 class="mid">Reviews</h2><div class="stack-y"><?= review_list($reviews) ?><?php if ($can_review): ?><?= review_form() ?><?php endif; ?></div></section><?php endif; ?>
</div>
<aside class="panel fund" data-raised="<?= (float) $project['funds_raised'] ?>" data-goal="<?= (float) $project['funding_goal'] ?>">
<div class="between"><?= dot($project) ?><?= $is_owner ? '' : save_button($project) ?></div>
<p class="sum"><b><?= money($project['funds_raised']) ?></b> of <?= money($project['funding_goal']) ?> pledged</p>
<p class="mute"><?= implode('. ', array_filter([$backers ? $backers . plural($backers, ' funder', ' funders') : 'No funders yet', days_left($project)])) ?></p>
<?php if ($is_owner): ?><a class="btn act wide" href="manage_project.php?id=<?= $id ?>">Manage project</a>
<?php elseif (!user_id()): ?><p>Join the team or pledge money after you log in.</p><a class="btn act wide" href="login.php?next=<?= urlencode($self) ?>">Log in</a><a class="btn line wide" href="registration.php">Create an account</a>
<?php else: ?>
<?php if ($can_invest): ?><form class="form" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="invest"><label class="f">Your pledge in dollars <input type="number" name="amount" min="1" max="100000000" step="1" inputmode="numeric" value="<?= h(old('amount')) ?>" required></label><div class="tags quick"><?php foreach ([100, 500, 2000] as $n): ?><button type="button" class="tag" data-amount="<?= $n ?>"><?= money($n) ?></button><?php endforeach; ?></div><button class="btn act wide">Pledge</button><small class="mute">No money is taken here. You and the researcher arrange the payment.</small></form><?php endif; ?>
<?php if ($my_pledge > 0): ?><p>You pledged <b><?= money($my_pledge) ?></b>.</p><?php if ($project['status'] === 'seeking_funding'): ?><form method="post"><?= csrf_field() ?><button class="btn no sm" name="action" value="withdraw" data-confirm="Your whole pledge to this project is removed and the researcher is told.">Withdraw pledge</button></form><?php endif; ?><?php endif; ?>
<?php if ($can_join): ?><form class="form" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="join"><label class="f">How can you help? <textarea name="details" rows="4" maxlength="2000" required><?= h(old('details')) ?></textarea></label><button class="btn act wide">Ask to join</button></form>
<?php elseif ($request): ?><div class="row">Your request: <?= status_tag($request) ?></div><?php if ($request !== 'rejected'): ?><form method="post"><?= csrf_field() ?><button class="btn no sm" name="action" value="leave" data-confirm="<?= $request === 'pending' ? 'Your request is taken back.' : 'You will no longer be on the team.' ?>"><?= $request === 'pending' ? 'Take back request' : 'Leave the team' ?></button></form><?php endif; ?><?php endif; ?>
<a class="btn line wide" href="messages.php?folder=compose&amp;to=<?= urlencode($project['username']) ?>&amp;subject=<?= urlencode($project['title']) ?>">Write to the researcher</a>
<?php endif; ?>
</aside>
</div></div>
<?php page_end();
