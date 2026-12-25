<?php
require 'includes/app.php';
if (user_id()) {
    redirect(dashboard_url());
}
$as = old('user_type', get('as'));
$as = in_array($as, ['researcher', 'collaborator', 'investor'], true) ? $as : 'collaborator';
$roles = ['researcher' => ['I have a project', 'Post your project and build a team'], 'collaborator' => ['I have a skill', 'Join projects that need it'], 'investor' => ['I have a budget', 'Pledge money to projects']];
page_start('Create an account');
?>
<div class="door"><div><h1>Take part</h1><p class="lead" style="margin-top:18px">One account, free. A minute from now you can post a project, join one or support one.</p></div>
<div><form class="form" action="api/register.php" method="post"><?= csrf_field() ?>
<fieldset><legend class="sr">What brings you here?</legend><div class="roles"><?php foreach ($roles as $key => [$label, $text]): ?><label><input type="radio" name="user_type" value="<?= $key ?>"<?= $key === $as ? ' checked' : '' ?>><b><?= $label ?></b><span><?= $text ?></span></label><?php endforeach; ?></div></fieldset>
<label class="f">Full name <input name="full_name" maxlength="150" autocomplete="name" value="<?= h(old('full_name')) ?>" required></label>
<div class="pair"><label class="f">Email <input type="email" name="email" maxlength="100" autocomplete="email" value="<?= h(old('email')) ?>" required></label><label class="f">University or company <input name="institution" maxlength="200" autocomplete="organization" value="<?= h(old('institution')) ?>" placeholder="Optional"></label></div>
<div class="pair"><label class="f">Password <input type="password" name="password" minlength="8" autocomplete="new-password" required><small>At least 8 characters</small></label><label class="f">Password again <input type="password" name="password_confirm" minlength="8" autocomplete="new-password" required></label></div>
<button class="btn act wide">Create account</button></form>
<p class="side-note">By creating an account you accept the <a href="terms.php">terms</a>. Already have one? <a class="link" href="login.php">Log in</a>.</p></div></div>
<?php page_end();
