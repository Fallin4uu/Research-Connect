<?php
require 'includes/app.php';
require_login('investor');

$funded = query('SELECT p.id, p.title, p.status, SUM(i.amount) AS amount FROM investments i JOIN projects p ON p.id = i.project_id WHERE i.investor_id = ? GROUP BY p.id, p.title, p.status ORDER BY p.title', [user_id()]);
$open = query("SELECT p.*, COALESCE(u.full_name, u.username) AS researcher_name FROM projects p JOIN users u ON u.id = p.researcher_id WHERE p.status = 'seeking_funding' ORDER BY p.created_at DESC, p.id DESC LIMIT 50");
dashboard_start("Welcome, {$_SESSION['username']}!", 'Discover and fund the next wave of innovation.');
?>
<section class="stat-cards">
    <div class="stat-card"><h3>Total Pledged</h3><p class="stat-number"><?= money(array_sum(array_column($funded, 'amount'))) ?></p></div>
    <div class="stat-card"><h3>Projects Funded</h3><p class="stat-number"><?= count($funded) ?></p></div>
    <div class="stat-card"><h3>Open Opportunities</h3><p class="stat-number"><?= count($open) ?></p></div>
</section>
<section>
    <h2>My Investments</h2>
    <?php if (!$funded): ?><p>You have not funded a project yet.</p><?php endif; ?>
    <ul class="plain-list">
        <?php foreach ($funded as $project): ?>
            <li><a href="project_details.php?id=<?= $project['id'] ?>"><?= h($project['title']) ?></a>: <?= money($project['amount']) ?> <span class="badge status-<?= $project['status'] ?>"><?= PROJECT_STATUSES[$project['status']] ?></span></li>
        <?php endforeach; ?>
    </ul>
</section>
<section>
    <h2>Investment Opportunities</h2>
    <?php if (!$open): ?>
        <p>No projects available right now.</p>
    <?php else: ?>
        <div class="data-table-container">
            <table class="data-table">
                <thead><tr><th>Project Title</th><th>Researcher</th><th>Category</th><th>Pledged / Goal</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($open as $project): ?>
                        <tr>
                            <td><?= h($project['title']) ?></td>
                            <td><?= h($project['researcher_name']) ?></td>
                            <td><span class="badge"><?= h($project['category'] ?: 'General') ?></span></td>
                            <td><?= money($project['funds_raised']) ?> / <?= money($project['funding_goal']) ?></td>
                            <td><a class="btn btn-secondary small-btn" href="project_details.php?id=<?= $project['id'] ?>">View &amp; Invest</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php dashboard_end();
