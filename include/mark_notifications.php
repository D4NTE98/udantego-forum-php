<?php
    /*
        @project: d4tech-forum
        @author: Maciej "D4NTE" W.
        @perms: Nie zezwalam na wykorzystywanie mojego kodu bez mojej zgody.
        @file: include/mark_notifications.php
    */
    session_start();
    require_once 'db.php';

    if (!isset($_SESSION['username'])) {
        header('Location: ../login.php');
        exit;
    }

    $stmt = $pdo->prepare("UPDATE forum_notifications SET is_read = 1 WHERE username = :username");
    $stmt->execute(['username' => $_SESSION['username']]);

    echo json_encode(['status' => 'success']);
?>