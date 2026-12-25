<?php
require 'includes/app.php';
require_login();
$me = user_id();

$folders = ['inbox' => 'Inbox', 'sent' => 'Sent', 'trash' => 'Trash', 'compose' => 'Write'];
$folder = isset($folders[get('folder')]) ? get('folder') : 'inbox';
$link = fn(array $change) => 'messages.php?' . http_build_query($change + array_filter(['folder' => $folder, 'q' => get('q')], 'strlen'));

if (form_sent('messages.php')) {
    if (post('action') === 'send') {
        $recipient = (int) value('SELECT id FROM users WHERE username = ? AND is_active = 1', [post('to')]);
        if (!$recipient || $recipient === $me) {
            fail('messages.php?folder=compose', 'There is nobody else with that username.');
        }
        if (post('subject') === '' || mb_strlen(post('subject')) > 255 || post('body') === '' || strlen(post('body')) > 60000) {
            fail('messages.php?folder=compose', 'Please write a subject and a message.');
        }
        send_message($me, $recipient, post('subject'), post('body'));
        flash('Your message was sent.');
        redirect('messages.php?folder=sent');
    }
    // Move to trash or restore. Each person has their own flag, so one never changes the other's folders.
    $status = post('action') === 'restore' ? 'active' : 'trashed';
    query('UPDATE messages SET status = ? WHERE id = ? AND recipient_id = ?', [$status, (int) post('id'), $me]);
    query('UPDATE messages SET sender_status = ? WHERE id = ? AND sender_id = ?', [$status, (int) post('id'), $me]);
    flash($status === 'active' ? 'The message was restored.' : 'The message is in the trash.');
    redirect($link([]));
}

$messages = [];
if ($folder !== 'compose') {
    $where = [
        'inbox' => "m.recipient_id = ? AND m.status = 'active'",
        'sent' => "m.sender_id = ? AND m.sender_status = 'active'",
        'trash' => "((m.recipient_id = ? AND m.status = 'trashed') OR (m.sender_id = ? AND m.sender_status = 'trashed'))",
    ][$folder];
    $params = $folder === 'trash' ? [$me, $me] : [$me];
    if (get('q') !== '') {
        $where .= ' AND (m.subject LIKE ? OR m.body LIKE ? OR s.full_name LIKE ? OR r.full_name LIKE ?)';
        array_push($params, ...array_fill(0, 4, '%' . get('q') . '%'));
    }
    $messages = query(
        "SELECT m.*, COALESCE(s.full_name, s.username) AS sender_name, s.username AS sender_username, COALESCE(r.full_name, r.username) AS recipient_name,
            o.full_name, o.username, o.user_type, o.profile_picture_url
         FROM messages m JOIN users s ON s.id = m.sender_id JOIN users r ON r.id = m.recipient_id JOIN users o ON o.id = IF(m.sender_id = $me, m.recipient_id, m.sender_id) WHERE $where ORDER BY m.id DESC LIMIT 200",
        $params
    );
}
$open = null;
foreach ($messages as $i => $m) {
    if ((int) $m['id'] === (int) get('id')) {
        $open = $m;
        if ((int) $m['recipient_id'] === $me && !$m['is_read']) {
            query('UPDATE messages SET is_read = 1 WHERE id = ?', [$m['id']]);
            $messages[$i]['is_read'] = 1;
        }
    }
}
page_start('Messages');
page_head('Messages');
?>
<div class="band tight"><div class="in">
<nav class="tabs" aria-label="Folders"><?php foreach ($folders as $name => $label): ?><a href="messages.php?folder=<?= $name ?>"<?= $name === $folder ? ' aria-current="page"' : '' ?>><?= $label ?></a><?php endforeach; ?></nav>
<?php if ($folder === 'compose'): $contacts = query("SELECT username, COALESCE(full_name, username) AS name FROM users WHERE is_active = 1 AND id <> ? ORDER BY name LIMIT 500", [$me]); ?>
<form class="panel form narrow" method="post" action="messages.php?folder=compose" style="margin:0"><?= csrf_field() ?>
<label class="f">To <input name="to" list="contacts" autocomplete="off" value="<?= h(old('to', get('to'))) ?>" required><small>Start typing a name and choose the person</small></label><datalist id="contacts"><?php foreach ($contacts as $c): ?><option value="<?= h($c['username']) ?>"><?= h($c['name']) ?></option><?php endforeach; ?></datalist>
<label class="f">Subject <input name="subject" maxlength="255" value="<?= h(old('subject', get('subject'))) ?>" required></label>
<label class="f">Message <textarea name="body" rows="8" required><?= h(old('body')) ?></textarea></label>
<div><button class="btn act" name="action" value="send"><?= icon('send') ?>Send</button></div></form>
<?php else: ?>
<form class="row look"><input type="hidden" name="folder" value="<?= $folder ?>"><input type="search" name="q" value="<?= h(get('q')) ?>" placeholder="Search messages" aria-label="Search messages"><button class="btn">Search</button></form>
<?php if (!$messages): ?><div class="empty"><h3>Nothing here</h3><p><?= get('q') !== '' ? 'No message matches your search.' : 'Requests, pledges and letters from other members arrive in your inbox.' ?></p></div>
<?php else: ?><div class="chat mail<?= $open ? ' reading' : '' ?>">
<nav aria-label="<?= $folders[$folder] ?>"><?php foreach ($messages as $m): $unread = !$m['is_read'] && (int) $m['recipient_id'] === $me; ?><a href="<?= h($link(['id' => $m['id']])) ?>"<?= $open && $m['id'] === $open['id'] ? ' aria-current="true"' : '' ?><?= $unread ? ' class="new"' : '' ?>><?= face($m) ?><span><b><?= (int) $m['sender_id'] === $me ? 'To ' . h($m['recipient_name']) : h($m['sender_name']) ?></b><small class="mute"><?= h($m['subject']) ?></small></span><small class="mute"><?= date('j M', strtotime($m['sent_at'])) ?></small></a><?php endforeach; ?></nav>
<?php if ($open): $mine = (int) $open['sender_id'] === $me; ?>
<section><header><h3><?= h($open['subject']) ?></h3><p class="mute"><?= $mine ? 'To ' . h($open['recipient_name']) : 'From ' . h($open['sender_name']) ?>, <?= date('j F Y, g:i a', strtotime($open['sent_at'])) ?></p></header>
<div class="letter"><?= nl2br(h($open['body'])) ?></div>
<form class="row" method="post" action="<?= h($link([])) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $open['id'] ?>"><?php if (!$mine): ?><a class="btn act sm" href="messages.php?<?= h(http_build_query(['folder' => 'compose', 'to' => $open['sender_username'], 'subject' => str_starts_with($open['subject'], 'Re: ') ? $open['subject'] : mb_substr('Re: ' . $open['subject'], 0, 255)])) ?>">Reply</a><?php endif; ?><button class="btn line sm" name="action" value="<?= $folder === 'trash' ? 'restore' : 'trash' ?>"><?= $folder === 'trash' ? 'Restore' : 'Move to trash' ?></button></form></section>
<?php else: ?><section><p class="mute" style="margin:auto">Choose a message.</p></section><?php endif; ?>
</div><?php endif; ?>
<?php endif; ?>
</div></div>
<?php page_end();
