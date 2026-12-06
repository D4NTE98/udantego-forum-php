<?php
session_start();
require_once 'include/db.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add'])) {
        $tag = trim($_POST['tag']);
        $color = trim($_POST['color']);
        $pdo->prepare("INSERT INTO forum_tags (name, color) VALUES (?, ?)")->execute([$tag, $color]);
    }

    if (isset($_POST['delete'])) {
        $id = (int)$_POST['id'];
        $pdo->prepare("DELETE FROM forum_tags WHERE id = ?")->execute([$id]);
    }
}

$tags = $pdo->query("SELECT * FROM forum_tags ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Zarządzanie tagami</title>
    <link rel="stylesheet" href="assets/styles/style-admin.css">
</head>
<body>
    <h2>Tagi</h2>
    <form method="POST">
        <input type="text" name="tag" placeholder="Nazwa tagu" required>
        <input type="color" name="color" value="#ff0000">
        <button name="add">Dodaj tag</button>
    </form>

    <ul>
        <?php foreach ($tags as $tag): ?>
            <li>
                <span style="color: <?= htmlspecialchars($tag['color']) ?>;">#<?= htmlspecialchars($tag['name']) ?></span>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="id" value="<?= $tag['id'] ?>">
                    <button name="delete">Usuń</button>
                </form>
            </li>
        <?php endforeach; ?>
    </ul>
</body>
</html>