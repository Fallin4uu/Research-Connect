<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'investor') {
    header("Location: login.html");
    exit();
}
$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Investor Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="dashboard-container">
        <aside class="sidebar">
            <h2 class="sidebar-logo">ResearchConnect</h2>
            <nav class="sidebar-nav">
                <a href="investor_dashboard.php" class="active"><i class="icon-dashboard"></i> Dashboard</a>
                <a href="messages.php"><i class="icon-messages"></i> Messages</a>
                <a href="profile.php"><i class="icon-profile"></i> Profile</a>
                <a href="settings.php"><i class="icon-settings"></i> Settings</a>
                <a href="api/logout.php"><i class="icon-logout"></i> Logout</a>
            </nav>
        </aside>
        <main class="main-content">
            <header class="dashboard-header">
                <h1>Welcome, <?php echo htmlspecialchars($username); ?>!</h1>
                <p>Discover and fund the next wave of innovation.</p>
            </header>
            
            <section class="stat-cards">
                <div class="stat-card">
                    <h3>Total Invested</h3>
                    <p class="stat-number">$150,000</p>
                </div>
                <div class="stat-card">
                    <h3>Projects Funded</h3>
                    <p class="stat-number">8</p>
                </div>
                 <div class="stat-card">
                    <h3>Avg. ROI</h3>
                    <p class="stat-number">12%</p> <!-- Dummy data -->
                </div>
            </section>
            
            <section class="data-table-section">
                <h2>Investment Opportunities</h2>
                <div class="data-table-container" id="projects-list">
                    <!-- Projects will be dynamically loaded here -->
                    <p>Loading projects...</p>
                </div>
            </section>
        </main>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            fetch('http://localhost:3000/api/projects')
                .then(response => response.json())
                .then(data => {
                    const container = document.getElementById('projects-list');
                    if(data.length === 0) {
                        container.innerHTML = '<p>No projects available right now.</p>';
                        return;
                    }
                    let table = '<table class="data-table"><thead><tr><th>Project Title</th><th>Researcher</th><th>Category</th><th>Funding Goal</th><th>Action</th></tr></thead><tbody>';
                    data.forEach(p => {
                        table += `
                            <tr>
                                <td>${p.title}</td>
                                <td>${p.researcher_name || 'N/A'}</td>
                                <td><span class="badge ${p.category.toLowerCase()}">${p.category}</span></td>
                                <td>$${Number(p.funding_goal).toLocaleString()}</td>
                                <td><button class="btn btn-secondary btn-sm">View & Invest</button></td>
                            </tr>
                        `;
                    });
                    table += '</tbody></table>';
                    container.innerHTML = table;
                })
                .catch(error => {
                    console.error('Error fetching projects:', error);
                    document.getElementById('projects-list').innerHTML = '<p>Could not load projects. Is the API server running?</p>';
                });
        });
    </script>
</body>
</html>
