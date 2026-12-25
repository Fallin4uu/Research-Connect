<?php
require 'includes/app.php';
require_login();
$me = user_id();

$folders = ['inbox' => 'Inbox', 'sent' => 'Sent', 'trash' => 'Trash', 'compose' => 'Compose'];
$folder = isset($folders[get('folder')]) ? get('folder') : 'inbox';
$link = fn(array $change) => 'messages.php?' . http_build_query($change + ['folder' => $folder, 'q' => get('q')]);
$draft = ['to' => get('to'), 'subject' => get('subject'), 'body' => ''];
$error = '';

if (form_sent('messages.php')) {
    if (post('action') === 'send') {
        $draft = ['to' => post('to'), 'subject' => post('subject'), 'body' => post('body')];
        $recipient = query('SELECT id FROM users WHERE username = ?', [$draft['to']])[0]['id'] ?? 0;
        if (!$recipient || $recipient == $me) {
            $error = 'There is nobody else with that username.';
        } elseif ($draft['subject'] === '' || mb_strlen($draft['subject']) > 255 || $draft['body'] === '' || strlen($draft['body']) > 60000) {
            $error = 'Please write a subject and a message.';
        } else {
            query('INSERT INTO messages (sender_id, recipient_id, subject, body) VALUES (?, ?, ?, ?)', [$me, $recipient, $draft['subject'], $draft['body']]);
            flash('Your message was sent.');
            redirect('messages.php?folder=sent');
        }
    } else {
        // Move to trash or restore. Each person has their own flag, so one never changes the other's folders.
        $status = post('action') === 'restore' ? 'active' : 'trashed';
        query('UPDATE messages SET status = ? WHERE id = ? AND recipient_id = ?', [$status, (int) post('id'), $me]);
        query('UPDATE messages SET sender_status = ? WHERE id = ? AND sender_id = ?', [$status, (int) post('id'), $me]);
        flash($status === 'active' ? 'The message was restored.' : 'The message was moved to the trash.');
        redirect($link([]));
    }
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
        "SELECT m.*, COALESCE(s.full_name, s.username) AS sender_name, s.username AS sender_username, s.profile_picture_url AS sender_avatar, COALESCE(r.full_name, r.username) AS recipient_name
         FROM messages m JOIN users s ON s.id = m.sender_id JOIN users r ON r.id = m.recipient_id WHERE $where ORDER BY m.id DESC LIMIT 200",
        $params
    );
}
$open = null;
foreach ($messages as $i => $message) {
    if ((int) $message['id'] === (int) get('id')) {
        $open = $message;
        if ((int) $message['recipient_id'] === $me && !$message['is_read']) {
            query('UPDATE messages SET is_read = 1 WHERE id = ?', [$message['id']]);
            $messages[$i]['is_read'] = 1;
        }
    }
}
dashboard_start('Messaging');
?>
<div class="message-filters">
    <?php foreach ($folders as $name => $label): ?>
        <a class="filter-btn<?= $name === $folder ? ' active' : '' ?>" href="messages.php?folder=<?= $name ?>"><?= $label ?></a>
    <?php endforeach; ?>
</div>
<?php if ($error): ?><p class="notice notice-error" role="alert"><?= h($error) ?></p><?php endif; ?>

<?php if ($folder === 'compose'): ?>
    <form method="post" action="messages.php?folder=compose" class="form-container">
        <?= csrf_field() ?>
        <div class="input-group"><label for="to">To (username)</label><input type="text" id="to" name="to" value="<?= h($draft['to']) ?>" required></div>
        <div class="input-group"><label for="subject">Subject</label><input type="text" id="subject" name="subject" maxlength="255" value="<?= h($draft['subject']) ?>" required></div>
        <div class="input-group"><label for="body">Message</label><textarea id="body" name="body" rows="8" required><?= h($draft['body']) ?></textarea></div>
        <button name="action" value="send" class="btn btn-primary">Send</button>
    </form>
<?php else: ?>
    <div class="messaging-container">
        <div class="message-list-pane">
            <form method="get" class="message-search">
                <input type="hidden" name="folder" value="<?= $folder ?>">
                <input type="search" name="q" class="search-bar" placeholder="Search messages..." aria-label="Search messages" value="<?= h(get('q')) ?>">
            </form>
            <?php if (!$messages): ?><p class="message-search">No messages in this folder.</p><?php endif; ?>
            <?php foreach ($messages as $message): ?>
                <a href="<?= h($link(['id' => $message['id']])) ?>" class="message-item<?= !$message['is_read'] && (int) $message['recipient_id'] === $me ? ' unread' : '' ?><?= $open && $open['id'] === $message['id'] ? ' active' : '' ?>">
                    <img src="<?= h($message['sender_avatar']) ?>" alt="" class="sender-avatar">
                    <span class="message-details">
                        <strong><?= (int) $message['sender_id'] === $me ? 'To: ' . h($message['recipient_name']) : h($message['sender_name']) ?></strong>
                        <span><?= h($message['subject']) ?></span>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
        <div class="message-view-pane">
            <?php if (!$open): ?>
                <h3 class="message-view-placeholder">Select a message</h3>
            <?php else: ?>
                <h2><?= h($open['subject']) ?></h2>
                <p class="message-meta"><strong>From:</strong> <?= h($open['sender_name']) ?><br><strong>To:</strong> <?= h($open['recipient_name']) ?><br>
                    <strong>Date:</strong> <?= date('M j, Y g:i A', strtotime($open['sent_at'])) ?></p>
                <div class="message-body"><?= nl2br(h($open['body'])) ?></div>
                <form method="post" action="<?= h($link([])) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $open['id'] ?>">
                    <?php if ((int) $open['sender_id'] !== $me): ?>
                        <a class="btn btn-primary small-btn" href="messages.php?<?= h(http_build_query(['folder' => 'compose', 'to' => $open['sender_username'], 'subject' => str_starts_with($open['subject'], 'Re: ') ? $open['subject'] : mb_substr('Re: ' . $open['subject'], 0, 255)])) ?>">Reply</a>
                    <?php endif; ?>
                    <button name="action" value="<?= $folder === 'trash' ? 'restore' : 'trash' ?>" class="btn btn-secondary small-btn"><?= $folder === 'trash' ? 'Restore' : 'Trash' ?></button>
                </form>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>
<?php dashboard_end();
