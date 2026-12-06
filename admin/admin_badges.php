<?php
session_start();
require_once '../include/db.php';

// Sprawdzenie uprawnień admina
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$stmt = $pdo->prepare("SELECT account_type FROM forum_users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!in_array($user['account_type'], ['admin', 'owner', 'creator'])) {
    header('Location: ../index.php');
    exit;
}

// Pobieranie wszystkich odznak
$stmt = $pdo->query("SELECT * FROM forum_badges ORDER BY id DESC");
$badges = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Pobranie listy użytkowników
$usersStmt = $pdo->query("SELECT id, username FROM forum_users ORDER BY username ASC");
$users = $usersStmt->fetchAll(PDO::FETCH_ASSOC);

// Przypisanie odznaki użytkownikowi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_badge'])) {
    $user_id = $_POST['user_id'];
    $badge_id = $_POST['badge_id'];

    // Sprawdzenie, czy użytkownik już ma tę odznakę
    $checkStmt = $pdo->prepare("SELECT * FROM forum_user_badges WHERE user_id = ? AND badge_id = ?");
    $checkStmt->execute([$user_id, $badge_id]);

    if ($checkStmt->rowCount() == 0) {
        $assignStmt = $pdo->prepare("INSERT INTO forum_user_badges (user_id, badge_id) VALUES (?, ?)");
        $assignStmt->execute([$user_id, $badge_id]);
        $message = "Odznaka została przypisana!";
    } else {
        $message = "Użytkownik już posiada tę odznakę.";
    }
}

// Usuwanie przypisanej odznaki
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_badge'])) {
    $user_id = $_POST['user_id'];
    $badge_id = $_POST['badge_id'];

    $deleteStmt = $pdo->prepare("DELETE FROM forum_user_badges WHERE user_id = ? AND badge_id = ?");
    $deleteStmt->execute([$user_id, $badge_id]);

    $message = "Odznaka została usunięta.";
}

// Pobranie przypisanych odznak
$assignedStmt = $pdo->query("
    SELECT ub.user_id, u.username, b.name AS badge_name, b.icon, b.id AS badge_id 
    FROM forum_user_badges ub
    JOIN forum_users u ON ub.user_id = u.id
    JOIN forum_badges b ON ub.badge_id = b.id
    ORDER BY u.username
");
$assignedBadges = $assignedStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Zarządzanie odznakami</title>
    <link rel="stylesheet" href="../assets/styles/style-admin.css">
</head>
<body>
    <div class="admin-content">
        <h2>Zarządzanie odznakami</h2>

        <!-- Formularz dodawania nowej odznaki -->
        <div class="admin-form">
            <h3>Dodaj nową odznakę</h3>
            <form action="func/admin_add_badge.php" method="POST" enctype="multipart/form-data">
                <label for="name">Nazwa odznaki:</label>
                <input type="text" name="name" id="name" required>

                <label for="description">Opis:</label>
                <textarea name="description" id="description" required></textarea>

                <label for="icon">Ikona odznaki:</label>
                <input type="file" name="icon" id="icon" accept="image/*" required>

                <label for="criteria">Kryterium przyznania:</label>
                <select name="criteria" id="criteria">
                    <option value="posts">Liczba postów</option>
                    <option value="activity">Aktywność (dni zalogowane)</option>
                    <option value="membership">Staż na forum</option>
                    <option value="custom">Przyznawana ręcznie</option>
                </select>

                <label for="threshold">Próg (jeśli dotyczy):</label>
                <input type="number" name="threshold" id="threshold">

                <label>
                    <input type="checkbox" name="is_manual"> Przyznawana ręcznie
                </label>

                <button type="submit">Dodaj odznakę</button>
            </form>
        </div>

        <!-- Lista odznak -->
        <h3>Lista odznak</h3>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Ikona</th>
                    <th>Nazwa</th>
                    <th>Opis</th>
                    <th>Kryterium</th>
                    <th>Próg</th>
                    <th>Akcje</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($badges as $badge): ?>
                    <tr>
                        <td><img src="../<?php echo htmlspecialchars($badge['icon']); ?>" width="40"></td>
                        <td><?php echo htmlspecialchars($badge['name']); ?></td>
                        <td><?php echo htmlspecialchars($badge['description']); ?></td>
                        <td><?php echo htmlspecialchars($badge['criteria']); ?></td>
                        <td><?php echo $badge['threshold'] ?: '-'; ?></td>
                        <td>
                            <a href="func/admin_delete_badge.php?id=<?php echo $badge['id']; ?>" class="small-button delete-button">Usuń</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="admin-content">
        <h2>Zarządzanie odznakami</h2>

        <?php if (isset($message)): ?>
            <p class="admin-message"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>

        <h3>Przypisz odznakę użytkownikowi</h3>
        <form method="POST" class="admin-form">
            <label for="user_id">Wybierz użytkownika:</label>
            <select name="user_id" required>
                <?php foreach ($users as $user): ?>
                    <option value="<?php echo $user['id']; ?>"><?php echo htmlspecialchars($user['username']); ?></option>
                <?php endforeach; ?>
            </select>

            <label for="badge_id">Wybierz odznakę:</label>
            <select name="badge_id" required>
                <?php foreach ($badges as $badge): ?>
                    <option value="<?php echo $badge['id']; ?>">
                        <?php echo htmlspecialchars($badge['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" name="assign_badge">Przypisz odznakę</button>
        </form>

        <h3>Aktualnie przypisane odznaki</h3>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Użytkownik</th>
                    <th>Odznaka</th>
                    <th>Akcja</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($assignedBadges as $assigned): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($assigned['username']); ?></td>
                        <td>
                            <img src="<?php echo htmlspecialchars($assigned['icon']); ?>" width="16" height="16" 
                                 alt="<?php echo htmlspecialchars($assigned['badge_name']); ?>">
                            <?php echo htmlspecialchars($assigned['badge_name']); ?>
                        </td>
                        <td>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="user_id" value="<?php echo $assigned['user_id']; ?>">
                                <input type="hidden" name="badge_id" value="<?php echo $assigned['badge_id']; ?>">
                                <button type="submit" name="remove_badge" class="small-button delete-button">
                                    Usuń
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>