<?php
require '../include/db.php';
session_start();

$stmt = $pdo->prepare("
    SELECT g.permission_level 
    FROM forum_users u
    JOIN forum_groups g ON u.account_type = g.name
    WHERE u.id = :uid
");
$stmt->execute(['uid' => $_SESSION['user_id']]);
if ((int)$stmt->fetchColumn() < 60) {
    die("Brak uprawnień.");
}

$post_id = (int)$_GET['post_id'];

$stmt = $pdo->prepare("UPDATE forum_posts SET status = 'hidden' WHERE id = ?");
$stmt->execute([$post_id]);

header("Location: ../index.php");
exit;
