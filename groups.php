<?php
session_start();
require_once 'include/db.php';
require_once 'func/groups.php';

$groupName = isset($_GET['group']) ? $_GET['group'] : '';

if (empty($groupName)) {
    die('Nie podano grupy.');
}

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

// Pobierz dane grupy
$stmt = $pdo->prepare("SELECT * FROM forum_groups WHERE name = :group_name");
$stmt->execute(['group_name' => $groupName]);
$group = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$group) {
    die('Nie znaleziono takiej grupy.');
}

// Pobierz użytkowników z tej grupy lub mających tę grupę w additional_groups
$stmt = $pdo->prepare("
    SELECT * FROM forum_users 
    WHERE account_type = :group_name 
    OR FIND_IN_SET(:group_name, additional_groups) > 0
    ORDER BY username ASC
");
$stmt->execute(['group_name' => $groupName]);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Grupa: <?= htmlspecialchars($group['visualName']) ?> – uDantego.pl</title>
    <link rel="stylesheet" href="assets/styles/style-groups.css">
</head>
<body>
<?php include 'include/header.php'; ?>

<div class="group-container">
    <h2>Grupa: <?= renderGroup($pdo, $group['name']) ?></h2>
    <p class="group-description">Liczba użytkowników: <?= count($users) ?></p>

    <div class="group-users">
        <?php if (count($users) === 0): ?>
            <p>Brak użytkowników w tej grupie.</p>
        <?php else: ?>
            <ul class="group-user-list">
                <?php foreach ($users as $user): ?>
                    <li>
                        <a href="profile.php?username=<?= urlencode($user['username']) ?>">
                            <?= renderUsername($pdo, $user['username']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>

<?php include 'include/footer.php'; ?>
</body>
</html>
