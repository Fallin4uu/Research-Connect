<?php
require 'includes/app.php';
require_login();

$fields = [ // column => [label, longest value]
    'full_name' => ['Full Name', 150],
    'headline' => ['Headline (e.g., "PhD Candidate in Marine Biology")', 255],
    'institution' => ['Institution / Company', 200],
    'linkedin_url' => ['LinkedIn Profile URL', 255],
    'bio' => ['Biography', 5000],
    'areas_of_interest' => ['Areas of Interest (comma-separated)', 1000],
];
$user = query('SELECT * FROM users WHERE id = ?', [user_id()])[0];
$error = '';

if (form_sent('settings.php')) {
    if (post('action') === 'password') {
        $new = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
        if (!password_verify((string) ($_POST['current_password'] ?? ''), $user['password'])) {
            $error = 'Your current password is wrong.';
        } elseif (strlen($new) < 8) {
            $error = 'Please use a new password with at least 8 characters.';
        } else {
            query('UPDATE users SET password = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), user_id()]);
            flash('Your password was changed.');
            redirect('settings.php');
        }
    } else {
        foreach ($fields as $name => [$label, $max]) {
            $user[$name] = post($name);
            if (mb_strlen($user[$name]) > $max) {
                $error = "$label can have up to $max characters.";
            }
        }
        if ($user['full_name'] === '') {
            $error = 'Please enter your name.';
        } elseif ($user['linkedin_url'] !== '' && !preg_match('~^https?://~i', $user['linkedin_url'])) {
            $error = 'The LinkedIn address must start with https://';
        }
        if (!$error) {
            query(
                'UPDATE users SET full_name = ?, headline = ?, institution = ?, linkedin_url = ?, bio = ?, areas_of_interest = ? WHERE id = ?',
                [...array_map(fn($name) => $user[$name], array_keys($fields)), user_id()]
            );
            flash('Settings saved successfully!');
            redirect('settings.php');
        }
    }
}
dashboard_start('Account Settings', 'Update your public profile and account details.');
?>
<?php if ($error): ?><p class="notice notice-error" role="alert"><?= h($error) ?></p><?php endif; ?>
<form method="post" class="form-container">
    <?= csrf_field() ?>
    <?php foreach ($fields as $name => [$label, $max]): ?>
        <div class="input-group">
            <label for="<?= $name ?>"><?= h($label) ?></label>
            <?php if ($max > 255): ?>
                <textarea id="<?= $name ?>" name="<?= $name ?>" rows="4" maxlength="<?= $max ?>"><?= h($user[$name]) ?></textarea>
            <?php else: ?>
                <input type="<?= $name === 'linkedin_url' ? 'url' : 'text' ?>" id="<?= $name ?>" name="<?= $name ?>" maxlength="<?= $max ?>" value="<?= h($user[$name]) ?>">
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
    <button class="btn btn-primary">Save Changes</button>
</form>
<h2>Change Password</h2>
<form method="post" class="form-container">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="password">
    <div class="input-group"><label for="current_password">Current Password</label><input type="password" id="current_password" name="current_password" autocomplete="current-password" required></div>
    <div class="input-group"><label for="new_password">New Password (at least 8 characters)</label><input type="password" id="new_password" name="new_password" minlength="8" autocomplete="new-password" required></div>
    <button class="btn btn-primary">Change Password</button>
</form>
<?php dashboard_end();
