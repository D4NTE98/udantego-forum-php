<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require '../include/db.php'; 

$steamid = $_SESSION['steam_candidate'] ?? null;
if (!$steamid) { header('Location:/'); exit; }

$apiKey = '47F2D01A180E4DF34656E8DD8F527D05';
$u = "https://api.steampowered.com/ISteamUser/GetPlayerSummaries/v2/?key={$apiKey}&steamids={$steamid}";
$profile = json_decode(file_get_contents($u), true)['response']['players'][0] ?? null;

if ($profile) {
  $nick   = $profile['personaname'] ?? '';
  $avatar = $profile['avatarfull'] ?? '';
  $url    = $profile['profileurl'] ?? '';
  $public = (int)(($profile['communityvisibilitystate'] ?? 1) === 3);

  $uid = $_SESSION['id'];
  $stmt = $db->prepare("UPDATE forum_users SET steam_id=?, steam_nick=?, steam_avatar=?, steam_profile=?, steam_public=?, steam_last_sync=NOW() WHERE id=?");
  $stmt->execute([$steamid, $nick, $avatar, $url, $public, $uid]);

  header('Location:/profile.php?steam=ok');
  exit;
}
header('Location:/profile.php?steam=error');