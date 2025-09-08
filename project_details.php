<?php
session_start();
$project_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($project_id === 0) {
    header("Location: home.html"); // Redirect if no project ID
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Project Details</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <!-- Navbar from home.html -->

    <main class="container section" id="project-details-container">
        <!-- Project details will be loaded here by JavaScript -->
    </main>

    <section class="container section" id="reviews-section">
        <h2>Reviews</h2>
        <div id="reviews-list"></div>
        <!-- Add Review Form for logged-in users -->
    </section>

    <!-- Footer from home.html -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const projectId = <?php echo json_encode($project_id); ?>;
            const userId = <?php echo json_encode($_SESSION['user_id'] ?? null); ?>;
            const userType = <?php echo json_encode($_SESSION['user_type'] ?? null); ?>;

            // Fetch and display project details
            fetch(`http://localhost:3000/api/projects/${projectId}`)
                .then(res => res.json())
                .then(project => {
                    const container = document.getElementById('project-details-container');
                    container.innerHTML = `
                <h1>${project.title}</h1>
                <p>by ${project.researcher_name} at ${project.institution}</p>
                <p><strong>Category:</strong> ${project.category}</p>
                <p>${project.description}</p>
                <!-- Add more details like funding status -->
                ${userType === 'collaborator' ? '<button id="collab-btn" class="btn btn-primary">Request to Collaborate</button>' : ''}
            `;

                    if (document.getElementById('collab-btn')) {
                        document.getElementById('collab-btn').addEventListener('click', () => {
                            // Logic to open a modal and send collaboration request
                        });
                    }
                });

            // Fetch and display reviews
            fetch(`http://localhost:3000/api/reviews/project/${projectId}`)
                .then(res => res.json())
                .then(reviews => {
                    const list = document.getElementById('reviews-list');
                    if (reviews.length > 0) {
                        list.innerHTML = reviews.map(review => `
                    <div class="review-card">
                        <p>${'⭐'.repeat(review.rating)}</p>
                        <p>${review.comment}</p>
                        <small>by ${review.reviewer_name} on ${new Date(review.created_at).toLocaleDateString()}</small>
                    </div>
                `).join('');
                    } else {
                        list.innerHTML = '<p>No reviews for this project yet.</p>';
                    }
                });
        });
    </script>
</body>

</html>