<?php
session_start();
include 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $sql = "SELECT id, username, password, user_type FROM users WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_type'] = $user['user_type'];

            // Redirect based on user type
            switch ($user['user_type']) {
                case 'researcher':
                    header("Location: ../researcher_dashboard.php");
                    break;
                case 'collaborator':
                    header("Location: ../collaborator_dashboard.php");
                    break;
                case 'investor':
                    header("Location: ../investor_dashboard.php");
                    break;
            }
        } else {
            header("Location: ../login.html?error=invalid");
        }
    } else {
        header("Location: ../login.html?error=notfound");
    }
    $stmt->close();
    $conn->close();
}
?>