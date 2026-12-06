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

$subpost_id = (int)$_GET['subpost_id'];

$stmt = $pdo->prepare("UPDATE forum_subposts SET status = 'hidden' WHERE id = ?");
$stmt->execute([$subpost_id]);

$stmt = $pdo->prepare("SELECT post_id FROM forum_subposts WHERE id = ?");
$stmt->execute([$subpost_id]);
$post_id = $stmt->fetchColumn();

header("Location: ../post.php?post_id=" . $post_id);
exit;
