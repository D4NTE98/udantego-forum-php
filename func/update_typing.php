<?php
session_start();
require_once '../include/db.php';

if (!isset($_SESSION['username'], $_POST['conversation_id'], $_POST['typing'])) {
    exit;
}

$conversation_id = intval($_POST['conversation_id']);
$username = $_SESSION['username'];
$typing = intval($_POST['typing']);

$stmt = $pdo->prepare("REPLACE INTO forum_conversations_typing (conversation_id, username, typing) VALUES (:conv, :user, :typing)");
$stmt->execute([
    'conv' => $conversation_id,
    'user' => $username,
    'typing' => $typing
]);
?>