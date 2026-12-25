<?php
require 'includes/app.php';
require_login('investor');

$funded = query('SELECT p.*, x.mine FROM (SELECT project_id, SUM(amount) AS mine, MAX(id) AS latest FROM investments WHERE investor_id = ? GROUP BY project_id) x JOIN projects p ON p.id = x.project_id ORDER BY x.latest DESC', [user_id()]);
$news = query('SELECT DISTINCT n.id, n.body, n.created_at, p.id AS project_id, p.title, p.category FROM project_updates n JOIN projects p ON p.id = n.project_id JOIN investments i ON i.project_id = p.id AND i.investor_id = ? ORDER BY n.created_at DESC LIMIT 4', [user_id()]);
$saved = query('SELECT p.*, COALESCE(u.full_name, u.username) AS researcher_name FROM saved_projects s JOIN projects p ON p.id = s.project_id AND p.is_hidden = 0 JOIN users u ON u.id = p.researcher_id WHERE s.user_id = ? ORDER BY s.saved_at DESC', [user_id()]);
page_start('Dashboard');
page_head('Your pledges', '', '<div class="row"><a class="btn light" href="projects.php?status=seeking_funding&amp;sort=soon">Find a project</a></div>');
?>
<div class="band tight"><div class="in stack-l">
<ul class="nums"><li><b><?= money(array_sum(array_column($funded, 'mine'))) ?></b><span>pledged by you</span></li><li><b><?= count($funded) ?></b><span><?= plural(count($funded), 'project you support', 'projects you support') ?></span></li><li><b><?= count(array_filter($funded, fn($p) => $p['status'] === 'completed')) ?></b><span>of them finished</span></li></ul>
<section><h2 class="mid">Projects you support</h2><?php if ($funded): ?><?= project_rows($funded, fn($p) => status_tag($p['status']) . '<span class="tag">You: ' . money($p['mine']) . '</span>') ?><?php else: ?><div class="empty"><h3>No pledges yet</h3><p>A pledge says you want to help pay for a project. No money is taken here.</p><a class="btn act" href="projects.php?status=seeking_funding">See open projects</a></div><?php endif; ?></section>
<?php if ($news): ?><section><h2 class="mid">What they are doing with it</h2><div class="news"><?php foreach ($news as $n): ?><a href="project_details.php?id=<?= $n['project_id'] ?>#updates" style="--c:<?= colour($n) ?>"><p><?= h(shorten($n['body'], 160)) ?></p><small><b><?= h($n['title']) ?></b>, <?= date('j F', strtotime($n['created_at'])) ?></small></a><?php endforeach; ?></div></section><?php endif; ?>
<?php if ($saved): ?><section><h2 class="mid">Saved</h2><div class="works"><?= implode('', array_map('project_card', $saved)) ?></div></section><?php endif; ?>
</div></div>
<?php page_end();
