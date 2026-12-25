<?php
require 'includes/app.php';
page_start('Guide for researchers');
page_head('Write a project people want to join', '', '<div class="row"><a class="btn light" href="' . (user_type() === 'researcher' ? 'manage_project.php' : 'registration.php?as=researcher') . '">Post a project</a></div>');
?>
<div class="band"><div class="in"><div class="how">
<div><h3>Say what is wrong today</h3><p>One or two sentences somebody outside your field understands. "The laboratory test takes three weeks and costs more than the pump."</p></div>
<div><h3>Say what you will do about it</h3><p>Your method, where and with whom. Be honest about what is not solved yet.</p></div>
<div><h3>Say what the money buys</h3><p>Sensors, travel, printing, wages. A goal that adds up is easier to trust than a round number.</p></div>
<div><h3>Name the skills you miss</h3><p>Two or three words, such as Statistics or Field work. They decide who finds your project.</p></div>
</div></div></div>
<section class="band soft"><div class="in split"><h2>After you publish</h2><div class="text"><ul><li>Your project appears with the stage "Seeking funding".</li><li>Investors pledge and collaborators ask to join. You get a message each time.</li><li>Post an update when something happens, also when it goes wrong. People forgive problems, not silence.</li><li>Change the stage to "In progress" when you begin and "Completed" when you finish. Then people can review the project.</li></ul></div></div></section>
<?php page_end();
