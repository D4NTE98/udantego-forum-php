<?php
/*
    @project: d4tech-forum
    @author: Maciej "D4NTE" W.
    @perms: Nie zezwalam na wykorzystywanie mojego kodu bez mojej zgody.
    @file: send_message.php
*/
session_start();
require_once '../include/db.php';

if (!isset($_SESSION['username'])) {
    die("Błąd: Musisz być zalogowany, aby wysłać wiadomość.");
}

$stmt = $pdo->prepare("SELECT id, username, account_type FROM forum_users WHERE username = :username");
$stmt->execute(['username' => $_SESSION['username']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("Błąd: Nie znaleziono użytkownika.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $message = trim($_POST['message'] ?? '');

    if (empty($message)) {
        die("Błąd: Wiadomość nie może być pusta.");
    }
    if (strlen($message) > 500) {
        die("Błąd: Wiadomość jest za długa (maks. 500 znaków).");
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO forum_chat (username,  message, created_at) 
                               VALUES (:username, :message, NOW())");
        $stmt->execute([
            'username'     => $user['username'],
            'message'      => $message
        ]);
        echo "success";
    } catch (PDOException $e) {
        die("Błąd bazy danych: " . $e->getMessage());
    }
} else {
    die("Błąd: Nieprawidłowe żądanie.");
}