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

$allowedSorts = ['ban_date', 'ban_until'];
$sort = in_array($_GET['sort'] ?? '', $allowedSorts) ? $_GET['sort'] : 'ban_date';

$search = trim($_GET['search'] ?? '');
$params = [];

$query = "
    SELECT 
        u.id, u.username, u.avatar, u.account_type, u.ban_by,
        u.ban_reason, u.ban_date, u.ban_until,
        g.visualName, g.style
    FROM forum_users u
    LEFT JOIN forum_groups g ON u.account_type = g.name
    WHERE u.isBanned = 1
";

if ($search !== '') {
    $query .= " AND u.username LIKE :search";
    $params['search'] = "%$search%";
}

$query .= " ORDER BY $sort DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$bannedUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>uDantego.pl - Lista banów</title>
    <link rel="stylesheet" href="assets/styles/style-bans.css">
</head>
<body>
<?php include 'include/header.php'; ?>

<div class="bans-container">
    <h2>Zbanowani użytkownicy</h2>

    <form method="GET" class="bans-filters">
        <input type="text" name="search" placeholder="Szukaj użytkownika..." value="<?= htmlspecialchars($search) ?>">
        <select name="sort">
            <option value="ban_date" <?= $sort === 'ban_date' ? 'selected' : '' ?>>Data bana</option>
            <option value="ban_end" <?= $sort === 'ban_until' ? 'selected' : '' ?>>Czas trwania</option>
        </select>
        <button type="submit">Filtruj</button>
    </form>

    <?php if (empty($bannedUsers)): ?>
        <p class="no-bans">Brak zbanowanych użytkowników.</p>
    <?php else: ?>
        <div class="bans-grid">
            <?php foreach ($bannedUsers as $user): ?>
                <div class="ban-card">
                    <div class="ban-avatar">
                        <img src="<?= htmlspecialchars($user['avatar'] ?: 'assets/img/default-avatar.jpg') ?>" alt="Avatar">
                    </div>
                    <div class="ban-info">
                        <div class="ban-username"><?= renderUsername($pdo, $user['username']) ?></div>
                        <div class="ban-group"><?= renderGroup($pdo, $user['account_type']) ?></div>
                        <div class="ban-date">📅 Zbanowano: <strong><?= date('d.m.Y H:i', strtotime($user['ban_date'])) ?></strong></div>
                        <div class="ban-end">⏳ Ban do: <strong><?= $user['ban_end'] ? date('d.m.Y H:i', strtotime($user['ban_until'])) : 'Na zawsze' ?></strong></div>
                        <div class="ban-by">👮 Zbanował: <?= $user['ban_by'] ? renderUsername($pdo, $user['ban_by']) : 'System' ?></div>
                        <div class="ban-reason">🚫 Powód: <span><?= htmlspecialchars($user['ban_reason'] ?: 'Nie podano') ?></span></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include 'include/footer.php'; ?>
</body>
</html>
