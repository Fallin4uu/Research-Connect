<?php
// Saves the contact form in the contact_messages table
require '../includes/app.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../contactus.html');
}
if (post('name') === '' || !filter_var(post('email'), FILTER_VALIDATE_EMAIL) || strlen(post('email')) > 100 || post('message') === '') {
    redirect('../contactus.html?status=missing');
}
query('INSERT INTO contact_messages (name, email, message) VALUES (?, ?, ?)', [mb_substr(post('name'), 0, 150), post('email'), mb_substr(post('message'), 0, 5000)]);
redirect('../contactus.html?status=sent');
