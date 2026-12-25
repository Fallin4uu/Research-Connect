<?php
require 'includes/app.php';
if (user_id()) {
    redirect(dashboard_url());
}
if (preg_match('/^[a-z_]+\.php(\?[\w=&%.+-]*)?$/', get('next'))) { // only pages of this website
    $_SESSION['next'] = get('next');
}
page_start('Log in');
?>
<div class="door"><div><h1>Back to the work</h1><p class="lead" style="margin-top:18px">Your projects, requests and messages are waiting.</p></div>
<div><form class="form" action="api/login.php" method="post"><?= csrf_field() ?>
<label class="f">Email <input type="email" name="email" autocomplete="email" value="<?= h(old('email')) ?>" required></label>
<label class="f">Password <input type="password" name="password" autocomplete="current-password" required></label>
<button class="btn act wide">Log in</button></form>
<p class="side-note">New here? <a class="link" href="registration.php">Create an account</a>. Forgot your password? <a class="link" href="contactus.php">Write to us</a>.</p></div></div>
<?php page_end();
