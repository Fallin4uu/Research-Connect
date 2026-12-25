<?php
require 'includes/app.php';

// The map shows real projects and the people working on them
$projects = array_slice(find_projects([], 14)[0], 0, 14);
$ids = array_map('intval', array_column($projects, 'id'));
$people = [];
if ($ids) {
    $in = implode(',', $ids);
    foreach (query("SELECT u.id, u.username, u.full_name, u.user_type, m.project_id FROM (SELECT id AS project_id, researcher_id AS user_id FROM projects WHERE id IN ($in)
        UNION SELECT project_id, collaborator_id FROM collaborations WHERE status = 'approved' AND project_id IN ($in)) m JOIN users u ON u.id = m.user_id AND u.is_active = 1 ORDER BY u.id") as $row) {
        $people[$row['id']] ??= ['name' => $row['full_name'] ?: $row['username'], 'short' => strip_tags(face($row)), 'role' => $row['user_type'], 'in' => []];
        $people[$row['id']]['in'][] = (int) $row['project_id'];
    }
}
$needed = [];
foreach ($projects as $p) {
    foreach ($p['status'] === 'completed' ? [] : skills($p['skills_needed']) as $skill) {
        $needed[$skill] = ($needed[$skill] ?? 0) + 1;
    }
}
arsort($needed);
$needed = array_slice($needed, 0, 8, true);
$map = [
    'projects' => array_map(fn($p) => ['id' => (int) $p['id'], 'title' => $p['title'], 'by' => $p['researcher_name'], 'colour' => colour($p), 'goal' => (float) $p['funding_goal'],
        'percent' => percent($p), 'state' => $p['status'] === 'seeking_funding' ? money($p['funds_raised']) . ' of ' . money($p['funding_goal']) . ' pledged' : PROJECT_STATUSES[$p['status']],
        'needs' => $p['status'] === 'completed' ? [] : skills($p['skills_needed'])], $projects),
    'people' => array_values($people),
];
$soon = array_slice(array_values(array_filter(find_projects(['sort' => 'soon', 'status' => 'seeking_funding'], 12)[0], 'is_open')), 0, 6);
$updates = query('SELECT n.body, n.created_at, p.id, p.title, p.category FROM project_updates n JOIN projects p ON p.id = n.project_id AND p.is_hidden = 0 JOIN users u ON u.id = p.researcher_id AND u.is_active = 1 ORDER BY n.created_at DESC LIMIT 4');
$total = query('SELECT COALESCE(SUM(amount), 0) AS money, COUNT(DISTINCT project_id) AS projects FROM investments')[0];
page_start('Find research that needs you', 'Research projects looking for collaborators and funding. Pick a skill and see who needs it.');
?>
<section class="hero"><div class="in">
<div class="say-it">
<h1>Find research<br>that needs you</h1>
<?php if ($needed): ?>
<p class="lead" id="ask">What are you good at? The lines lead to the projects that are looking for it.</p>
<div class="pills skills" role="group" aria-labelledby="ask"><?php $first = true; foreach ($needed as $skill => $n): ?><label><input type="radio" name="skill" value="<?= h($skill) ?>"<?= $first ? ' checked' : '' ?>><?= h($skill) ?></label><?php $first = false; endforeach; ?></div>
<?php endif; ?>
<div class="row"><a class="btn act" id="found" href="projects.php">See all projects</a><a class="btn line" href="<?= user_type() === 'researcher' ? 'manage_project.php' : 'registration.php?as=researcher' ?>">Post a project</a></div>
</div>
<div class="map" data-map><svg role="group" aria-label="Map of projects and the people working on them"></svg><p class="peek" aria-live="polite"></p></div>
</div></section>
<script type="application/json" id="map-data"><?= json_encode($map, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>

<?php if ($soon): ?>
<section class="band"><div class="in"><div class="between"><h2>Closing soon</h2><a class="btn line" href="projects.php?status=seeking_funding&amp;sort=soon">All open projects</a></div>
<div class="works"><?= implode('', array_map('project_card', $soon)) ?></div></div></section>
<?php endif; ?>

<section class="ways" aria-label="How to take part">
<a href="registration.php?as=researcher"><span class="in"><b>I have a project</b><span>Find the people and the money for it.</span><?= icon('go') ?></span></a>
<a href="registration.php?as=collaborator"><span class="in"><b>I have a skill</b><span>Join a team that is missing it.</span><?= icon('go') ?></span></a>
<a href="registration.php?as=investor"><span class="in"><b>I have a budget</b><span>Pledge to work you want to see finished.</span><?= icon('go') ?></span></a>
</section>

<?php if ($updates): ?>
<section class="band"><div class="in"><div class="between"><h2>News from the field</h2><?php if ($total['money'] > 0): ?><p class="lead"><?= money($total['money']) ?> pledged to <?= $total['projects'] ?> <?= plural((int) $total['projects'], 'project', 'projects') ?> so far.</p><?php endif; ?></div>
<div class="news"><?php foreach ($updates as $n): ?><a href="project_details.php?id=<?= $n['id'] ?>#updates" style="--c:<?= colour($n) ?>"><p><?= h(shorten($n['body'], 160)) ?></p><small><b><?= h($n['title']) ?></b>, <?= date('j F', strtotime($n['created_at'])) ?></small></a><?php endforeach; ?></div></div></section>
<?php endif; ?>
<?php page_end();
