<?php
/*
    @project: d4tech-forum
    @author: Maciej "D4NTE" W.
    @perms: Nie zezwalam na wykorzystywanie mojego kodu bez mojej zgody.
    @file: logout.php
*/
require 'include/db.php';
session_start();

$stmt = $pdo->prepare('UPDATE forum_users SET is_online = 0 WHERE id = ?');
$stmt->execute([$_SESSION['user_id']]);

session_unset();
session_destroy();
header('Location: login.php');
exit;
?>
