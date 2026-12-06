<?php
require_once './include/db.php';

function renderGroup(PDO $pdo, string $groupName): string {
    $stmt = $pdo->prepare("SELECT name, visualName, style, icon, icon_animation FROM forum_groups WHERE name = :group");
    $stmt->execute(['group' => $groupName]);
    $group = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$group) return htmlspecialchars($groupName);

    $icon = $group['icon'] ? "<i class=\"" . htmlspecialchars($group['icon']) . " " . htmlspecialchars($group['icon_animation']) . "\"></i> " : '';
    $visualName = htmlspecialchars($group['visualName']);
    $style = htmlspecialchars($group['style']);
    $encodedGroup = urlencode($group['name']);

    return "<a href=\"groups.php?group={$encodedGroup}\" class=\"group-link\" style=\"$style\">$icon$visualName</a>";
}
function renderUsername(PDO $pdo, string $username): string {
    $stmt = $pdo->prepare("SELECT u.username, g.style, g.icon, g.icon_animation FROM forum_users u 
        LEFT JOIN forum_groups g ON u.account_type = g.name 
        WHERE u.username = :username");
    $stmt->execute(['username' => $username]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$data) return htmlspecialchars($username);

    $icon = $data['icon'] ? "<i class=\"" . htmlspecialchars($data['icon']) . " " . htmlspecialchars($data['icon_animation']) . "\"></i> " : '';
    $style = htmlspecialchars($data['style']);
    $encoded = urlencode($data['username']);

    return "<a href=\"profile.php?username=$encoded\" class=\"user-link\" style=\"$style\">$icon<strong>" . htmlspecialchars($data['username']) . "</strong></a>";
}
