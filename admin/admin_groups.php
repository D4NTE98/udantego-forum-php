<?php
require_once '../include/db.php'; // Połączenie z bazą
session_start();

// Sprawdzenie uprawnień admina
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

// Pobranie grup z bazy
$stmt = $pdo->query("SELECT * FROM forum_groups ORDER BY permission_level DESC");
$groups = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Pobranie użytkowników do przypisywania grup
$stmtUsers = $pdo->query("SELECT id, username FROM forum_users ORDER BY username ASC");
$users = $stmtUsers->fetchAll(PDO::FETCH_ASSOC);

// Obsługa dodawania grupy
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_group'])) {
    $name = $_POST['name'];
    $permission_level = $_POST['permission_level'];
    $category = $_POST['category'];

    $stmt = $pdo->prepare("INSERT INTO forum_groups (name, permission_level, users, category) VALUES (?, ?, '', ?)");
    $stmt->execute([$name, $permission_level, $category]);

    header("Location: admin_groups.php");
    exit();
}

// Obsługa edycji grupy
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_group'])) {
    $id = $_POST['group_id'];
    $name = $_POST['name'];
    $permission_level = $_POST['permission_level'];
    $category = $_POST['category'];

    $stmt = $pdo->prepare("UPDATE forum_groups SET name=?, permission_level=?, category=? WHERE id=?");
    $stmt->execute([$name, $permission_level, $category, $id]);

    header("Location: admin_groups.php");
    exit();
}

// Obsługa usuwania grupy
if (isset($_GET['delete_group'])) {
    $id = $_GET['delete_group'];
    $stmt = $pdo->prepare("DELETE FROM forum_groups WHERE id=?");
    $stmt->execute([$id]);

    header("Location: admin_groups.php");
    exit();
}

// Obsługa przypisywania użytkownika do grupy
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_user'])) {
    $user_id = $_POST['user_id'];
    $group_id = $_POST['group_id'];

    // Pobranie obecnej grupy użytkownika
    $stmt = $pdo->prepare("SELECT users FROM forum_groups WHERE id=?");
    $stmt->execute([$group_id]);
    $group = $stmt->fetch(PDO::FETCH_ASSOC);

    $users = $group['users'] ? explode(',', $group['users']) : [];
    if (!in_array($user_id, $users)) {
        $users[] = $user_id;
        $updated_users = implode(',', $users);

        $stmt = $pdo->prepare("UPDATE forum_groups SET users=? WHERE id=?");
        $stmt->execute([$updated_users, $group_id]);
    }

    header("Location: admin_groups.php");
    exit();
}

?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Zarządzanie grupami</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../assets/styles/style-admin.css">
</head>
<body>
    <div class="admin-content">
        <h2>Zarządzanie grupami</h2>
        <!-- Formularz dodawania grupy -->
        <h3>Dodaj nową grupę</h3>
        <form method="POST">
            <input type="text" name="name" placeholder="Nazwa grupy" required>
            <input type="number" name="permission_level" placeholder="Poziom uprawnień" required>
            <select name="category" required>
                <option value="Administracyjne">Administracyjne</option>
                <option value="Serwerowe">Serwerowe</option>
                <option value="Forumowe">Forumowe</option>
                <option value="Premium">Premium</option>
                <option value="Podstawowe">Podstawowe</option>
            </select>
            <button type="submit" name="add_group">Dodaj grupę</button>
        </form>

        <!-- Lista grup -->
        <h3>Lista grup</h3>
        <table border="1">
            <tr>
                <th>Nazwa</th>
                <th>Poziom</th>
                <th>Kategoria</th>
                <th>Akcje</th>
            </tr>
            <?php foreach ($groups as $group): ?>
            <tr>
                <td><?php echo htmlspecialchars($group['name']); ?></td>
                <td><?php echo htmlspecialchars($group['permission_level']); ?></td>
                <td><?php echo htmlspecialchars($group['category']); ?></td>
                <td>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="group_id" value="<?php echo $group['id']; ?>">
                        <input type="text" name="name" value="<?php echo htmlspecialchars($group['name']); ?>" required>
                        <input type="number" name="permission_level" value="<?php echo $group['permission_level']; ?>" required>
                        <select name="category">
                            <option value="Administracyjne" <?php if ($group['category'] == 'Administracyjne') echo 'selected'; ?>>Administracyjne</option>
                            <option value="Serwerowe" <?php if ($group['category'] == 'Serwerowe') echo 'selected'; ?>>Serwerowe</option>
                            <option value="Forumowe" <?php if ($group['category'] == 'Forumowe') echo 'selected'; ?>>Forumowe</option>
                            <option value="Premium" <?php if ($group['category'] == 'Premium') echo 'selected'; ?>>Premium</option>
                            <option value="Podstawowe" <?php if ($group['category'] == 'Podstawowe') echo 'selected'; ?>>Podstawowe</option>
                        </select>
                        <button type="submit" name="edit_group">Zapisz</button>
                    </form>
                    <a href="admin_groups.php?delete_group=<?php echo $group['id']; ?>" onclick="return confirm('Na pewno usunąć?')">Usuń</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>

        <!-- Przypisanie użytkownika do grupy -->
        <h3>Przypisz użytkownika do grupy</h3>
        <form method="POST">
            <select name="user_id" required>
                <?php foreach ($users as $user): ?>
                    <option value="<?php echo $user['id']; ?>"><?php echo htmlspecialchars($user['username']); ?></option>
                <?php endforeach; ?>
            </select>
            <select name="group_id" required>
                <?php foreach ($groups as $group): ?>
                    <option value="<?php echo $group['id']; ?>"><?php echo htmlspecialchars($group['name']); ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" name="assign_user">Przypisz</button>
        </form>
    </div>
</body>
</html>
