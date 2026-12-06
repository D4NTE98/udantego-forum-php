<?php
ini_set('session.gc_maxlifetime', 60 * 60 * 24);
$czas_trwania = 60 * 60 * 24 * 7; // 7 dni
session_set_cookie_params($czas_trwania);
session_start();
require_once '../include/db.php';

if (!isset($_SESSION['username']) || empty($_POST['title']) || empty($_POST['receiver']) || empty($_POST['message'])) {
    header('Location: ../conversations.php');
    exit;
}

$creator = $_SESSION['username'];
$receiver = trim($_POST['receiver']);
$title = trim($_POST['title']);
$message = trim($_POST['message']);

try {
    $pdo->beginTransaction();

    // Utwórz konwersację
    $stmt = $pdo->prepare("INSERT INTO forum_conversations (title, created_at, last_activity, creator_username, initial_recipient_username)
                           VALUES (:title, NOW(), NOW(), :creator, :receiver)");
    $stmt->execute([
        'title' => $title,
        'creator' => $creator,
        'receiver' => $receiver
    ]);

    $conversation_id = $pdo->lastInsertId();

    // Dodaj członków
    $stmt = $pdo->prepare("INSERT INTO forum_conversations_members (conversation_id, username) VALUES (:conv, :user)");
    $stmt->execute(['conv' => $conversation_id, 'user' => $creator]);
    $stmt->execute(['conv' => $conversation_id, 'user' => $receiver]);

    // Dodaj pierwszą wiadomość
    $stmt = $pdo->prepare("INSERT INTO forum_conversations_messages (conversation_id, sender_username, message, created_at)
                           VALUES (:conv, :sender, :msg, NOW())");
    $stmt->execute([
        'conv' => $conversation_id,
        'sender' => $creator,
        'msg' => $message
    ]);

    // Dodaj powiadomienie
    $stmt = $pdo->prepare("INSERT INTO forum_notifications (user_id, type, message, created_at)
                           VALUES ((SELECT id FROM forum_users WHERE username = :receiver), 'message', :msg, NOW())");
    $stmt->execute([
        'receiver' => $receiver,
        'msg' => "Nowa wiadomość od $creator w konwersacji: $title."
    ]);

    $pdo->commit();
    header("Location: ../conversations.php?conversation_id=$conversation_id");
    exit;

} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Błąd konwersacji: " . $e->getMessage());
    header("Location: ../conversations.php?error=sql");
    exit;
}
