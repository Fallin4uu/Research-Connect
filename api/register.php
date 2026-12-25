<?php
require '../includes/app.php';
$back = '../registration.php';
if (!form_sent($back)) {
    redirect($back);
}
$email = post('email');
$password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

if (!in_array(post('user_type'), ['researcher', 'collaborator', 'investor'], true)) {
    fail($back, 'Please choose what brings you here.');
}
if (post('full_name') === '' || mb_strlen(post('full_name')) > 150 || mb_strlen(post('institution')) > 200) {
    fail($back, 'Please enter your name.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
    fail($back, 'Please enter a valid email address.');
}
if (strlen($password) < 8) {
    fail($back, 'Please use a password with at least 8 characters.');
}
if ($password !== ($_POST['password_confirm'] ?? '')) {
    fail($back, 'The two passwords are not the same.');
}
if (query('SELECT id FROM users WHERE email = ?', [$email])) {
    fail($back, 'This email already has an account. Try logging in.');
}

// The username is the first part of the email. Two people can share that, so add a number when it is taken.
$base = substr(explode('@', $email)[0], 0, 90);
$username = $base;
for ($i = 2; query('SELECT id FROM users WHERE username = ?', [$username]); $i++) {
    $username = $base . $i;
}
query('INSERT INTO users (full_name, email, institution, password, user_type, username) VALUES (?, ?, ?, ?, ?, ?)',
    [post('full_name'), $email, post('institution') ?: null, password_hash($password, PASSWORD_DEFAULT), post('user_type'), $username]);
session_regenerate_id(true);
$_SESSION['user_id'] = $conn->insert_id;
$_SESSION['user_type'] = post('user_type');
flash('Welcome! Tell people a little about yourself first.');
redirect('../settings.php');
