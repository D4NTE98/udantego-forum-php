<?php
session_start();
require 'include/db.php';
require 'func/groups.php';
include 'include/header.php';

$badgesStmt = $pdo->query("SELECT * FROM forum_badges ORDER BY name ASC");
$badges = $badgesStmt->fetchAll(PDO::FETCH_ASSOC);

$userBadgesStmt = $pdo->query("
    SELECT ub.badge_id, u.username
    FROM forum_user_badges ub
    JOIN forum_users u ON ub.user_id = u.id
    ORDER BY u.username ASC
");
$userBadges = $userBadgesStmt->fetchAll(PDO::FETCH_ASSOC);

$badgeUsersMap = [];
foreach ($userBadges as $ub) {
    $badgeUsersMap[$ub['badge_id']][] = $ub['username'];
}
?>
<link rel="stylesheet" href="assets/styles/style-awards.css">

<div class="awards-wrapper">
    <h2>🎖 Odznaki forum</h2>

    <?php if (count($badges) === 0): ?>
        <p>Brak odznak w systemie.</p>
    <?php else: ?>
        <?php foreach ($badges as $badge): ?>
            <div class="badge-block">
                <div class="badge-header">
                    <i class="<?= htmlspecialchars($badge['icon']) ?> fa-fw badge-fa-icon"></i>
                    <div>
                        <h3><?= htmlspecialchars($badge['name']) ?></h3>
                        <p><?= htmlspecialchars($badge['description']) ?></p>
                    </div>
                </div>
                <div class="badge-users">
                    <?php if (!empty($badgeUsersMap[$badge['id']])): ?>
                        <?php foreach ($badgeUsersMap[$badge['id']] as $username): ?>
                            <?= renderUsername($pdo, $username) ?>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <span class="no-users">Brak posiadaczy tej odznaki.</span>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include 'include/footer.php'; ?>