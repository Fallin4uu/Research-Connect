<?php
require 'includes/app.php';
require_login('researcher');

$projects = query('SELECT * FROM projects WHERE researcher_id = ? ORDER BY created_at DESC, id DESC', [user_id()]);
$waiting = query("SELECT c.*, p.title, u.username, u.full_name, u.user_type, u.profile_picture_url FROM collaborations c JOIN projects p ON p.id = c.project_id JOIN users u ON u.id = c.collaborator_id WHERE p.researcher_id = ? AND c.status = 'pending' ORDER BY c.id", [user_id()]);
$team = value("SELECT COUNT(DISTINCT c.collaborator_id) FROM collaborations c JOIN projects p ON p.id = c.project_id WHERE p.researcher_id = ? AND c.status = 'approved'", [user_id()]);
page_start('Dashboard');
page_head('Your projects', '', '<div class="row"><a class="btn light" href="manage_project.php">' . icon('plus') . 'New project</a></div>');
?>
<div class="band tight"><div class="in stack-l">
<ul class="nums"><li><b><?= count($projects) ?></b><span><?= plural(count($projects), 'project', 'projects') ?></span></li><li><b><?= money(array_sum(array_column($projects, 'funds_raised'))) ?></b><span>pledged to you</span></li><li><b><?= $team ?></b><span><?= plural((int) $team, 'person on your teams', 'people on your teams') ?></span></li></ul>
<?php if ($waiting): ?><section><h2 class="mid">Waiting for your answer</h2><ul class="items"><?php foreach ($waiting as $r): ?><li><div class="with"><?= face($r) ?><div><h3><a href="profile.php?id=<?= $r['collaborator_id'] ?>"><?= h($r['full_name'] ?: $r['username']) ?></a></h3><p class="mute">for <?= h($r['title']) ?></p><p class="quote"><?= nl2br(h($r['contribution_details'])) ?></p></div></div><form class="row" action="manage_project.php?id=<?= $r['project_id'] ?>" method="post"><?= csrf_field() ?><input type="hidden" name="request_id" value="<?= $r['id'] ?>"><button class="btn act sm" name="action" value="approved">Accept</button><button class="btn line sm" name="action" value="rejected">Decline</button></form></li><?php endforeach; ?></ul></section><?php endif; ?>
<section><?php if ($projects): ?><h2 class="mid">All projects</h2><?= project_rows($projects, fn($p) => status_tag($p['status']) . '<a class="btn line sm" href="manage_project.php?id=' . $p['id'] . '">Manage</a>') ?>
<?php else: ?><div class="empty"><h3>Post your first project</h3><p>Say what you want to find out, what you need and who should join. It is public as soon as you save it.</p><a class="btn act" href="manage_project.php">New project</a></div><?php endif; ?></section>
</div></div>
<?php page_end();
