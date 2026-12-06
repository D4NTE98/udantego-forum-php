<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

require_once '../include/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $message_id = $_POST['message_id'];
    $user_id = $_SESSION['user_id'];

    $stmt = $pdo->prepare("SELECT sender_id FROM forum_private_messages WHERE id = :message_id");
    $stmt->execute(['message_id' => $message_id]);
    $message = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($message && $message['sender_id'] == $user_id) {
        $stmt = $pdo->prepare("DELETE FROM forum_private_messages WHERE id = :message_id");
        $stmt->execute(['message_id' => $message_id]);
    }

    header('Location: ../messages.php?user_id=' . $_GET['user_id']);
    exit;
}
?>