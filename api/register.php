<?php
require '../includes/app.php';

function stop(string $status): never
{
    redirect("../registration.html?status=$status");
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../registration.html');
}

$full_name = post('full_name');
$email = post('email');
$password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

if ($full_name === '' || mb_strlen($full_name) > 150 || mb_strlen(post('institution')) > 200 || !in_array(post('user_type'), ['researcher', 'collaborator', 'investor'], true)) {
    stop('missing');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
    stop('email');
}
if (strlen($password) < 8) {
    stop('short');
}
if ($password !== ($_POST['password_confirm'] ?? '')) {
    stop('mismatch');
}
if (query('SELECT id FROM users WHERE email = ?', [$email])) {
    stop('exists');
}

// The username is the first part of the email. Two people can share that, so add a number when it is taken.
$base = substr(explode('@', $email)[0], 0, 90);
$username = $base;
for ($i = 2; query('SELECT id FROM users WHERE username = ?', [$username]); $i++) {
    $username = $base . $i;
}

query(
    'INSERT INTO users (full_name, email, institution, password, user_type, username) VALUES (?, ?, ?, ?, ?, ?)',
    [$full_name, $email, post('institution') ?: null, password_hash($password, PASSWORD_DEFAULT), post('user_type'), $username]
);
redirect('../login.html?status=registered');
