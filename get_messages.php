<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['username'])) {
    http_response_code(401);
    exit('Unauthorized');
}

// **NEW: Check if user is not an admin (admins don't have access to messaging)**
if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    http_response_code(403);
    exit('Access denied: Admins cannot access messaging');
}

// Database connection
$host = "localhost";
$username = "root";
$password = "";
$database = "bluebook_db";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$database", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    http_response_code(500);
    exit('Database connection failed');
}

// Get messages for selected conversation
$selected_user = isset($_GET['user']) ? $_GET['user'] : null;

if ($selected_user) {
    // **NEW: First, verify that the selected user is a regular user (not admin)**
    $stmt = $pdo->prepare("SELECT user_id, role FROM users WHERE user_id = ?");
    $stmt->execute([$selected_user]);
    $target_user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$target_user || $target_user['role'] !== 'user') {
        http_response_code(403); // Forbidden
        exit('Access denied: Can only chat with regular users');
    }
    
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
    
    // Return only the messages HTML
    foreach ($messages as $message): ?>
        <div class="message-item <?= ($message['sender_id'] == $_SESSION['user_id']) ? 'sent' : 'received' ?>">
            <div class="message-content">
                <?= htmlspecialchars($message['message_content']) ?>
            </div>
            <div class="message-time">
                <?= date('M j, Y g:i A', strtotime($message['timestamp'])) ?>
            </div>
        </div>
    <?php endforeach;
} else {
    echo '<div class="no-messages">No messages to display</div>';
}
?>
