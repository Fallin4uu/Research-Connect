<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit();
}
$user_id = $_SESSION['user_id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Settings</title>
    <link rel="stylesheet" href="profile_settings.css">
</head>
<body>
    <div class="dashboard-container">
        <aside class="sidebar">
             <h2 class="sidebar-logo">ResearchConnect</h2>
            <nav class="sidebar-nav">
                <a href="<?php echo $_SESSION['user_type']; ?>_dashboard.php"><i class="icon-dashboard"></i> Dashboard</a>
                <a href="messages.php"><i class="icon-messages"></i> Messages</a>
                <a href="profile.php"><i class="icon-profile"></i> Profile</a>
                <a href="settings.php" class="active"><i class="icon-settings"></i> Settings</a>
                <a href="api/logout.php"><i class="icon-logout"></i> Logout</a>
            </nav>
        </aside>
        <main class="main-content">
            <header class="dashboard-header">
                <h1>Account Settings</h1>
                <p>Update your public profile and account details.</p>
            </header>
            <div class="form-container">
                <form id="settings-form">
                    <div class="input-group">
                        <label for="fullName">Full Name</label>
                        <input type="text" id="fullName" name="fullName">
                    </div>
                     <div class="input-group">
                        <label for="headline">Headline (e.g., "PhD Candidate in Marine Biology")</label>
                        <input type="text" id="headline" name="headline">
                    </div>
                    <div class="input-group">
                        <label for="institution">Institution / Company</label>
                        <input type="text" id="institution" name="institution">
                    </div>
                    <div class="input-group">
                        <label for="linkedin">LinkedIn Profile URL</label>
                        <input type="url" id="linkedin" name="linkedin">
                    </div>
                    <div class="input-group">
                        <label for="bio">Biography</label>
                        <textarea id="bio" name="bio" rows="5"></textarea>
                    </div>
                    <div class="input-group">
                        <label for="interests">Areas of Interest (comma-separated)</label>
                        <textarea id="interests" name="interests" rows="3"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                    <p id="success-message" style="display:none; color: green; margin-top: 1rem;">Settings saved successfully!</p>
                </form>
            </div>
        </main>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const userId = <?php echo json_encode($user_id); ?>;
        const form = document.getElementById('settings-form');

        // 1. Populate form with existing data
        fetch(`http://localhost:3000/api/user/${userId}`)
            .then(res => res.json())
            .then(user => {
                form.elements.fullName.value = user.full_name || '';
                form.elements.headline.value = user.headline || '';
                form.elements.institution.value = user.institution || '';
                form.elements.linkedin.value = user.linkedin_url || '';
                form.elements.bio.value = user.bio || '';
                form.elements.interests.value = user.areas_of_interest || '';
            });

        // 2. Handle form submission
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(form);
            const data = {
                fullName: formData.get('fullName'),
                headline: formData.get('headline'),
                institution: formData.get('institution'),
                linkedin: formData.get('linkedin'),
                bio: formData.get('bio'),
                interests: formData.get('interests'),
            };

            fetch(`http://localhost:3000/api/user/${userId}`, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            })
            .then(res => res.json())
            .then(result => {
                const msg = document.getElementById('success-message');
                msg.style.display = 'block';
                setTimeout(() => msg.style.display = 'none', 3000);
            })
            .catch(console.error);
        });
    });
    </script>
</body>
</html>
