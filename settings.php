<?php
require 'includes/app.php';
require_login();

$limits = ['full_name' => 150, 'headline' => 255, 'institution' => 200, 'linkedin_url' => 255, 'areas_of_interest' => 1000, 'bio' => 5000];
$user = query('SELECT * FROM users WHERE id = ?', [user_id()])[0];

if (form_sent('settings.php')) {
    if (post('action') === 'password') {
        $new = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
        if (!is_string($_POST['current_password'] ?? null) || !password_verify($_POST['current_password'], $user['password'])) {
            fail('settings.php', 'Your current password is not right.');
        }
        if (strlen($new) < 8) {
            fail('settings.php', 'Please use a new password with at least 8 characters.');
        }
        query('UPDATE users SET password = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), user_id()]);
        session_regenerate_id(true);
        flash('Your password was changed.');
        redirect('settings.php');
    }
    if (post('full_name') === '') {
        fail('settings.php', 'Please enter your name.');
    }
    foreach ($limits as $name => $max) {
        if (mb_strlen(post($name)) > $max) {
            fail('settings.php', 'One of your answers is too long. Please shorten it.');
        }
    }
    if (post('linkedin_url') !== '' && !preg_match('~^https?://[^\s]+$~i', post('linkedin_url'))) {
        fail('settings.php', 'The LinkedIn address must start with https://');
    }
    $photo = save_photo('photo');
    if ($photo === false) {
        fail('settings.php', 'Please choose a JPG, PNG or WebP photo of up to 5 MB.');
    }
    if ($photo || post('remove_photo') === '1') {
        delete_photo($user['profile_picture_url']);
        query('UPDATE users SET profile_picture_url = ? WHERE id = ?', [$photo ?: null, user_id()]);
    }
    query('UPDATE users SET full_name = ?, headline = ?, institution = ?, linkedin_url = ?, areas_of_interest = ?, bio = ? WHERE id = ?',
        [post('full_name'), post('headline') ?: null, post('institution') ?: null, post('linkedin_url') ?: null, implode(', ', skills(post('areas_of_interest'))) ?: null, post('bio') ?: null, user_id()]);
    flash('Your profile was saved.');
    redirect('settings.php');
}
$v = fn(string $field): string => h(old($field, $user[$field]));
page_start('Settings');
page_head('Settings', '', '<div class="row"><a class="btn light" href="profile.php">See your profile</a></div>');
?>
<div class="band tight"><div class="in aside">
<form class="panel form" method="post" enctype="multipart/form-data"><h2>Your profile</h2><?= csrf_field() ?>
<div class="row photo"><span id="photo"><?= face($user) ?></span><label class="f">Photo <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-show="photo"></label><?php if (str_starts_with((string) $user['profile_picture_url'], 'uploads/')): ?><label class="tick"><input type="checkbox" name="remove_photo" value="1">Remove photo</label><?php endif; ?></div>
<label class="f">Full name <input name="full_name" maxlength="150" autocomplete="name" value="<?= $v('full_name') ?>" required></label>
<label class="f">In one line <input name="headline" maxlength="255" value="<?= $v('headline') ?>" placeholder="PhD student in marine biology"></label>
<label class="f">Skills and interests <input name="areas_of_interest" maxlength="1000" value="<?= $v('areas_of_interest') ?>" placeholder="Statistics, Field work"><small>With commas between them. We use them to suggest projects.</small></label>
<label class="f">About you <textarea name="bio" rows="5" maxlength="5000"><?= $v('bio') ?></textarea></label>
<div class="pair"><label class="f">University or company <input name="institution" maxlength="200" value="<?= $v('institution') ?>"></label><label class="f">LinkedIn address <input type="url" name="linkedin_url" maxlength="255" value="<?= $v('linkedin_url') ?>" placeholder="https://"></label></div>
<div><button class="btn act">Save profile</button></div></form>
<form class="panel flat form" method="post"><h2>Password</h2><?= csrf_field() ?><input type="hidden" name="action" value="password">
<label class="f">Current password <input type="password" name="current_password" autocomplete="current-password" required></label>
<label class="f">New password <input type="password" name="new_password" minlength="8" autocomplete="new-password" required><small>At least 8 characters</small></label>
<div><button class="btn">Change password</button></div></form>
</div></div>
<?php page_end();
