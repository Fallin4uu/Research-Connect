<?php
require '../includes/app.php';
$back = '../login.php';
if (!form_sent($back)) {
    redirect($back);
}
$email = mb_substr(post('email'), 0, 100);
if (too_many_tries($email)) {
    fail($back, 'Too many tries. Please wait 15 minutes, or ask us for a new password.');
}
$user = query('SELECT id, password, user_type, is_active FROM users WHERE email = ?', [$email])[0] ?? null;
$right = $user && is_string($_POST['password'] ?? null) && password_verify($_POST['password'], $user['password']);
count_try($email, $right);
if (!$right) { // one message for both cases, so nobody can find out which emails are registered
    fail($back, 'That email and password do not match.');
}
if (!$user['is_active']) {
    fail($back, 'This account is suspended. Please contact us.');
}
$next = $_SESSION['next'] ?? '';
unset($_SESSION['next']);
session_regenerate_id(true); // a new session id, so an old one cannot be reused
$_SESSION['user_id'] = $user['id'];
$_SESSION['user_type'] = $user['user_type'];
redirect('../' . ($next ?: dashboard_url()));
