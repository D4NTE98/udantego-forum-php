<?php
session_start();
require_once '../include/db.php';

if (!isset($_GET['conversation_id'], $_SESSION['username'])) {
    echo json_encode(['typing' => false]);
    exit;
}

$conversation_id = intval($_GET['conversation_id']);
$current_user = $_SESSION['username'];

$stmt = $pdo->prepare("SELECT username FROM forum_conversations_members WHERE conversation_id = :conv AND username != :user");
$stmt->execute([
    'conv' => $conversation_id,
    'user' => $current_user
]);

$other_users = $stmt->fetchAll(PDO::FETCH_COLUMN);

$typing = false;
if ($other_users) {
    $in = str_repeat('?,', count($other_users) - 1) . '?';
    $query = "SELECT COUNT(*) FROM forum_conversations_typing WHERE conversation_id = ? AND username IN ($in) AND typing = 1";
    $params = array_merge([$conversation_id], $other_users);
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $typing = $stmt->fetchColumn() > 0;
}

echo json_encode(['typing' => $typing]);
?>