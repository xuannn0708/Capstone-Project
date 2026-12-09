<?php
session_start();
header('Content-Type: application/json');

if (!isset($_GET['session_id'])) {
    echo json_encode([]);
    exit;
}

$session_id = (int)$_GET['session_id'];

$host = "localhost";
$username = "root";
$password = "";
$database = "bluebook_db";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$database", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $stmt = $pdo->prepare("SELECT u.username, u.email, p.joined_at, p.participant_id FROM participants p JOIN users u ON p.user_id = u.user_id WHERE p.session_id = ?");
    $stmt->execute([$session_id]);
    $participants = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($participants);
} catch(PDOException $e) {
    echo json_encode([]);
} 