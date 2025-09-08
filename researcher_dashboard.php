<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'researcher') {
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
    <title>Researcher Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Styles for the modal */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 2000;
        }

        .modal-content {
            background: #fff;
            padding: 2rem;
            border-radius: var(--border-radius);
            width: 90%;
            max-width: 600px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.3);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .close-btn {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
        }
    </style>
</head>

<body>
    <div class="dashboard-container">
        <aside class="sidebar">
            <h2 class="sidebar-logo">ResearchConnect</h2>
            <nav class="sidebar-nav">
                <a href="researcher_dashboard.php" class="active"><i class="icon-dashboard"></i> Dashboard</a>
                <a href="messages.php"><i class="icon-messages"></i> Messages</a>
                <a href="profile.php"><i class="icon-profile"></i> Profile</a>
                <a href="settings.php"><i class="icon-settings"></i> Settings</a>
                <a href="api/logout.php"><i class="icon-logout"></i> Logout</a>
            </nav>
        </aside>
        <main class="main-content">
            <header class="dashboard-header">
                <h1>Welcome, <?php echo htmlspecialchars($username); ?>!</h1>
                <p>Manage your research projects and funding proposals here.</p>
            </header>

            <section class="stat-cards">
                <!-- Stat cards can be populated dynamically later -->
                <div class="stat-card">
                    <h3>Total Projects</h3>
                    <p class="stat-number" id="total-projects">0</p>
                </div>
                <div class="stat-card">
                    <h3>Total Funding Raised</h3>
                    <p class="stat-number" id="total-funding">$0</p>
                </div>
                <div class="stat-card">
                    <h3>Collaborators</h3>
                    <p class="stat-number">0</p>
                </div>
            </section>

            <section class="data-table-section">
                <div class="table-header">
                    <h2>My Projects</h2>
                    <button class="btn btn-primary" id="add-project-btn">Add New Project</button>
                </div>
                <div class="data-table-container" id="projects-list">
                    <!-- Projects table will be dynamically loaded here -->
                </div>
            </section>
        </main>
    </div>

    <!-- Add Project Modal -->
    <div class="modal-overlay" id="add-project-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Create New Project</h2>
                <button class="close-btn" id="close-modal-btn">&times;</button>
            </div>
            <form id="add-project-form" class="form-container" style="padding: 0;">
                <div class="input-group"><label for="title">Project Title</label><input type="text" id="title"
                        name="title" required></div>
                <div class="input-group"><label for="category">Category</label><input type="text" id="category"
                        name="category" placeholder="e.g., Environment, Education" required></div>
                <div class="input-group"><label for="funding_goal">Funding Goal ($)</label><input type="number"
                        id="funding_goal" name="funding_goal" step="100" required></div>
                <div class="input-group"><label for="description">Description</label><textarea id="description"
                        name="description" rows="5" required></textarea></div>
                <button type="submit" class="btn btn-primary full-width">Create Project</button>
                <p id="project-creation-status" style="margin-top: 1rem;"></p>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const userId = <?php echo json_encode($user_id); ?>;
            const projectsListContainer = document.getElementById('projects-list');
            const modal = document.getElementById('add-project-modal');
            const addProjectBtn = document.getElementById('add-project-btn');
            const closeModalBtn = document.getElementById('close-modal-btn');
            const addProjectForm = document.getElementById('add-project-form');

            function fetchAndRenderProjects() {
                // This is a placeholder URL. In a real app, you would have a specific endpoint.
                // For now, we filter from the main projects endpoint.
                fetch(`http://localhost:3000/api/projects`)
                    .then(response => response.json())
                    .then(allProjects => {
                        // This is a client-side filter. A dedicated API endpoint would be better.
                        // Assuming researcher_id is not yet in the /api/projects response, this is a conceptual placeholder.
                        // To make this work, the `/api/projects` endpoint would need to include `researcher_id`.
                        // For now, let's assume a dedicated endpoint exists for simplicity of the frontend code.
                        // Replace with a real endpoint when available: `http://localhost:3000/api/projects/researcher/${userId}`

                        // Let's pretend a dedicated endpoint exists and returns this data structure
                        const data = allProjects; // This should be filtered data in a real app

                        if (!data || data.length === 0) {
                            projectsListContainer.innerHTML = '<p>You have not created any projects yet.</p>';
                            return;
                        }

                        // Update stat cards
                        document.getElementById('total-projects').textContent = data.length;
                        const totalFunds = data.reduce((sum, p) => sum + parseFloat(p.funds_raised || 0), 0);
                        document.getElementById('total-funding').textContent = `$${totalFunds.toLocaleString()}`;


                        let table = '<table class="data-table"><thead><tr><th>Title</th><th>Status</th><th>Funding Progress</th><th>Actions</th></tr></thead><tbody>';
                        data.forEach(p => {
                            const percentage = p.funding_goal > 0 ? ((p.funds_raised / p.funding_goal) * 100).toFixed(0) : 0;
                            table += `
                            <tr>
                                <td>${p.title}</td>
                                <td><span class="badge status-${p.status}">${p.status.replace('_', ' ')}</span></td>
                                <td>$${Number(p.funds_raised).toLocaleString()} / $${Number(p.funding_goal).toLocaleString()} (${percentage}%)</td>
                                <td><button class="btn btn-secondary btn-sm">Manage</button></td>
                            </tr>
                        `;
                        });
                        table += '</tbody></table>';
                        projectsListContainer.innerHTML = table;
                    })
                    .catch(error => {
                        console.error('Error fetching projects:', error);
                        projectsListContainer.innerHTML = '<p>Could not load your projects.</p>';
                    });
            }

            // Modal functionality
            addProjectBtn.addEventListener('click', () => modal.style.display = 'flex');
            closeModalBtn.addEventListener('click', () => modal.style.display = 'none');
            window.addEventListener('click', (e) => {
                if (e.target === modal) modal.style.display = 'none';
            });

            // Handle Add Project Form Submission
            addProjectForm.addEventListener('submit', function (e) {
                e.preventDefault();
                const statusEl = document.getElementById('project-creation-status');
                const data = {
                    researcher_id: userId,
                    title: this.elements.title.value,
                    description: this.elements.description.value,
                    category: this.elements.category.value,
                    funding_goal: this.elements.funding_goal.value
                };

                statusEl.textContent = 'Creating...';
                statusEl.style.color = '#333';

                fetch('http://localhost:3000/api/projects', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                })
                    .then(res => res.json())
                    .then(result => {
                        if (result.error) throw new Error(result.error);
                        statusEl.textContent = 'Project created successfully!';
                        statusEl.style.color = 'green';
                        this.reset();
                        setTimeout(() => {
                            modal.style.display = 'none';
                            statusEl.textContent = '';
                            fetchAndRenderProjects(); // Refresh the list
                        }, 1500);
                    })
                    .catch(err => {
                        statusEl.textContent = `Error: ${err.message}`;
                        statusEl.style.color = 'red';
                    });
            });

            // Initial load
            fetchAndRenderProjects();
        });
    </script>
</body>

</html>