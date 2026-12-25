<?php
require 'includes/app.php';
page_start('Privacy');
page_head('Privacy', 'What this website stores and who can see it. Have this page checked before you run the site for the public.');
?>
<div class="band"><div class="in"><div class="text">
<h2>What we store</h2><ul><li>Your name, email address, role and institution, and a scrambled (hashed) copy of your password.</li><li>What you add yourself: profile, photo, projects, requests, pledges, saved projects, reviews and messages.</li><li>Messages you send through the contact form, and failed logins for one day.</li></ul>
<h2>Who can see it</h2><ul><li>Projects, their updates, the names of their teams and their reviews are public.</li><li>Your profile is visible to people who are logged in. Your email address is not shown to them.</li><li>Your messages are shown only to you and the other person.</li><li>Admins see names, email addresses and contact messages.</li></ul>
<h2>Cookies</h2><p>One cookie keeps you logged in. The font loads from Google Fonts, which then sees your IP address.</p>
<h2>Your data</h2><p>You can change your profile in the settings. To have your account deleted, <a href="contactus.php">write to us</a>.</p>
</div></div></div>
<?php page_end();
