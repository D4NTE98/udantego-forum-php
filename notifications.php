<?php
session_start();
require_once 'include/db.php';

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

$username = $_SESSION['username'];

$pdo->prepare("UPDATE forum_notifications SET is_read = 1 WHERE username = :username")
    ->execute(['username' => $username]);

$stmt = $pdo->prepare("SELECT * FROM forum_notifications WHERE username = :username ORDER BY created_at DESC");
$stmt->execute(['username' => $username]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>uDantego.pl - Lista powiadomień</title>
    <link rel="stylesheet" href="assets/styles/style-notifications.css">
</head>
<body>
<?php include 'include/header.php'; ?>

<div class="notifications-container">
    <h2>Twoje Powiadomienia</h2>
    <?php foreach ($notifications as $n): ?>
        <div class="notification-item <?= $n['is_read'] ? 'read' : 'unread' ?>">
            <a href="<?= htmlspecialchars($n['url'] ?? '#') ?>">
                <?= htmlspecialchars($n['message']) ?>
                <span class="time"><?= date('d.m.Y H:i', strtotime($n['created_at'])) ?></span>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<?php include 'include/footer.php'; ?>
</body>
</html>