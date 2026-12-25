<?php
require 'includes/app.php';
require_login('admin');

$unread = (int) value('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0');
$tabs = ['people' => 'People', 'projects' => 'Projects', 'messages' => 'Messages'];
$tab = isset($tabs[get('tab')]) ? get('tab') : 'people';
$q = get('q');
$self = 'admin.php?' . http_build_query(array_filter(['tab' => $tab, 'q' => $q], 'strlen'));

if (form_sent($self)) {
    $id = (int) post('id');
    switch (post('action')) {
        case 'suspend':
        case 'restore':
            query("UPDATE users SET is_active = ? WHERE id = ? AND user_type <> 'admin'", [post('action') === 'restore' ? 1 : 0, $id]);
            flash(post('action') === 'restore' ? 'The account works again.' : 'The account is suspended and its projects are hidden.');
            break;
        case 'password_link':
            $user = query("SELECT COALESCE(full_name, username) AS name FROM users WHERE id = ? AND user_type <> 'admin'", [$id])[0] ?? null;
            if ($user) {
                $token = bin2hex(random_bytes(24)); // only its hash is stored
                query('UPDATE users SET reset_hash = ?, reset_until = NOW() + INTERVAL 1 DAY WHERE id = ?', [hash('sha256', $token), $id]);
                $https = ($_SERVER['HTTPS'] ?? '') === 'on' ? 'https' : 'http';
                $_SESSION['reset_link'] = [$user['name'], "$https://{$_SERVER['HTTP_HOST']}" . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . "/reset.php?token=$token"];
            }
            break;
        case 'hide':
        case 'show':
            query('UPDATE projects SET is_hidden = ? WHERE id = ?', [post('action') === 'hide' ? 1 : 0, $id]);
            flash(post('action') === 'hide' ? 'Only its owner and admins can see the project now.' : 'The project is public again.');
            break;
        case 'read':
            query('UPDATE contact_messages SET is_read = 1 WHERE id = ?', [$id]);
            break;
    }
    redirect($self);
}
$button = fn(string $action, $id, string $label, string $class = 'line', string $ask = ''): string => '<form method="post">' . csrf_field() . '<input type="hidden" name="id" value="' . (int) $id . "\"><button class=\"btn $class sm\" name=\"action\" value=\"$action\"" . ($ask ? ' data-confirm="' . h($ask) . '"' : '') . ">$label</button></form>";
$sum = query("SELECT (SELECT COUNT(*) FROM users WHERE user_type <> 'admin') AS people, (SELECT COUNT(*) FROM projects) AS projects, (SELECT COALESCE(SUM(amount), 0) FROM investments) AS money")[0];
$link = $_SESSION['reset_link'] ?? null;
unset($_SESSION['reset_link']);
page_start('Admin area');
page_head('Admin area');
?>
<div class="band tight"><div class="in">
<ul class="nums" style="margin-bottom:44px"><li><b><?= $sum['people'] ?></b><span>members</span></li><li><b><?= $sum['projects'] ?></b><span>projects</span></li><li><b><?= money($sum['money']) ?></b><span>pledged</span></li><li><b><?= $unread ?></b><span><?= plural($unread, 'unread message', 'unread messages') ?></span></li></ul>
<nav class="tabs" aria-label="Admin"><?php foreach ($tabs as $key => $label): ?><a href="admin.php?tab=<?= $key ?>"<?= $key === $tab ? ' aria-current="page"' : '' ?>><?= $label ?><?= $key === 'messages' && $unread ? " <span class=\"count\">$unread</span>" : '' ?></a><?php endforeach; ?></nav>
<?php if ($link): ?><div class="panel flat" style="margin-bottom:32px"><h3>Password link for <?= h($link[0]) ?></h3><p style="margin:8px 0 14px">Send it to them. It works once, for 24 hours, and is shown only now.</p><input readonly value="<?= h($link[1]) ?>" aria-label="Password link"></div><?php endif; ?>
<?php if ($tab !== 'messages'): ?><form class="row look"><input type="hidden" name="tab" value="<?= $tab ?>"><input type="search" name="q" value="<?= h($q) ?>" placeholder="<?= $tab === 'people' ? 'Name or email' : 'Title or researcher' ?>" aria-label="Search"><button class="btn">Search</button></form><?php endif; ?>
<?php if ($tab === 'people'): $list = query("SELECT u.*, (SELECT COUNT(*) FROM projects WHERE researcher_id = u.id) AS projects FROM users u WHERE CONCAT_WS(' ', full_name, username, email) LIKE ? ORDER BY id DESC LIMIT 200", ["%$q%"]); ?>
<div class="table"><table><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Since</th><th>Actions</th></tr></thead><tbody><?php foreach ($list as $u): ?>
<tr><td><a href="<?= $u['is_active'] ? 'profile.php?id=' . $u['id'] : h($self) ?>"><b><?= h($u['full_name'] ?: $u['username']) ?></b></a> <?= $u['is_active'] ? '' : '<span class="tag off">Suspended</span>' ?></td><td><?= h($u['email']) ?></td><td><?= ROLES[$u['user_type']] ?><?= $u['projects'] ? ", {$u['projects']} " . plural((int) $u['projects'], 'project', 'projects') : '' ?></td><td><?= date('j M Y', strtotime($u['created_at'])) ?></td>
<td><?php if ($u['user_type'] !== 'admin'): ?><div class="row"><?= $button('password_link', $u['id'], 'Password link') ?><?= $u['is_active'] ? $button('suspend', $u['id'], 'Suspend', 'no', ($u['full_name'] ?: $u['username']) . ' is signed out, and their projects are hidden until you restore the account.') : $button('restore', $u['id'], 'Restore', '') ?></div><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php elseif ($tab === 'projects'): $list = query("SELECT p.*, COALESCE(u.full_name, u.username) AS researcher_name FROM projects p JOIN users u ON u.id = p.researcher_id WHERE CONCAT_WS(' ', p.title, u.full_name) LIKE ? ORDER BY p.id DESC LIMIT 200", ["%$q%"]); ?>
<?= project_rows($list, fn($p) => status_tag($p['status']) . ($p['is_hidden'] ? '<span class="tag off">Hidden</span>' . $button('show', $p['id'], 'Show', '') : $button('hide', $p['id'], 'Hide', 'no', 'Visitors no longer see this project. Nothing is deleted.'))) ?>
<?php else: $list = query('SELECT * FROM contact_messages ORDER BY is_read, id DESC LIMIT 200'); ?>
<?php if ($list): ?><ul class="items"><?php foreach ($list as $m): ?><li><div><h3><?= h($m['name']) ?></h3><p class="mute"><a href="mailto:<?= h($m['email']) ?>"><?= h($m['email']) ?></a>, <?= date('j F Y, g:i a', strtotime($m['created_at'])) ?></p><p class="quote"><?= nl2br(h($m['message'])) ?></p></div><?= $m['is_read'] ? '<span class="tag">Read</span>' : $button('read', $m['id'], 'Mark as read') ?></li><?php endforeach; ?></ul><?php else: ?><div class="empty"><h3>No messages</h3><p>Messages from the contact page appear here.</p></div><?php endif; ?>
<?php endif; ?>
</div></div>
<?php page_end();
