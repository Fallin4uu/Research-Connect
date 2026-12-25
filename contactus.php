<?php
require 'includes/app.php';
page_start('Contact');
?>
<div class="door"><div><h1>Write to us</h1><p class="lead" style="margin-top:18px">Questions, problems, a project that should not be here. Many answers are on the <a href="help.php">help page</a> already.</p></div>
<div><form class="form" action="api/contact.php" method="post"><?= csrf_field() ?>
<div class="pair"><label class="f">Name <input name="name" maxlength="150" autocomplete="name" value="<?= h(old('name', $_SESSION['name'] ?? '')) ?>" required></label><label class="f">Email <input type="email" name="email" maxlength="100" autocomplete="email" value="<?= h(old('email')) ?>" required></label></div>
<label class="f">Message <textarea name="message" rows="7" maxlength="5000" required><?= h(old('message')) ?></textarea></label>
<button class="btn act wide">Send message</button></form></div></div>
<?php page_end();
