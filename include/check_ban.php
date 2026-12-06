<?php
if (!isset($_SESSION)) session_start();
require_once 'db.php';

if (isset($_SESSION['username'])) {
    $stmt = $pdo->prepare("SELECT isBanned FROM forum_users WHERE username = :username");
    $stmt->execute(['username' => $_SESSION['username']]);
    $isBanned = (int) $stmt->fetchColumn();

    if ($isBanned === 1 && basename($_SERVER['PHP_SELF']) !== 'banned.php') {
        header('Location: /banned.php');
        exit;
    }
}
