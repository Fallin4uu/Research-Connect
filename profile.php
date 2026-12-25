<?php
require 'includes/app.php';
require_login();

$id = (int) get('id') ?: user_id();
$self = "profile.php?id=$id";
$user = query('SELECT id, username, user_type, full_name, institution, bio, profile_picture_url, linkedin_url, areas_of_interest, headline, created_at FROM users WHERE id = ? AND is_active = 1', [$id])[0] ?? null;
if (!$user) {
    flash('That person was not found.', 'error');
    redirect('people.php');
}

// People can review the researchers and collaborators they have worked with, once each
$can_review = in_array($user['user_type'], ['researcher', 'collaborator'], true) && worked_together(user_id(), $id)
    && !query('SELECT id FROM user_reviews WHERE reviewer_id = ? AND user_id = ?', [user_id(), $id]);
if (form_sent($self)) {
    if (!$can_review || !in_array(post('rating'), ['1', '2', '3', '4', '5'], true) || post('comment') === '') {
        fail($self, 'That review could not be saved.');
    }
    query('INSERT INTO user_reviews (reviewer_id, user_id, rating, comment) VALUES (?, ?, ?, ?)', [user_id(), $id, post('rating'), mb_substr(post('comment'), 0, 2000)]);
    flash('Thank you for your review!');
    redirect($self);
}

$name = $user['full_name'] ?: $user['username'];
$reviews = query('SELECT r.*, COALESCE(u.full_name, u.username) AS reviewer_name FROM user_reviews r JOIN users u ON u.id = r.reviewer_id WHERE r.user_id = ? ORDER BY r.id DESC', [$id]);
$projects = query("SELECT p.*, COALESCE(u.full_name, u.username) AS researcher_name FROM projects p JOIN users u ON u.id = p.researcher_id
    WHERE p.is_hidden = 0 AND (p.researcher_id = ? OR p.id IN (SELECT project_id FROM collaborations WHERE collaborator_id = ? AND status = 'approved')) ORDER BY p.created_at DESC", [$id, $id]);
page_start($name);
?>
<header class="head person"><div class="in"><?= face($user) ?><div><h1><?= h($name) ?></h1><p class="lead"><?= h(implode(', ', array_filter([$user['headline'] ?: ROLES[$user['user_type']], $user['institution']]))) ?></p>
<div class="row"><?php if ($id === user_id()): ?><a class="btn light" href="settings.php">Edit profile</a><?php else: ?><a class="btn light" href="messages.php?folder=compose&amp;to=<?= urlencode($user['username']) ?>">Send a message</a><?php endif; ?><?php if (preg_match('~^https?://~i', (string) $user['linkedin_url'])): ?><a class="btn line" href="<?= h($user['linkedin_url']) ?>" target="_blank" rel="noopener noreferrer">LinkedIn</a><?php endif; ?></div></div></div></header>
<div class="band tight"><div class="in stack-l">
<section class="split"><div><h2 class="mid">About</h2><p class="lead"><?= $user['bio'] ? nl2br(h($user['bio'])) : 'Nothing written yet.' ?></p></div>
<div><h2 class="mid">Skills and interests</h2><?php if (skills($user['areas_of_interest'])): ?><div class="tags big"><?php foreach (skills($user['areas_of_interest']) as $skill): ?><a class="tag" href="people.php?q=<?= urlencode($skill) ?>"><?= h($skill) ?></a><?php endforeach; ?></div><?php else: ?><p class="mute">None listed.</p><?php endif; ?></div></section>
<?php if ($projects): ?><section><h2 class="mid">Projects</h2><div class="works"><?= implode('', array_map('project_card', $projects)) ?></div></section><?php endif; ?>
<?php if (in_array($user['user_type'], ['researcher', 'collaborator'], true)): ?><section><h2 class="mid">What teammates say</h2><div class="stack-y"><?= review_list($reviews) ?><?php if ($can_review): ?><?= review_form() ?><?php endif; ?></div></section><?php endif; ?>
</div></div>
<?php page_end();
