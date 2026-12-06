<?php
session_start();
require_once '../include/db.php';

if (isset($_SESSION['username'])) {
    $stmt = $pdo->prepare("UPDATE forum_users SET last_activity = NOW() WHERE username = :username");
    $stmt->execute(['username' => $_SESSION['username']]);
}
