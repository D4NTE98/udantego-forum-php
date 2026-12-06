<?php

require '../include/db.php';
session_start();

$stmt = $pdo->prepare("
    SELECT g.permission_level, u.username
    FROM forum_users u
    JOIN forum_groups g ON u.account_type = g.name
    WHERE u.id = :uid
");
$stmt->execute(['uid' => $_SESSION['user_id']]);
$userData = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$userData || (int)$userData['permission_level'] < 60) {
    die("Brak uprawnień.");
}

$post_id = (int)$_GET['post_id'];

$stmt = $pdo->prepare("UPDATE forum_posts SET closed = 1 WHERE id = ?");
$stmt->execute([$post_id]);

$systemUserId = $_SESSION['user_id']; 
$systemUsername = htmlspecialchars($userData['username'] ?? 'Dantuś [BOT]');

$closeMessage = '
<div class="topic-closed-banner" style="text-align:center; margin: 15px 0;">
    <img src="assets/img/zamkniety.png" alt="Temat zamknięty" style="max-width:100%; height:auto;">
    <p>Ten temat został zamknięty przez moderatora <strong>' . $systemUsername . '</strong>.</p>
</div>
';

$insertStmt = $pdo->prepare("
    INSERT INTO forum_subposts (post_id, user_id, author, content, created_at)
    VALUES (?, ?, ?, ?, NOW())
");
$insertStmt->execute([$post_id, $systemUserId, $systemUsername, $closeMessage]);

header("Location: ../post.php?post_id=" . $post_id);
exit;
