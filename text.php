<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// **NEW: Restrict admin access to messaging**
if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    // Redirect admins to their dashboard or show an access denied message
    header("Location: admin.php"); // Or any other appropriate page
    exit('Access denied: Admins cannot access messaging');
}

// Database connection (adjust these values according to your database setup)
$host = "localhost";
$username = "root";
$password = "";
$database = "bluebook_db";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$database", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Handle message sending
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send_message'])) {
    $receiver_id = $_POST['receiver_id'];
    $message_content = trim($_POST['message_content']);
    $sender_id = $_SESSION['user_id'];

    if (!empty($message_content)) {
        // **NEW: Verify receiver is not an admin before sending**
        $stmt_check_receiver_role = $pdo->prepare("SELECT role FROM users WHERE user_id = ?");
        $stmt_check_receiver_role->execute([$receiver_id]);
        $receiver_info = $stmt_check_receiver_role->fetch(PDO::FETCH_ASSOC);

        if ($receiver_info && $receiver_info['role'] === 'user') {
            $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message_content, timestamp) VALUES (?, ?, ?, NOW())");
            $stmt->execute([$sender_id, $receiver_id, $message_content]);
        } else {
            // Handle case where user tries to send message to an admin or invalid user
            // You might want to add a user-friendly error message here
            error_log("Attempted to send message to non-user or admin: Receiver ID " . $receiver_id);
        }

        // After sending, redirect back to the same page with the selected user to refresh
        header("Location: text.php?user=" . $receiver_id);
        exit();
    }
}

// Get all users except current user, ordered by last message timestamp
// This query is crucial for "moving to top" functionality
$stmt = $pdo->prepare("
    SELECT u.user_id, u.username,
           MAX(m.timestamp) as last_message_timestamp,
           SUM(CASE WHEN m.receiver_id = ? AND m.is_read = 0 THEN 1 ELSE 0 END) as unread_count
    FROM users u
    LEFT JOIN messages m ON (u.user_id = m.sender_id AND m.receiver_id = ?)
                         OR (u.user_id = m.receiver_id AND m.sender_id = ?)
    WHERE u.user_id != ? AND u.role = 'user' -- **MODIFIED: Filter by role = 'user'**
    GROUP BY u.user_id, u.username
    ORDER BY last_message_timestamp DESC, u.username ASC
");
$stmt->execute([$_SESSION['user_id'], $_SESSION['user_id'], $_SESSION['user_id'], $_SESSION['user_id']]);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get messages for selected conversation
$selected_user = isset($_GET['user']) ? $_GET['user'] : null;
$messages = [];

if ($selected_user) {
    // **NEW: Verify selected user is not an admin before fetching messages**
    $stmt_check_selected_role = $pdo->prepare("SELECT role FROM users WHERE user_id = ?");
    $stmt_check_selected_role->execute([$selected_user]);
    $selected_user_info = $stmt_check_selected_role->fetch(PDO::FETCH_ASSOC);

    if ($selected_user_info && $selected_user_info['role'] === 'user') {
        // Mark messages as read when a conversation is opened
        $stmt_mark_read = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ? AND is_read = 0");
        $stmt_mark_read->execute([$selected_user, $_SESSION['user_id']]);

        $stmt = $pdo->prepare("
            SELECT m.*, u.username as sender_name
            FROM messages m
            JOIN users u ON m.sender_id = u.user_id
            WHERE (m.sender_id = ? AND m.receiver_id = ?)
            OR (m.sender_id = ? AND m.receiver_id = ?)
            ORDER BY m.timestamp ASC
        ");
        $stmt->execute([$_SESSION['user_id'], $selected_user, $selected_user, $_SESSION['user_id']]);
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        // If the selected user is an admin or invalid, clear selected user to prevent chat display
        $selected_user = null;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BlueBook - Messages</title>
    <link rel="stylesheet" href="css/styles.css"/>
    <style>
        /* Additional styles for notification bubble */
        .user-item {
            position: relative;
        }
        .notification-bubble {
            position: absolute;
            top: 10px;
            right: 10px;
            background-color: #dc3545; /* Red color for notification */
            color: white;
            border-radius: 50%;
            padding: 3px 8px;
            font-size: 0.75em;
            font-weight: bold;
            min-width: 20px;
            text-align: center;
            display: none; /* Hidden by default */
        }
        .user-item.has-unread .notification-bubble {
            display: block;
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <main class="main-content">
        <div class="content-container">
            <a href="user.php" class="back-button">← Back to Dashboard</a>

            <div class="chat-container">
                <div class="users-list">
                    <div class="search-container">
                        <input type="text" id="userSearch" class="search-input" placeholder="Search users...">
                    </div>
                    <div class="users-list-content">
                        <h3 style="padding: 15px; margin: 0; border-bottom: 1px solid #ddd;">Users</h3>
                        <?php foreach ($users as $user): ?>
                            <div class="user-item <?= ($selected_user == $user['user_id']) ? 'active' : '' ?> <?= ($user['unread_count'] > 0) ? 'has-unread' : '' ?>"
                                 data-name="<?= strtolower(htmlspecialchars($user['username'])) ?>"
                                 data-user-id="<?= $user['user_id'] ?>"
                                 onclick="window.location.href='?user=<?= $user['user_id'] ?>'">
                                <strong><?= htmlspecialchars($user['username']) ?></strong>
                                <?php if ($user['unread_count'] > 0): ?>
                                    <span class="notification-bubble"><?= $user['unread_count'] ?></span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                        <div class="no-users-found hidden" id="noUsersFound">
                            No users found matching your search
                        </div>
                    </div>
                </div>

                <div class="chat-area">
                    <?php if ($selected_user): ?>
                        <?php
                        $selected_user_name = "";
                        foreach ($users as $user) {
                            if ($user['user_id'] == $selected_user) {
                                $selected_user_name = $user['username'];
                                break;
                            }
                        }
                        ?>
                        <div class="chat-header">
                            Chat with <?= htmlspecialchars($selected_user_name) ?>
                        </div>

                        <div class="messages-container" id="messages-container">
                            <?php foreach ($messages as $message): ?>
                                <div class="message-item <?= ($message['sender_id'] == $_SESSION['user_id']) ? 'sent' : 'received' ?>">
                                    <div class="message-content">
                                        <?= htmlspecialchars($message['message_content']) ?>
                                    </div>
                                    <div class="message-time">
                                        <?= date('M j, Y g:i A', strtotime($message['timestamp'])) ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="message-input-container">
                            <form method="POST" class="message-input-form">
                                <input type="hidden" name="receiver_id" value="<?= $selected_user ?>">
                                <input type="text" name="message_content" class="message-input"
                                       placeholder="Type your message..." required>
                                <button type="submit" name="send_message" class="send-button">Send</button>
                            </form>
                        </div>
                    <?php else: ?>
                        <div class="no-chat-selected">
                            Select a user from the list to start chatting
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <?php include('footer.php'); ?>

    <script>
        // Search functionality
        document.getElementById('userSearch').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const userItems = document.querySelectorAll('.user-item');
            const noUsersFound = document.getElementById('noUsersFound');
            let visibleCount = 0;

            userItems.forEach(item => {
                const userName = item.getAttribute('data-name');
                if (userName.includes(searchTerm)) {
                    item.classList.remove('hidden');
                    visibleCount++;
                } else {
                    item.classList.add('hidden');
                }
            });

            // Show/hide "no users found" message
            if (visibleCount === 0 && searchTerm !== '') {
                noUsersFound.classList.remove('hidden');
            } else {
                noUsersFound.classList.add('hidden');
            }
        });

        // Auto-scroll to bottom of messages
        const messagesContainer = document.getElementById('messages-container');
        if (messagesContainer) {
            messagesContainer.scrollTop = messagesContainer.scrollHeight;
        }

        // Function to fetch and update messages
        function fetchMessages() {
            const urlParams = new URLSearchParams(window.location.search);
            const userId = urlParams.get('user');

            if (userId) {
                fetch(`get_messages.php?user=${userId}`)
                    .then(response => response.text())
                    .then(html => {
                        const messagesContainer = document.getElementById('messages-container');
                        if (messagesContainer) {
                            const shouldScroll = messagesContainer.scrollTop + messagesContainer.clientHeight === messagesContainer.scrollHeight;
                            messagesContainer.innerHTML = html;
                            if (shouldScroll) {
                                messagesContainer.scrollTop = messagesContainer.scrollHeight;
                            }
                        }
                    })
                    .catch(error => {
                        console.log('Error refreshing messages:', error);
                    });

                // Also refresh the user list to update unread counts and order
                fetch('get_users.php') // This file also needs to be updated to filter out admins
                    .then(response => response.json())
                    .then(usersData => {
                        const usersListContent = document.querySelector('.users-list-content');
                        let newUsersHtml = '<h3 style="padding: 15px; margin: 0; border-bottom: 1px solid #ddd;">Users</h3>';
                        usersData.forEach(user => {
                            const isActive = (userId == user.user_id) ? 'active' : '';
                            const hasUnread = (user.unread_count > 0) ? 'has-unread' : '';
                            const notificationBubble = (user.unread_count > 0) ? `<span class="notification-bubble">${user.unread_count}</span>` : '';
                            newUsersHtml += `
                                <div class="user-item ${isActive} ${hasUnread}"
                                     data-name="${user.username.toLowerCase()}"
                                     data-user-id="${user.user_id}"
                                     onclick="window.location.href='?user=${user.user_id}'">
                                    <strong>${user.username}</strong>
                                    ${notificationBubble}
                                </div>
                            `;
                        });
                        usersListContent.innerHTML = newUsersHtml;
                    })
                    .catch(error => {
                        console.error('Error fetching users:', error);
                    });
            }
        }

        // Auto-refresh messages and user list every 5 seconds
        setInterval(fetchMessages, 5000);

        // Initial fetch on page load if a user is selected
        fetchMessages();
    </script>
</body>
</html>
