<?php

function addExp($userId, $amount, $pdo) {
    $stmt = $pdo->prepare("SELECT level, exp FROM forum_users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    $newExp = $user['exp'] + $amount;
    $required = $user['level'] * 100;

    if ($newExp >= $required) {
        $newExp -= $required;
        $user['level']++;
    }

    $update = $pdo->prepare("UPDATE forum_users SET exp = ?, level = ? WHERE id = ?");
    $update->execute([$newExp, $user['level'], $userId]);
}
