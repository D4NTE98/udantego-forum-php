<?php
ini_set('session.gc_maxlifetime', 60 * 60 * 24);
$czas_trwania = 60 * 60 * 24 * 7; // 7 dni
session_set_cookie_params($czas_trwania);
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once '../include/db.php';

if (!isset($_SESSION['username']) || !isset($_GET['conversation_id'])) {
    http_response_code(400);
    exit('Nieprawidłowe dane.');
}

$conversation_id = intval($_GET['conversation_id']);

$stmt = $pdo->prepare("SELECT sender_username, message, created_at FROM forum_conversations_messages WHERE conversation_id = :id ORDER BY created_at ASC");
$stmt->execute(['id' => $conversation_id]);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: application/json');
echo json_encode($messages);
?>