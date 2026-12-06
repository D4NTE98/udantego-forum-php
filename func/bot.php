<?php
session_start();
require_once '../include/db.php';

$BOT_ID = 6;
$BOT_NAME = "Dantuś [BOT]";

// === WYSYŁANIE ODPOWIEDZI NA CZAT ===
function botChat($pdo, $message) {
    global $BOT_ID, $BOT_NAME;
    $stmt = $pdo->prepare("INSERT INTO forum_chat (user_id, username, message, created_at) 
                           VALUES (:uid, :uname, :msg, NOW())");
    $stmt->execute([
        'uid' => $BOT_ID,
        'uname' => $BOT_NAME,
        'msg' => $message
    ]);
}

// === WYSYŁANIE POWITALNEGO PM ===
function botWelcomePM($pdo, $receiver) {
    global $BOT_NAME, $BOT_ID;
    $title = "Witaj na forum!";
    $message = "Hej **$receiver** 👋\n\nWitamy na forum sieci uDantego.pl!
                Jeśli masz pytania, pisz śmiało. 🚀";

    $stmt = $pdo->prepare("INSERT INTO forum_pms (title, sender, receiver, message, created_at, is_read) 
                           VALUES (:title, :sender, :receiver, :msg, NOW(), 0)");
    $stmt->execute([
        'title' => $title,
        'sender' => $BOT_NAME,
        'receiver' => $receiver,
        'msg' => $message
    ]);
}

// === MODERACJA AI ===
function moderateContent($text) {
    $banned = [
        'http://', 'https://', 'www.', 'discord.gg', 'telegram.me', 
        'chuj', 'kurwa', 'pierd', 'huj', 'cwwel', 'więcek', 'nigger'
    ];
    foreach ($banned as $word) {
        if (stripos($text, $word) !== false) {
            return true;
        }
    }
    return false;
}

// === AUTO-ODPOWIEDZI W CHATBOXIE ===
$stmt = $pdo->query("SELECT * FROM forum_chat ORDER BY id DESC LIMIT 1");
$lastMsg = $stmt->fetch(PDO::FETCH_ASSOC);

if ($lastMsg && $lastMsg['user_id'] != $BOT_ID) {
    $msg = strtolower($lastMsg['message']);
    if (strpos($msg, 'hej') !== false || strpos($msg, 'siema') !== false) {
        botChat($pdo, "Cześć {$lastMsg['username']} 👋");
    }
    if (strpos($msg, 'pomocy') !== false || strpos($msg, 'pomoc') !== false) {
        botChat($pdo, "Potrzebujesz pomocy? Sprawdź FAQ albo napisz do administracji.");
    }
}

// === POWITALNE WIADOMOŚCI PM ===
$stmt = $pdo->query("SELECT username FROM forum_users WHERE created_at >= NOW() - INTERVAL 5 MINUTE");
$newUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($newUsers as $u) {
    botWelcomePM($pdo, $u['username']);
}

// === MODERACJA POSTÓW ===
$stmt = $pdo->query("SELECT id, content FROM forum_posts WHERE is_flagged = 0 ORDER BY created_at DESC LIMIT 20");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    if (moderateContent($row['content'])) {
        $pdo->prepare("UPDATE forum_posts SET is_flagged = 1 WHERE id = ?")->execute([$row['id']]);
        botChat($pdo, "⚠️ Wykryto podejrzany post (ID {$row['id']}).");
    }
}

$stmt = $pdo->query("SELECT id, content FROM forum_subposts WHERE is_flagged = 0 ORDER BY created_at DESC LIMIT 20");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    if (moderateContent($row['content'])) {
        $pdo->prepare("UPDATE forum_subposts SET is_flagged = 1 WHERE id = ?")->execute([$row['id']]);
        botChat($pdo, "⚠️ Wykryto podejrzaną odpowiedź (ID {$row['id']}).");
    }
}