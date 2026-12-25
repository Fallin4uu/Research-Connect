<?php
// Members only: profiles are not shown to people who are not logged in
require 'includes/app.php';
require_login();

$roles = ['researcher' => 'Researchers', 'collaborator' => 'Collaborators', 'investor' => 'Investors'];
$role = isset($roles[get('role')]) ? get('role') : '';
$people = query("SELECT id, username, full_name, user_type, headline, institution, areas_of_interest, profile_picture_url FROM users
    WHERE is_active = 1 AND user_type <> 'admin' AND (? = '' OR user_type = ?) AND CONCAT_WS(' ', full_name, headline, institution, areas_of_interest) LIKE ? ORDER BY full_name LIMIT 200", [$role, $role, '%' . get('q') . '%']);
page_start('People');
page_head('People');
?>
<div class="band tight"><div class="in">
<form class="find" id="find" role="search"><label class="f grow">Search <input type="search" name="q" value="<?= h(get('q')) ?>" placeholder="Statistics, Dhaka, a name"></label>
<div class="pills"><label><input type="radio" name="role" value=""<?= $role ? '' : ' checked' ?>>Everybody</label><?php foreach ($roles as $key => $label): ?><label><input type="radio" name="role" value="<?= $key ?>"<?= $key === $role ? ' checked' : '' ?>><?= $label ?></label><?php endforeach; ?></div><noscript><button class="btn">Search</button></noscript></form>
<div id="results" aria-live="polite"><p class="found"><b><?= count($people) ?></b> <?= plural(count($people), 'person', 'people') ?></p>
<?php if ($people): ?><ul class="folk"><?php foreach ($people as $u): ?><li><?= face($u) ?><h3><a href="profile.php?id=<?= $u['id'] ?>"><?= h($u['full_name'] ?: $u['username']) ?></a></h3><p><?= h($u['headline'] ?: ROLES[$u['user_type']]) ?></p><p class="tags"><?php foreach (array_slice(skills($u['areas_of_interest']), 0, 3) as $skill): ?><span class="tag"><?= h($skill) ?></span><?php endforeach; ?></p></li><?php endforeach; ?></ul>
<?php else: ?><div class="empty"><h3>Nobody matches</h3><p>Try a shorter word.</p><a class="btn" href="people.php">Show everybody</a></div><?php endif; ?></div>
</div></div>
<?php page_end();
