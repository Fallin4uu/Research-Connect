<?php
include 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Basic validation
    if (empty($_POST['full_name']) || empty($_POST['email']) || empty($_POST['password']) || empty($_POST['user_type'])) {
        header("Location: ../registration.html?status=error&message=All fields are required.");
        exit();
    }

    if ($_POST['password'] !== $_POST['password_confirm']) {
        header("Location: ../registration.html?status=error&message=Passwords do not match.");
        exit();
    }

    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $institution = $_POST['institution'] ?? null; // Optional field
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
    $user_type = $_POST['user_type'];

    // Check if email already exists
    $checkSql = "SELECT id FROM users WHERE email = ?";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->bind_param("s", $email);
    $checkStmt->execute();
    $result = $checkStmt->get_result();

    if ($result->num_rows > 0) {
        header("Location: ../registration.html?status=error&message=Email already exists.");
        exit();
    }
    $checkStmt->close();


    $sql = "INSERT INTO users (full_name, email, institution, password, user_type, username) VALUES (?, ?, ?, ?, ?, ?)";

    // Generate a simple username from email for now
    $username = explode('@', $email)[0];

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssss", $full_name, $email, $institution, $password, $user_type, $username);

    if ($stmt->execute()) {
        header("Location: ../login.html?status=success&message=Registration successful! Please login.");
    } else {
        header("Location: ../registration.html?status=error&message=Database error. Please try again.");
    }

    $stmt->close();
    $conn->close();
}
?>