<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit();
}
$user_id = $_SESSION['user_id'];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Messages</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .messaging-container {
            display: flex;
            height: calc(100vh - 120px);
            background: #fff;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            overflow: hidden;
        }

        .message-list-pane {
            width: 35%;
            border-right: 1px solid #e0e0e0;
            display: flex;
            flex-direction: column;
        }

        .message-list-header {
            padding: 1rem;
            border-bottom: 1px solid #e0e0e0;
        }

        .message-filters {
            display: flex;
            justify-content: space-around;
            padding: 0.5rem 0;
        }

        .filter-btn {
            background: none;
            border: 1px solid transparent;
            padding: 0.5rem 1rem;
            cursor: pointer;
            border-radius: 20px;
            font-weight: 500;
        }

        .filter-btn.active {
            background-color: #eef7ff;
            color: var(--primary-color);
            border-color: var(--accent-color);
        }

        .search-bar {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 20px;
            margin-top: 0.5rem;
        }

        .message-list-items {
            overflow-y: auto;
            flex-grow: 1;
        }

        .message-item {
            display: flex;
            align-items: center;
            padding: 1rem;
            cursor: pointer;
            border-bottom: 1px solid #eee;
            transition: background 0.2s;
        }

        .message-item:hover {
            background: #f9f9f9;
        }

        .message-item.active {
            background: #eef7ff;
        }

        .message-item.unread .message-details h4,
        .message-item.unread .message-details p {
            font-weight: 700;
            color: #333;
        }

        .sender-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            margin-right: 1rem;
        }

        .message-details {
            flex-grow: 1;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .message-details h4 {
            margin-bottom: 0.25rem;
        }

        .message-details p {
            font-size: 0.9rem;
            color: #666;
        }

        .message-view-pane {
            width: 65%;
            padding: 2rem;
            display: flex;
            flex-direction: column;
            position: relative;
        }

        .message-view-placeholder {
            text-align: center;
            margin: auto;
            color: #888;
        }

        .message-header h2 {
            margin-bottom: 0.5rem;
        }

        .message-header p {
            color: #777;
            margin-bottom: 1.5rem;
            border-bottom: 1px solid #eee;
            padding-bottom: 1rem;
        }

        .message-body {
            flex-grow: 1;
            overflow-y: auto;
            line-height: 1.7;
        }

        .message-actions {
            position: absolute;
            top: 1.5rem;
            right: 1.5rem;
        }
    </style>
</head>

<body>
    <div class="dashboard-container">
        <aside class="sidebar">
            <h2 class="sidebar-logo">ResearchConnect</h2>
            <nav class="sidebar-nav">
                <a href="<?php echo $_SESSION['user_type']; ?>_dashboard.php">Dashboard</a>
                <a href="messages.php" class="active">Messages</a>
                <a href="profile.php">Profile</a>
                <a href="settings.php">Settings</a>
                <a href="api/logout.php">Logout</a>
            </nav>
        </aside>
        <main class="main-content">
            <header class="dashboard-header">
                <h1>Messaging</h1>
            </header>
            <div class="messaging-container">
                <div class="message-list-pane">
                    <div class="message-list-header">
                        <div class="message-filters">
                            <button class="filter-btn active" data-folder="inbox">Inbox</button>
                            <button class="filter-btn" data-folder="sent">Sent</button>
                            <button class="filter-btn" data-folder="trash">Trash</button>
                        </div>
                        <input type="search" id="search-bar" class="search-bar" placeholder="Search messages...">
                    </div>
                    <div class="message-list-items" id="message-list-items"></div>
                </div>
                <div class="message-view-pane" id="message-view"></div>
            </div>
        </main>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const userId = <?php echo json_encode($user_id); ?>;
            const listContainer = document.getElementById('message-list-items');
            const viewContainer = document.getElementById('message-view');
            const searchBar = document.getElementById('search-bar');
            let currentFolder = 'inbox';
            let allMessages = [];

            function renderMessageList(messages) {
                if (!messages || messages.length === 0) {
                    listContainer.innerHTML = `<p style="padding: 1rem; text-align: center;">No messages in this folder.</p>`;
                    return;
                }
                listContainer.innerHTML = messages.map(msg => {
                    const displayName = currentFolder === 'sent' ? `To: ${msg.recipient_name}` : msg.sender_name;
                    return `
            <div class="message-item ${!msg.is_read && currentFolder === 'inbox' ? 'unread' : ''}" data-message-id="${msg.id}">
                <img src="${msg.sender_avatar}" alt="Avatar" class="sender-avatar">
                <div class="message-details">
                    <h4>${displayName}</h4>
                    <p>${msg.subject}</p>
                </div>
            </div>`;
                }).join('');

                document.querySelectorAll('.message-item').forEach(item => {
                    item.addEventListener('click', () => handleMessageClick(item.dataset.messageId));
                });
            }

            function renderMessageView(message) {
                const isTrashed = message.status === 'trashed';
                viewContainer.innerHTML = `
            <div class="message-actions">
                <button class="btn btn-secondary btn-sm" id="trash-btn">${isTrashed ? 'Restore' : 'Trash'}</button>
            </div>
            <div class="message-header">
                <h2>${message.subject}</h2>
                <p><strong>From:</strong> ${message.sender_name}<br>
                <strong>To:</strong> ${message.recipient_name}<br>
                <strong>Date:</strong> ${new Date(message.sent_at).toLocaleString()}</p>
            </div>
            <div class="message-body">${message.body.replace(/\n/g, '<br>')}</div>
        `;
                document.getElementById('trash-btn').addEventListener('click', () => toggleMessageTrashStatus(message.id, !isTrashed));
            }

            function loadMessages(folder = 'inbox', query = '') {
                currentFolder = folder;
                viewContainer.innerHTML = '<div class="message-view-placeholder"><h3>Select a message</h3></div>';

                let url = `http://localhost:3000/api/messages/${userId}?folder=${folder}`;
                if (query) url += `&q=${query}`;

                fetch(url)
                    .then(res => res.json())
                    .then(data => {
                        allMessages = data;
                        renderMessageList(allMessages);
                    })
                    .catch(err => {
                        listContainer.innerHTML = `<p style="padding: 1rem; text-align: center; color: red;">Error loading messages.</p>`;
                        console.error(err);
                    });
            }

            function handleMessageClick(messageId) {
                const message = allMessages.find(m => m.id == messageId);
                if (!message) return;

                renderMessageView(message);

                document.querySelectorAll('.message-item').forEach(el => el.classList.remove('active'));
                document.querySelector(`.message-item[data-message-id='${messageId}']`).classList.add('active');

                if (!message.is_read && message.recipient_id === userId) {
                    markAsRead(messageId);
                    document.querySelector(`.message-item[data-message-id='${messageId}']`).classList.remove('unread');
                }
            }

            function markAsRead(messageId) {
                fetch(`http://localhost:3000/api/messages/${messageId}/read`, { method: 'PUT' })
                    .catch(console.error);
            }

            function toggleMessageTrashStatus(messageId, shouldBeActive) {
                const newStatus = shouldBeActive ? 'active' : 'trashed';
                fetch(`http://localhost:3000/api/messages/${messageId}/status`, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ status: newStatus })
                })
                    .then(res => res.json())
                    .then(() => {
                        loadMessages(currentFolder, searchBar.value); // Refresh the current view
                    })
                    .catch(console.error);
            }

            document.querySelectorAll('.filter-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');
                    loadMessages(btn.dataset.folder, searchBar.value);
                });
            });

            searchBar.addEventListener('input', () => {
                loadMessages(currentFolder, searchBar.value);
            });

            // Initial Load
            loadMessages('inbox');
        });
    </script>
</body>

</html>