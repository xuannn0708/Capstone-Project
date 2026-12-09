<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['username'])) {
    http_response_code(401);
    exit('Unauthorized');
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

header('Content-Type: application/json');
echo json_encode($users);
?>
