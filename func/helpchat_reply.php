<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once '../include/db.php';
session_start();

if (!isset($_SESSION['username']) || !in_array($_SESSION['account_type'], ['mod', 'admin', 'owner', 'creator'])) {
    header('Location: ../index.php');
    exit;
}

$id = $_POST['id'];
$response = trim($_POST['response'] ?? '');

function createNotification($username, $type, $message, $url = null) {
    global $pdo;

    $stmt = $pdo->prepare("
        INSERT INTO forum_notifications (username, type, message, url) 
        VALUES (:username, :type, :message, :url)
    ");
    $stmt->execute([
        'username' => $username,
        'type' => $type,
        'message' => $message,
        'url' => $url
    ]);
}

if (isset($_POST['reply']) && $response !== '') {
    $stmt = $pdo->prepare("UPDATE forum_helpchat SET response = :response, status = 'closed', updated_at = NOW() WHERE id = :id");
    $stmt->execute(['response' => $response, 'id' => $id]);

    $stmt = $pdo->prepare("
    UPDATE forum_helpchat 
    SET response = :answer, 
        updated_at = NOW(), 
        status = 'closed' 
    WHERE id = :id
    ");
    $stmt->execute([
        'answer' => $_POST['answer'],
        'id' => $_POST['question_id']
    ]);

    // Pobranie użytkownika, który zadał pytanie
    $qStmt = $pdo->prepare("SELECT username FROM forum_helpchat WHERE id = :id");
    $qStmt->execute(['id' => $_POST['question_id']]);
    $question = $qStmt->fetch(PDO::FETCH_ASSOC);

    // Stworzenie powiadomienia dla użytkownika
    if ($question && $question['username']) {
        createNotification(
            $question['username'],
            'help_reply',
            'Moderator odpowiedział na Twoje pytanie. Przejdź do historii czatu pomocy.',
            'helpchat_view.php?id=' . $_POST['question_id']
        );
    }


} elseif (isset($_POST['close'])) {
    $stmt = $pdo->prepare("UPDATE forum_helpchat SET status = 'closed', updated_at = NOW() WHERE id = :id");
    $stmt->execute(['id' => $id]);
}

header('Location: ../mcp.php');
