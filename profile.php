<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit();
}
// Determine which user profile to show. Defaults to the logged-in user.
$profile_user_id = isset($_GET['id']) ? (int)$_GET['id'] : $_SESSION['user_id'];
$is_own_profile = ($profile_user_id == $_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>User Profile</title>
    <link rel="stylesheet" href="profile_settings.css">
</head>
<body>
    <div class="dashboard-container">
        <aside class="sidebar">
             <h2 class="sidebar-logo">ResearchConnect</h2>
            <nav class="sidebar-nav">
                <!-- Links change based on user type -->
                <a href="<?php echo $_SESSION['user_type']; ?>_dashboard.php"><i class="icon-dashboard"></i> Dashboard</a>
                <a href="messages.php"><i class="icon-messages"></i> Messages</a>
                <a href="profile.php" class="active"><i class="icon-profile"></i> Profile</a>
                <a href="settings.php"><i class="icon-settings"></i> Settings</a>
                <a href="api/logout.php"><i class="icon-logout"></i> Logout</a>
            </nav>
        </aside>
        <main class="main-content" id="profile-main">
            <!-- Profile content will be loaded here -->
            <p>Loading profile...</p>
        </main>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const profileUserId = <?php echo json_encode($profile_user_id); ?>;
        const isOwnProfile = <?php echo json_encode($is_own_profile); ?>;

        fetch(`http://localhost:3000/api/user/${profileUserId}`)
            .then(res => res.json())
            .then(user => {
                const container = document.getElementById('profile-main');
                let html = `
                    <div class="profile-card">
                        <div class="profile-header">
                            <img src="${user.profile_picture_url}" alt="Profile Picture" class="profile-pic">
                            <div class="profile-header-info">
                                <h2>${user.full_name || user.username}</h2>
                                <p class="headline">${user.headline || user.user_type.charAt(0).toUpperCase() + user.user_type.slice(1)}</p>
                                <p class="institution">${user.institution || 'No institution listed'}</p>
                                ${user.linkedin_url ? `<a href="${user.linkedin_url}" target="_blank" class="btn btn-secondary btn-sm">LinkedIn</a>` : ''}
                            </div>
                            ${isOwnProfile ? '<a href="settings.php" class="btn btn-primary">Edit Profile</a>' : '<button class="btn btn-primary">Send Message</button>'}
                        </div>
                        <div class="profile-body">
                            <h3>About</h3>
                            <p>${user.bio || 'No biography provided.'}</p>
                            <h3>Areas of Interest</h3>
                            <p>${user.areas_of_interest || 'No interests listed.'}</p>
                        </div>
                    </div>
                `;
                container.innerHTML = html;
            })
            .catch(err => {
                document.getElementById('profile-main').innerHTML = '<p>Error loading profile.</p>';
                console.error(err);
            });
    });
    </script>
</body>
</html>
