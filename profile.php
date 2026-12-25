<?php
require 'includes/app.php';
require_login();

$id = (int) get('id') ?: user_id();
$self = "profile.php?id=$id";
$user = query('SELECT id, username, user_type, full_name, institution, bio, profile_picture_url, linkedin_url, areas_of_interest, headline FROM users WHERE id = ?', [$id])[0] ?? null;
if (!$user) {
    flash('That person was not found.', 'error');
    redirect('profile.php');
}

// People can review the researchers and collaborators they have worked with, once each
$can_review = in_array($user['user_type'], ['researcher', 'collaborator'], true) && worked_together(user_id(), $id)
    && !query('SELECT id FROM user_reviews WHERE reviewer_id = ? AND user_id = ?', [user_id(), $id]);
if (form_sent($self)) {
    if ($can_review && in_array(post('rating'), ['1', '2', '3', '4', '5'], true) && post('comment') !== '') {
        query('INSERT INTO user_reviews (reviewer_id, user_id, rating, comment) VALUES (?, ?, ?, ?)', [user_id(), $id, post('rating'), mb_substr(post('comment'), 0, 2000)]);
        flash('Thank you for your review!');
    } else {
        flash('That review could not be saved.', 'error');
    }
    redirect($self);
}

$reviews = query('SELECT r.*, COALESCE(u.full_name, u.username) AS reviewer_name FROM user_reviews r JOIN users u ON u.id = r.reviewer_id WHERE r.user_id = ? ORDER BY r.id DESC', [$id]);
$projects = query('SELECT id, title FROM projects WHERE researcher_id = ? ORDER BY id DESC', [$id]);
dashboard_start('Profile');
?>
<div class="profile-card">
    <div class="profile-header">
        <img src="<?= h($user['profile_picture_url']) ?>" alt="Profile picture" class="profile-pic">
        <div class="profile-header-info">
            <h2><?= h($user['full_name'] ?: $user['username']) ?></h2>
            <p><?= h($user['headline'] ?: ucfirst($user['user_type'])) ?></p>
            <p><?= h($user['institution'] ?: 'No institution listed') ?></p>
            <?php if (preg_match('~^https?://~i', (string) $user['linkedin_url'])): ?>
                <a href="<?= h($user['linkedin_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-secondary small-btn">LinkedIn</a>
            <?php endif; ?>
        </div>
        <?php if ($id === user_id()): ?>
            <a href="settings.php" class="btn btn-primary">Edit Profile</a>
        <?php else: ?>
            <a href="messages.php?folder=compose&amp;to=<?= urlencode($user['username']) ?>" class="btn btn-primary">Send Message</a>
        <?php endif; ?>
    </div>
    <h3>About</h3>
    <p><?= nl2br(h($user['bio'] ?: 'No biography provided.')) ?></p>
    <h3>Areas of Interest</h3>
    <p><?= h($user['areas_of_interest'] ?: 'No interests listed.') ?></p>
    <?php if ($projects): ?>
        <h3>Projects</h3>
        <ul class="plain-list">
            <?php foreach ($projects as $project): ?>
                <li><a href="project_details.php?id=<?= $project['id'] ?>"><?= h($project['title']) ?></a></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <?php if ($user['user_type'] !== 'investor'): ?>
        <h3>Reviews</h3>
        <?= review_list($reviews) ?>
    <?php endif; ?>
</div>
<?php if ($can_review): ?>
    <h2>Review this Person</h2>
    <?= review_form() ?>
<?php endif; ?>
<?php dashboard_end();
