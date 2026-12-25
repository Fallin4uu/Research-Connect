<?php
require 'includes/app.php';
$projects = find_projects(['status' => 'completed'], 50)[0];
page_start('Finished projects');
page_head('Finished projects', 'They found the people, did the work and got reviewed for it.');
?>
<div class="band"><div class="in stack-l">
<?php foreach ($projects as $p): $reviews = query('SELECT r.*, COALESCE(u.full_name, u.username) AS reviewer_name FROM reviews r JOIN users u ON u.id = r.user_id WHERE r.project_id = ? ORDER BY r.id DESC LIMIT 2', [$p['id']]); ?>
<section class="split done"><div class="stack-y"><?= dot($p) ?><h2><a href="project_details.php?id=<?= $p['id'] ?>"><?= h($p['title']) ?></a></h2><p class="lead"><?= h(shorten($p['description'], 260)) ?></p><p class="mute"><?= h($p['researcher_name']) ?>, <?= money($p['funds_raised']) ?> pledged</p></div><div class="stack-y"><?= review_list($reviews) ?></div></section>
<?php endforeach; ?>
<?php if (!$projects): ?><div class="empty"><h3>Not yet</h3><p>Projects appear here when their researcher marks them as completed.</p><a class="btn" href="projects.php">See running projects</a></div><?php endif; ?>
</div></div>
<?php page_end();
