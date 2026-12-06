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

// Sortowanie
$allowedSorts = ['registration_date', 'reputation', 'post_count'];
$sort = in_array($_GET['sort'] ?? '', $allowedSorts) ? $_GET['sort'] : 'registration_date';

// Wyszukiwanie
$search = trim($_GET['search'] ?? '');

$query = "
    SELECT 
        u.id, u.username, u.avatar, u.account_type, u.registration_date, 
        u.reputation, u.location, u.last_visit, u.is_accepted,
        g.visualName, g.style,
        (SELECT COUNT(*) FROM forum_posts p WHERE p.user_id = u.id) AS post_count
    FROM forum_users u
    LEFT JOIN forum_groups g ON u.account_type = g.name
    WHERE 1
";

$params = [];

if ($search !== '') {
    $query .= " AND u.username LIKE :search";
    $params['search'] = "%$search%";
}

$query .= " ORDER BY $sort DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>uDantego.pl - Lista użytkowników</title>
    <link rel="stylesheet" href="assets/styles/style-users.css">
</head>
<body>
<?php include 'include/header.php'; ?>

<div class="users-container">
    <h2>Lista użytkowników</h2>

    <!-- Filtry -->
    <form method="GET" class="users-filters">
        <input type="text" name="search" placeholder="Szukaj użytkownika..." value="<?= htmlspecialchars($search) ?>">
        <select name="sort">
            <option value="registration_date" <?= $sort === 'registration_date' ? 'selected' : '' ?>>Data rejestracji</option>
            <option value="reputation" <?= $sort === 'reputation' ? 'selected' : '' ?>>Reputacja</option>
            <option value="post_count" <?= $sort === 'post_count' ? 'selected' : '' ?>>Liczba postów</option>
        </select>
        <button type="submit">Szukaj</button>
    </form>

    <div class="users-grid">
        <?php foreach ($users as $user): ?>
            <div class="user-card">
                <div class="avatar-wrapper">
                    <img src="<?= htmlspecialchars($user['avatar'] ?: 'assets/img/default-avatar.jpg') ?>" alt="Avatar" class="user-avatar">
                </div>
                <div class="user-info">
                    <div class="user-username">
                        <?= renderUsername($pdo, $user['username']) ?>
                    </div>
                    <div class="user-account-type">
                        <?= renderGroup($pdo, $user['account_type']) ?>
                    </div>
                    <p class="user-registration-date">
                        Zarejestrowany: <?= date('d-m-Y', strtotime($user['registration_date'])) ?>
                    </p>
                    <p class="user-extra">
                        🔥 Reputacja: <?= (int)$user['reputation'] ?><br>
                        ✍️ Posty: <?= (int)$user['post_count'] ?><br>
                        🌍 Lokalizacja: <?= htmlspecialchars($user['location'] ?: 'Nie podano') ?><br>
                        ⏱️ Ostatnia wizyta: <?= $user['last_visit'] ? date('d-m-Y H:i', strtotime($user['last_visit'])) : 'Brak danych' ?><br>
                        ✅ Zaakceptowany: <?= $user['is_accepted'] ? 'Tak' : 'Nie' ?>
                    </p>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php include 'include/footer.php'; ?>
</body>
</html>
