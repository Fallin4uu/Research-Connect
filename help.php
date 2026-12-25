<?php
require 'includes/app.php';
$questions = [
    'For everybody' => [
        'How do I create an account?' => 'Press Join, choose what brings you here, and fill in the form. You can use the site straight away.',
        'How do I write to somebody?' => 'Open their profile and press "Send a message", or choose Write in your messages and start typing a name.',
        'I forgot my password. What now?' => 'Write to us with the email address of your account. An admin sends you a link that lets you choose a new one.',
        'Who can see my profile?' => 'People who are logged in. Your email address is never shown to other members.',
    ],
    'For researchers' => [
        'How do I publish a project?' => 'Press "New project" on your dashboard. It is public as soon as you save it.',
        'How do I answer somebody who wants to join?' => 'Requests wait on your dashboard. Accept or decline them there, and they get a message.',
        'Can I change the goal later?' => 'Yes, and also the text, the skills, the stage and the last day for pledges.',
    ],
    'For collaborators' => [
        'How do I join a project?' => 'Open it and write how you can help. Your dashboard shows the answer.',
        'How does the site know which projects fit me?' => 'It compares the skills in your settings with the skills each project is looking for.',
    ],
    'For investors' => [
        'Do I pay on this website?' => 'No. The website records your pledge. You and the researcher arrange the payment yourselves.',
        'Can I take a pledge back?' => 'Yes, as long as the project is still looking for funding. Open the project and press "Withdraw pledge".',
    ],
];
page_start('Help');
page_head('Help', '', '<div class="row"><a class="btn light" href="contactus.php">Ask us something else</a></div>');
?>
<div class="band"><div class="in stack-l"><?php foreach ($questions as $title => $list): ?><section class="split topic"><h2 class="mid"><?= $title ?></h2><div class="ask"><?php foreach ($list as $question => $answer): ?><details><summary><?= $question ?></summary><p><?= $answer ?></p></details><?php endforeach; ?></div></section><?php endforeach; ?></div></div>
<?php page_end();
