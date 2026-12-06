<?php
session_start();
require __DIR__.'../include/db.php';
$uid = (int)($_SESSION['id'] ?? 0);
if (!$uid) { http_response_code(403); exit('Nie jesteś zalogowany(a)!'); }

$db->prepare("UPDATE forum_users SET steam_id=NULL, steam_nick=NULL, steam_avatar=NULL, steam_profile=NULL, steam_public=0 WHERE id=?")->execute([$uid]);
header('Location:/edit_profile.php?steam=disconnected');
