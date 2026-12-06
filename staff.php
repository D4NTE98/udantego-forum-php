<?php
session_start();
require_once 'include/db.php';
require_once 'func/groups.php';

require_once 'include/check_ban.php';

$settingStmt = $pdo->query("SELECT setting_key, setting_value FROM forum_settings");
$settings = [];
while ($row = $settingStmt->fetch(PDO::FETCH_ASSOC)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

if (!empty($settings['techpause']) && $settings['techpause'] == 1 && basename($_SERVER['PHP_SELF']) !== 'techpause.php' && $_SESSION['account_type'] !== 'admin') {
    header("Location: techpause.php");
    exit;
}

$query = "
    SELECT 
        u.id, u.username, u.avatar, u.account_type, u.steam, u.discord,
        g.visualName, g.style, g.icon, g.icon_animation
    FROM forum_users u
    INNER JOIN forum_groups g ON u.account_type = g.name
    WHERE g.category = 'Administracyjne'
    ORDER BY g.permission_level DESC
";

$stmt = $pdo->query($query);
$staffMembers = $stmt->fetchAll(PDO::FETCH_ASSOC);

$staffDuties = [];
$dutiesQuery = $pdo->query("SELECT username, duty FROM forum_staffList");
while ($row = $dutiesQuery->fetch(PDO::FETCH_ASSOC)) {
    $staffDuties[$row['username']][] = $row['duty'];
}
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Administracja – uDantego.pl</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="assets/styles/style-staff.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

</head>
<body>
<?php include 'include/header.php'; ?>

<div class="staff-container">
    <h2>Administracja uDantego.pl</h2>

    <div class="staff-grid">
        <?php foreach ($staffMembers as $staff): ?>
            <div class="staff-card">
                <div class="staff-avatar">
                    <img src="<?= htmlspecialchars($staff['avatar'] ?: 'assets/img/default-avatar.jpg') ?>" alt="Avatar">
                </div>
            
                <div class="staff-info">
                    <div class="staff-username"><?= renderUsername($pdo, $staff['username']) ?></div>
                    <div class="staff-group"><?= renderGroup($pdo, $staff['account_type']) ?></div>
                    <?php if (!empty($staffDuties[$staff['username']])): ?>
                        <div class="staff-duties">
                            <h4>Obowiązki:</h4>
                            <ul>
                                <?php foreach ($staffDuties[$staff['username']] as $duty): ?>
                                    <li><?= htmlspecialchars($duty) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="staff-links">
                    <a href="pm.php?to=<?= urlencode($staff['username']) ?>" title="Wyślij wiadomość">
                        <i class="fas fa-envelope"></i>
                    </a>
                    <?php if (!empty($staff['steam'])): ?>
                        <a href="<?= htmlspecialchars($staff['steam']) ?>" target="_blank" title="Steam">
                            <i class="fab fa-steam"></i>
                        </a>
                    <?php endif; ?>
                    <?php if (!empty($staff['discord'])): ?>
                        <a href="javascript:void(0);" title="<?= htmlspecialchars($staff['discord']) ?>">
                            <i class="fab fa-discord"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php include 'include/footer.php'; ?>
</body>
</html>
