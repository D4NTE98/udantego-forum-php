<?php
require_once '../../include/db.php';
session_start();

if (!isset($_SESSION['user_id']) || !isset($_GET['id'])) {
    header('Location: ../../login.php');
    exit;
}

// Usunięcie odznaki
$stmt = $pdo->prepare("DELETE FROM forum_badges WHERE id = ?");
$stmt->execute([$_GET['id']]);

header('Location: ../admin_badges.php');
exit;
?>
