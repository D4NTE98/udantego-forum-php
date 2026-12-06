<?php
require_once './include/db.php';

function getUserGroupName($pdo, $user_id) {
    $stmt = $pdo->prepare("SELECT account_type FROM forum_users WHERE id = ?");
    $stmt->execute([$user_id]);
    return $stmt->fetchColumn();
}

function getUserPermissionLevel(PDO $pdo, int $userId): int {
    $stmt = $pdo->prepare("
        SELECT g.permission_level
        FROM forum_users u
        JOIN forum_groups g ON u.account_type = g.name
        WHERE u.id = :user_id
        LIMIT 1
    ");
    $stmt->execute(['user_id' => $userId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    return $result ? (int)$result['permission_level'] : 0;
}

function isUserInGroup($pdo, $user_id, $groupName) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM forum_users WHERE id = ? AND account_type = ?");
    $stmt->execute([$user_id, $groupName]);
    return $stmt->fetchColumn() > 0;
}

function hasPermission(PDO $pdo, int $userId, int $minLevel): bool {
    return getUserPermissionLevel($pdo, $userId) >= $minLevel;
}

function isModerator($pdo, $user_id) {
    return isUserInGroup($pdo, $user_id, 'Moderator');
}

function isJuniorAdmin($pdo, $user_id) {
    return isUserInGroup($pdo, $user_id, 'JuniorAdmin');
}

function isAdmin($pdo, $user_id) {
    return isUserInGroup($pdo, $user_id, 'Administrator');
}

function isOwner($pdo, $user_id) {
    return isUserInGroup($pdo, $user_id, 'Właściciel');
}

function isCreator($pdo, $user_id) {
    return isUserInGroup($pdo, $user_id, 'Twórca');
}