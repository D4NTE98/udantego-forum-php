<?php
session_start();
require_once '../include/db.php'; 

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'];
    $content = $_POST['content'];
    $type = $_POST['type'];
    $icon = $_POST['icon'];
    $author = $_SESSION['username'];

    $stmt = $pdo->prepare("INSERT INTO forum_announcements (title, content, author, type, icon) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$title, $content, $author, $type, $icon]);
    header("Location: admin_announcements.php");
    exit;
}

$stmt = $pdo->query("SELECT * FROM forum_announcements ORDER BY created_at DESC");
$announcements = $stmt->fetchAll();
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
        <h2>Panel ogłoszeń</h2>
        <form method="POST">
            <input type="text" name="title" placeholder="Tytuł" required><br>
            <textarea name="content" placeholder="Treść ogłoszenia" required></textarea><br>
            <select name="type">
                <option value="info">ℹ️ Informacja</option>
                <option value="update">🔧 Aktualizacja</option>
                <option value="warning">⚠️ Ostrzeżenie</option>
                <option value="event">🎉 Wydarzenie</option>
            </select><br>
            <input type="text" name="icon" placeholder="Klasa ikony FontAwesome (opcjonalna)"><br>
            <button type="submit">Dodaj ogłoszenie</button>
        </form>

        <hr>

        <h3>Lista ogłoszeń</h3>
        <ul>
        <?php foreach ($announcements as $a): ?>
            <li>
                <strong>[<?= $a['type'] ?>]</strong> <?= htmlspecialchars($a['title']) ?> - <?= $a['author'] ?> (<?= $a['created_at'] ?>)
            </li>
        <?php endforeach; ?>
        </ul>
    </div>
</body>
</html>