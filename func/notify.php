<?php
require_once '../include/db.php';

function createNotification($username, $type, $message, $url = null) {
    global $pdo;

    $stmt = $pdo->prepare("
        INSERT INTO forum_notifications (username, type, message, url) 
        VALUES (:username, :type, :message, :url)
    ");
    $stmt->execute([
        'username' => $username,
        'type' => $type,
        'message' => $message,
        'url' => $url
    ]);
}

function notifyMentionedUsers($messageText, $fromUser, $linkToChat = null) {
    global $pdo;

    preg_match_all('/@(\w{3,20})/u', $messageText, $matches);

    if (!empty($matches[1])) {
        foreach (array_unique($matches[1]) as $mentioned) {
            $stmt = $pdo->prepare("SELECT username FROM forum_users WHERE username = :nick LIMIT 1");
            $stmt->execute(['nick' => $mentioned]);

            if ($stmt->fetchColumn()) {
                $text = "$fromUser wspomniał Cię w <strong>Chatboxie</strong>";
                createNotification($mentioned, 'mention', $text, $linkToChat ?? 'chatbox.php');
            }
        }
    }
}