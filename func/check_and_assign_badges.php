<?php
require_once '../include/db.php';

function assignBadges($user_id) {
    global $pdo;

    // Pobranie liczby postów użytkownika
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM forum_posts WHERE author_id = ?");
    $stmt->execute([$user_id]);
    $post_count = $stmt->fetchColumn();

    // Pobranie daty rejestracji
    $stmt = $pdo->prepare("SELECT registration_date FROM forum_users WHERE id = ?");
    $stmt->execute([$user_id]);
    $registration_date = $stmt->fetchColumn();
    $membership_days = (time() - strtotime($registration_date)) / 86400;

    // Pobranie wszystkich dostępnych odznak
    $stmt = $pdo->query("SELECT * FROM forum_badges WHERE is_manual = 0");
    $badges = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($badges as $badge) {
        $shouldAssign = false;

        switch ($badge['criteria']) {
            case 'posts':
                if ($post_count >= $badge['threshold']) {
                    $shouldAssign = true;
                }
                break;
            case 'membership':
                if ($membership_days >= $badge['threshold']) {
                    $shouldAssign = true;
                }
                break;
        }

        if ($shouldAssign) {
            // Sprawdzenie, czy użytkownik już posiada tę odznakę
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM forum_user_badges WHERE user_id = ? AND badge_id = ?");
            $stmt->execute([$user_id, $badge['id']]);
            $alreadyHasBadge = $stmt->fetchColumn();

            if (!$alreadyHasBadge) {
                // Przypisanie odznaki
                $stmt = $pdo->prepare("INSERT INTO forum_user_badges (user_id, badge_id) VALUES (?, ?)");
                $stmt->execute([$user_id, $badge['id']]);
            }
        }
    }
}
?>