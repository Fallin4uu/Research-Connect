<?php
require 'includes/app.php';

$size = 12;
$page = max(1, min(500, (int) get('page')));
[$projects, $total] = find_projects($_GET, $size, ($page - 1) * $size);
$pages = (int) ceil($total / $size);
$kept = array_filter(['q' => get('q'), 'category' => get('category'), 'status' => get('status'), 'institution' => get('institution'), 'sort' => get('sort')], 'strlen');
page_start('Projects');
page_head('Projects');
?>
<div class="band tight"><div class="in">
<form class="find" id="find" role="search">
<label class="f grow">Search <input type="search" name="q" value="<?= h(get('q')) ?>" placeholder="Rice, sensors, a name"></label>
<label class="f">Stage <select name="status"><?= options(['' => 'Any stage'] + PROJECT_STATUSES, get('status')) ?></select></label>
<label class="f">Order <select name="sort"><?= options(SORTS, get('sort') ?: 'new') ?></select></label>
<label class="f">University or company <input name="institution" value="<?= h(get('institution')) ?>"></label>
<div class="pills fields"><label><input type="radio" name="category" value=""<?= isset(CATEGORIES[get('category')]) ? '' : ' checked' ?>>All fields</label><?php foreach (CATEGORIES as $name => $colour): ?><label style="--c:<?= $colour ?>"><input type="radio" name="category" value="<?= $name ?>"<?= get('category') === $name ? ' checked' : '' ?>><i></i><?= $name ?></label><?php endforeach; ?></div>
<noscript><button class="btn">Search</button></noscript>
</form>
<div id="results" aria-live="polite">
<p class="found"><b><?= $total ?></b> <?= plural($total, 'project', 'projects') ?></p>
<?php if ($projects): ?><div class="works"><?= implode('', array_map('project_card', $projects)) ?></div>
<?php else: ?><div class="empty"><h3>No project matches</h3><p>Try another word, or look at every field.</p><a class="btn" href="projects.php">Show all projects</a></div><?php endif; ?>
<?php if ($pages > 1): ?><nav class="pages" aria-label="Pages"><?php for ($n = 1; $n <= $pages; $n++): ?><a href="projects.php?<?= h(http_build_query($kept + ['page' => $n])) ?>"<?= $n === $page ? ' aria-current="page"' : '' ?>><?= $n ?></a><?php endfor; ?></nav><?php endif; ?>
</div>
</div></div>
<?php page_end();
