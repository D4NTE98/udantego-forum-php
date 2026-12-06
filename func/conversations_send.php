<?php
ini_set('session.gc_maxlifetime', 60 * 60 * 24);
$czas_trwania = 60 * 60 * 24 * 7; // 7 dni
session_set_cookie_params($czas_trwania);
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once '../include/db.php';

if (!isset($_SESSION['username'], $_POST['conversation_id'], $_POST['message'])) {
    http_response_code(400);
    exit('Brak wymaganych danych.');
}

$conversation_id = intval($_POST['conversation_id']);
$username = $_SESSION['username'];
$message = trim($_POST['message']);

$stmt = $pdo->prepare("INSERT INTO forum_conversations_messages (conversation_id, sender_username, message, created_at) VALUES (:conv, :sender, :msg, NOW())");
$stmt->execute([
    'conv' => $conversation_id,
    'sender' => $username,
    'msg' => $message
]);

$stmt = $pdo->prepare("UPDATE forum_conversations SET last_activity = NOW() WHERE id = :id");
$stmt->execute(['id' => $conversation_id]);

echo 'OK';
?>