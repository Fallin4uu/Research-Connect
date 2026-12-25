<?php
// Saves the contact form. Admins read the messages in the admin area.
require '../includes/app.php';
$back = '../contactus.php';
if (!form_sent($back)) {
    redirect($back);
}
if (post('name') === '' || !filter_var(post('email'), FILTER_VALIDATE_EMAIL) || strlen(post('email')) > 100 || post('message') === '') {
    fail($back, 'Please enter your name, a valid email address and a message.');
}
query('INSERT INTO contact_messages (name, email, message) VALUES (?, ?, ?)', [mb_substr(post('name'), 0, 150), post('email'), mb_substr(post('message'), 0, 5000)]);
flash('Thank you. We read every message.');
redirect($back);
