<?php
require 'includes/app.php';

// Every filter is optional
$where = ['1 = 1'];
$params = [];
if (get('q') !== '') {
    $where[] = '(p.title LIKE ? OR p.description LIKE ?)';
    array_push($params, '%' . get('q') . '%', '%' . get('q') . '%');
}
if (get('institution') !== '') {
    $where[] = 'u.institution LIKE ?';
    $params[] = '%' . get('institution') . '%';
}
foreach (['category', 'status'] as $field) {
    if (get($field) !== '') {
        $where[] = "p.$field = ?";
        $params[] = get($field);
    }
}
$projects = query(
    'SELECT p.*, COALESCE(u.full_name, u.username) AS researcher_name FROM projects p JOIN users u ON u.id = p.researcher_id
     WHERE ' . implode(' AND ', $where) . ' ORDER BY p.created_at DESC, p.id DESC LIMIT 100',
    $params
);
public_start('Discover Projects');
?>
<main class="section">
    <div class="container">
        <h1 class="section-title">Discover Research Projects</h1>
        <div class="discover-layout">
            <form class="filter-sidebar" method="get">
                <h4>Filters</h4>
                <div class="input-group">
                    <label for="q">Keyword</label>
                    <input type="text" id="q" name="q" placeholder="e.g., AI, Nanotech..." value="<?= h(get('q')) ?>">
                </div>
                <div class="input-group">
                    <label for="category">Category</label>
                    <select id="category" name="category"><?= options(['' => 'All'] + array_combine(CATEGORIES, CATEGORIES), get('category')) ?></select>
                </div>
                <div class="input-group">
                    <label for="status">Funding Status</label>
                    <select id="status" name="status"><?= options(['' => 'All'] + PROJECT_STATUSES, get('status')) ?></select>
                </div>
                <div class="input-group">
                    <label for="institution">Institution</label>
                    <input type="text" id="institution" name="institution" value="<?= h(get('institution')) ?>">
                </div>
                <button class="btn btn-primary full-width">Apply Filters</button>
            </form>
            <div>
                <?php if (!$projects): ?>
                    <p>No projects found matching your criteria.</p>
                <?php endif; ?>
                <div class="project-grid">
                    <?php foreach ($projects as $project): ?>
                        <article class="project-card">
                            <div class="project-card-content">
                                <span class="badge"><?= h($project['category'] ?: 'General') ?></span>
                                <h3><?= h($project['title']) ?></h3>
                                <p><?= h(shorten($project['description'])) ?></p>
                                <small>Researcher: <?= h($project['researcher_name']) ?></small>
                            </div>
                            <div class="project-card-footer">
                                <a href="project_details.php?id=<?= $project['id'] ?>" class="btn btn-secondary small-btn">View Details</a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</main>
<?php public_end();
