<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Discover Projects - ResearchConnect</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <nav class="navbar">
        <div class="container navbar-container">
            <a href="home.html" class="logo">ResearchConnect</a>
            <ul class="nav-links">
                <li><a href="home.html" class="nav-link">Home</a></li>
                <li><a href="projects.php" class="nav-link">Discover Projects</a></li>
                <li><a href="aboutus.html" class="nav-link">About Us</a></li>
                <li><a href="contactus.html" class="nav-link">Contact</a></li>
                <li><a href="login.html" class="nav-link">Login</a></li>
                <li><a href="registration.html" class="btn btn-primary nav-btn">Register</a></li>
            </ul>
        </div>
    </nav>

    <main class="section">
        <div class="container">
            <h1 class="section-title">Discover Research Projects</h1>
            <div class="discover-layout">
                <aside class="filter-sidebar">
                    <h4>Filters</h4>
                    <div class="filter-group">
                        <label for="search-keyword">Keyword</label>
                        <input type="text" id="search-keyword" placeholder="e.g., AI, Nanotech...">
                    </div>
                    <div class="filter-group">
                        <label for="filter-category">Category</label>
                        <select id="filter-category">
                            <option value="">All</option>
                            <option value="Agriculture">Agriculture</option>
                            <option value="Environment">Environment</option>
                            <option value="Education">Education</option>
                            <option value="Health">Health</option>
                            <option value="Technology">Technology</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label for="filter-status">Funding Status</label>
                        <select id="filter-status">
                            <option value="">All</option>
                            <option value="seeking_funding">Seeking Funding</option>
                            <option value="in_progress">In Progress</option>
                            <option value="completed">Completed</option>
                        </select>
                    </div>
                    <button id="apply-filters-btn" class="btn btn-primary full-width">Apply Filters</button>
                </aside>
                <div class="project-grid-container">
                    <div id="project-grid" class="project-grid">
                        <!-- Projects will be loaded here by JavaScript -->
                    </div>
                    <p id="no-projects-message" style="display: none; text-align: center;">No projects found matching
                        your criteria.</p>
                </div>
            </div>
        </div>
    </main>

    <footer class="footer">
        <!-- Footer content from home.html -->
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const projectGrid = document.getElementById('project-grid');
            const noProjectsMessage = document.getElementById('no-projects-message');
            const applyFiltersBtn = document.getElementById('apply-filters-btn');

            const fetchProjects = async () => {
                const keyword = document.getElementById('search-keyword').value;
                const category = document.getElementById('filter-category').value;
                const status = document.getElementById('filter-status').value;

                let url = 'http://localhost:3000/api/projects?';
                const params = new URLSearchParams();

                if (keyword) params.append('q', keyword);
                if (category) params.append('category', category);
                if (status) params.append('status', status);

                url += params.toString();

                try {
                    const response = await fetch(url);
                    const projects = await response.json();
                    renderProjects(projects);
                } catch (error) {
                    console.error('Error fetching projects:', error);
                    projectGrid.innerHTML = '<p>Error loading projects. Please try again later.</p>';
                }
            };

            const renderProjects = (projects) => {
                projectGrid.innerHTML = '';
                if (projects.length === 0) {
                    noProjectsMessage.style.display = 'block';
                    return;
                }
                noProjectsMessage.style.display = 'none';

                projects.forEach(project => {
                    const projectCard = `
                        <article class="project-card">
                            <div class="project-card-content">
                                <span class="badge">${project.category || 'General'}</span>
                                <h3>${project.title}</h3>
                                <p>${project.description.substring(0, 100)}...</p>
                                <small>Researcher: ${project.researcher_name}</small>
                            </div>
                            <div class="project-card-footer">
                                <a href="project_details.php?id=${project.id}" class="btn btn-secondary small-btn">View Details</a>
                            </div>
                        </article>
                    `;
                    projectGrid.insertAdjacentHTML('beforeend', projectCard);
                });
            };

            applyFiltersBtn.addEventListener('click', fetchProjects);

            // Initial load
            fetchProjects();
        });
    </script>
</body>

</html>