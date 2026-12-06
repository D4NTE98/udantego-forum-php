<?php
session_start();
include_once '../include/db.php';

function renderUserBadges(PDO $pdo, int $userId): string {
    $stmt = $pdo->prepare("
        SELECT b.name, b.icon, b.description
        FROM forum_user_badges ub
        JOIN forum_badges b ON ub.badge_id = b.id
        WHERE ub.user_id = :id
    ");
    $stmt->execute(['id' => $userId]);
    $badges = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $html = '<div class="user-badges">';
    foreach ($badges as $b) {
        $html .= "<span class='badge' title='" . htmlspecialchars($b['description']) . "'>
                    <img src='" . htmlspecialchars($b['icon']) . "' alt='" . htmlspecialchars($b['name']) . "'>
                  </span>";
    }
    $html .= '</div>';
    return $html;
}

function checkAndAwardBadges(PDO $pdo, int $userId) {
    $stmt = $pdo->prepare("
        SELECT id, username, created_at, post_count, last_login
        FROM forum_users
        WHERE id = :id
    ");
    $stmt->execute(['id' => $userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) return;

    $daysOnForum = floor((time() - strtotime($user['created_at'])) / 86400);

    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT DATE(login_date)) as active_days
        FROM forum_logins
        WHERE user_id = :id AND login_date >= DATE_SUB(NOW(), INTERVAL 60 DAY)
    ");
    $stmt->execute(['id' => $userId]);
    $activity = $stmt->fetchColumn();

    $badgesStmt = $pdo->query("SELECT * FROM forum_badges WHERE is_custom = 0");
    $badges = $badgesStmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($badges as $badge) {
        $earned = false;

        switch ($badge['condition_type']) {
            case 'posts':
                if ($user['post_count'] >= $badge['condition_value']) $earned = true;
                break;
            case 'days':
                if ($daysOnForum >= $badge['condition_value']) $earned = true;
                break;
            case 'activity':
                if ($activity >= $badge['condition_value']) $earned = true;
                break;
        }

        if ($earned) {
            $checkStmt = $pdo->prepare("SELECT 1 FROM forum_user_badges WHERE user_id = :uid AND badge_id = :bid");
            $checkStmt->execute(['uid' => $userId, 'bid' => $badge['id']]);

            if (!$checkStmt->fetch()) {
                $awardStmt = $pdo->prepare("INSERT INTO forum_user_badges (user_id, badge_id) VALUES (:uid, :bid)");
                $awardStmt->execute(['uid' => $userId, 'bid' => $badge['id']]);
            }
        }
    }
}

function getReputationTitle(PDO $pdo, int $reputation): string {
    $stmt = $pdo->prepare("
        SELECT title FROM forum_reputation_titles
        WHERE min_reputation <= :rep
        ORDER BY min_reputation DESC
        LIMIT 1
    ");
    $stmt->execute(['rep' => $reputation]);
    $title = $stmt->fetchColumn();
    return $title ?: 'Nowicjusz';
}

function renderUserProfileExtras(PDO $pdo, int $userId) {
    $stmt = $pdo->prepare("SELECT reputation FROM forum_users WHERE id = :id");
    $stmt->execute(['id' => $userId]);
    $reputation = (int) $stmt->fetchColumn();

    $title = getReputationTitle($pdo, $reputation);
    $badges = renderUserBadges($pdo, $userId);

    echo "<div class='user-extra'>";
    echo "<div class='reputation-title'>🏆 " . htmlspecialchars($title) . "</div>";
    echo $badges;
    echo "</div>";
}
?>