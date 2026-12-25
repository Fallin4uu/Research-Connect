<?php
require 'includes/app.php';
require_login('researcher');

$projects = query(
    "SELECT p.*, (SELECT COUNT(*) FROM collaborations WHERE project_id = p.id AND status = 'pending') AS pending
     FROM projects p WHERE p.researcher_id = ? ORDER BY p.created_at DESC, p.id DESC",
    [user_id()]
);
$collaborators = query("SELECT COUNT(DISTINCT c.collaborator_id) AS n FROM collaborations c JOIN projects p ON p.id = c.project_id WHERE p.researcher_id = ? AND c.status = 'approved'", [user_id()])[0]['n'];
dashboard_start("Welcome, {$_SESSION['username']}!", 'Manage your research projects and funding proposals here.');
?>
<section class="stat-cards">
    <div class="stat-card"><h3>Total Projects</h3><p class="stat-number"><?= count($projects) ?></p></div>
    <div class="stat-card"><h3>Total Funding Pledged</h3><p class="stat-number"><?= money(array_sum(array_column($projects, 'funds_raised'))) ?></p></div>
    <div class="stat-card"><h3>Collaborators</h3><p class="stat-number"><?= $collaborators ?></p></div>
</section>
<section>
    <div class="table-header"><h2>My Projects</h2><a class="btn btn-primary" href="manage_project.php">Add New Project</a></div>
    <?php if (!$projects): ?>
        <p>You have not created any projects yet.</p>
    <?php else: ?>
        <div class="data-table-container">
            <table class="data-table">
                <thead><tr><th>Title</th><th>Status</th><th>Funding Progress</th><th>Requests</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($projects as $project): ?>
                        <tr>
                            <td><a href="project_details.php?id=<?= $project['id'] ?>"><?= h($project['title']) ?></a></td>
                            <td><span class="badge status-<?= $project['status'] ?>"><?= PROJECT_STATUSES[$project['status']] ?></span></td>
                            <td><?= money($project['funds_raised']) ?> / <?= money($project['funding_goal']) ?> (<?= $project['funding_goal'] > 0 ? round($project['funds_raised'] / $project['funding_goal'] * 100) : 0 ?>%)</td>
                            <td><?= $project['pending'] ? "{$project['pending']} waiting" : 'None' ?></td>
                            <td><a class="btn btn-secondary small-btn" href="manage_project.php?id=<?= $project['id'] ?>">Manage</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php dashboard_end();
