<?php
require 'includes/app.php';
require_login('collaborator');

$mine = query('SELECT p.*, c.status AS answer FROM collaborations c JOIN projects p ON p.id = c.project_id WHERE c.collaborator_id = ? ORDER BY c.id DESC', [user_id()]);
$count = array_count_values(array_column($mine, 'answer')) + ['approved' => 0, 'pending' => 0];
$skills = skills(value('SELECT areas_of_interest FROM users WHERE id = ?', [user_id()]));
$asked = array_column($mine, 'id');
$fits = array_values(array_filter(projects_for($skills, 12), fn($p) => !in_array($p['id'], $asked)));
$saved = query('SELECT p.*, COALESCE(u.full_name, u.username) AS researcher_name FROM saved_projects s JOIN projects p ON p.id = s.project_id AND p.is_hidden = 0 JOIN users u ON u.id = p.researcher_id WHERE s.user_id = ? ORDER BY s.saved_at DESC', [user_id()]);
page_start('Dashboard');
page_head('Your teams', '', '<div class="row"><a class="btn light" href="projects.php">Find a project</a></div>');
?>
<div class="band tight"><div class="in stack-l">
<ul class="nums"><li><b><?= $count['approved'] ?></b><span><?= plural($count['approved'], 'team you are on', 'teams you are on') ?></span></li><li><b><?= $count['pending'] ?></b><span><?= plural($count['pending'], 'request waiting', 'requests waiting') ?></span></li><li><b><?= count($fits) ?></b><span><?= plural(count($fits), 'project needs your skills', 'projects need your skills') ?></span></li></ul>
<section><h2 class="mid">Your requests</h2><?php if ($mine): ?><?= project_rows($mine, fn($p) => status_tag($p['answer'])) ?><?php else: ?><div class="empty"><h3>No requests yet</h3><p>Open a project and tell the researcher how you can help.</p><a class="btn act" href="projects.php">See projects</a></div><?php endif; ?></section>
<section><div class="between"><h2 class="mid">They need what you can do</h2><a class="btn line sm" href="settings.php">Edit your skills</a></div><?php if ($fits): ?><div class="works"><?= implode('', array_map('project_card', array_slice($fits, 0, 6))) ?></div><?php else: ?><p class="mute"><?= $skills ? 'Nothing new for ' . h(implode(', ', $skills)) . ' right now.' : 'Add your skills in the settings and matching projects appear here.' ?></p><?php endif; ?></section>
<?php if ($saved): ?><section><h2 class="mid">Saved</h2><div class="works"><?= implode('', array_map('project_card', $saved)) ?></div></section><?php endif; ?>
</div></div>
<?php page_end();
