<?php
require 'includes/app.php';
require_login('collaborator');

$requests = query('SELECT c.status, p.id, p.title FROM collaborations c JOIN projects p ON p.id = c.project_id WHERE c.collaborator_id = ? ORDER BY c.id DESC', [user_id()]);
$count = array_count_values(array_column($requests, 'status')) + ['approved' => 0, 'pending' => 0];
$open = query(
    "SELECT p.*, COALESCE(u.full_name, u.username) AS researcher_name FROM projects p JOIN users u ON u.id = p.researcher_id
     WHERE p.status <> 'completed' AND p.id NOT IN (SELECT project_id FROM collaborations WHERE collaborator_id = ?) ORDER BY p.created_at DESC, p.id DESC LIMIT 50",
    [user_id()]
);
dashboard_start("Welcome, {$_SESSION['username']}!", 'Lend your expertise and help drive research forward.');
?>
<section class="stat-cards">
    <div class="stat-card"><h3>Active Collaborations</h3><p class="stat-number"><?= $count['approved'] ?></p></div>
    <div class="stat-card"><h3>Pending Requests</h3><p class="stat-number"><?= $count['pending'] ?></p></div>
    <div class="stat-card"><h3>Open Projects</h3><p class="stat-number"><?= count($open) ?></p></div>
</section>
<section>
    <h2>My Requests</h2>
    <?php if (!$requests): ?><p>You have not asked to join a project yet.</p><?php endif; ?>
    <ul class="plain-list">
        <?php foreach ($requests as $request): ?>
            <li><a href="project_details.php?id=<?= $request['id'] ?>"><?= h($request['title']) ?></a> <span class="badge"><?= $request['status'] ?></span></li>
        <?php endforeach; ?>
    </ul>
</section>
<section>
    <h2>Projects Seeking Collaboration</h2>
    <?php if (!$open): ?>
        <p>No projects available right now.</p>
    <?php else: ?>
        <div class="data-table-container">
            <table class="data-table">
                <thead><tr><th>Project Title</th><th>Researcher</th><th>Category</th><th>Details</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($open as $project): ?>
                        <tr>
                            <td><?= h($project['title']) ?></td>
                            <td><?= h($project['researcher_name']) ?></td>
                            <td><span class="badge"><?= h($project['category'] ?: 'General') ?></span></td>
                            <td><?= h(shorten($project['description'], 50)) ?></td>
                            <td><a class="btn btn-secondary small-btn" href="project_details.php?id=<?= $project['id'] ?>">Apply to Join</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php dashboard_end();
