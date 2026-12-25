<?php
// Opens from the one-time link that an admin creates for somebody who forgot their password
require 'includes/app.php';
$token = get('token');
$user = query('SELECT id, COALESCE(full_name, username) AS name FROM users WHERE reset_hash = ? AND reset_until > NOW()', [hash('sha256', $token)])[0] ?? null;
$back = 'reset.php?token=' . urlencode($token);
if ($user && form_sent($back)) {
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if (strlen($password) < 8) {
        fail($back, 'Please use a password with at least 8 characters.');
    }
    query('UPDATE users SET password = ?, reset_hash = NULL, reset_until = NULL WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
    flash('Your new password is saved. Please log in.');
    redirect('login.php');
}
page_start('New password');
?>
<div class="door"><div><h1><?= $user ? 'Choose a new password' : 'This link has expired' ?></h1></div>
<div><?php if ($user): ?><form class="form" method="post"><?= csrf_field() ?><label class="f">New password for <?= h($user['name']) ?> <input type="password" name="password" minlength="8" autocomplete="new-password" required></label><button class="btn act wide">Save password</button></form>
<?php else: ?><div class="side-note"><p>Links work once and for 24 hours. Ask us for a new one.</p><p style="margin-top:18px"><a class="btn" href="contactus.php">Contact us</a></p></div><?php endif; ?></div></div>
<?php page_end();
