<?php
session_start();
require __DIR__.'include/db.php';

$uid = (int)($_SESSION['id'] ?? 0);
if (!$uid) { http_response_code(403); exit('Auth required'); }

$row = $db->prepare("SELECT steam_id FROM forum_users WHERE id=?");
$row->execute([$uid]);
$steamid = $row->fetchColumn();
if (!$steamid){ header('Location:/edit_profile.php?steam=missing'); exit; }

$apiKey = '47F2D01A180E4DF34656E8DD8F527D05';
$u = "https://api.steampowered.com/ISteamUser/GetPlayerSummaries/v2/?key={$apiKey}&steamids={$steamid}";
$js = @file_get_contents($u);
$pl = $js ? json_decode($js,true)['response']['players'][0] ?? null : null;

if ($pl){
  $stmt = $db->prepare("UPDATE forum_users SET steam_nick=?, steam_avatar=?, steam_profile=?, steam_last_sync=NOW() WHERE id=?");
  $stmt->execute([$pl['personaname'] ?? '', $pl['avatarfull'] ?? '', $pl['profileurl'] ?? '', $uid]);
}

header('Location:/profile.php?id='.$uid.'&steam=refreshed');
