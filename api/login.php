<?php
require '../includes/app.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../login.html');
}

$user = query('SELECT id, username, password, user_type FROM users WHERE email = ?', [post('email')])[0] ?? null;
// One message for both cases, so nobody can find out which emails are registered
if (!$user || !is_string($_POST['password'] ?? null) || !password_verify($_POST['password'], $user['password'])) {
    redirect('../login.html?status=invalid');
}

session_regenerate_id(true);
$_SESSION['user_id'] = $user['id'];
$_SESSION['username'] = $user['username'];
$_SESSION['user_type'] = $user['user_type'];
redirect("../{$user['user_type']}_dashboard.php");
