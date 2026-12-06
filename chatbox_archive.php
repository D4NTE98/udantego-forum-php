<?php
session_start();
require_once 'include/db.php';
require_once 'include/header.php';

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

$search = isset($_GET['q']) ? trim($_GET['q']) : '';
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>uDantego.pl - Archiwum Chatboxa</title>
    <link rel="stylesheet" href="assets/styles/style-chatbox-archive.css">
</head>
<body>
<div class="archive-container">
    <h2>Archiwum Chatboxa</h2>

    <form method="get" class="archive-search">
        <input type="text" name="q" placeholder="Szukaj wiadomości..." value="<?= htmlspecialchars($search) ?>">
        <button type="submit">Szukaj</button>
    </form>

    <div class="archive-messages">
        <?php include 'fetch_messages.php'; ?>
    </div>
</div>

<?php include 'include/footer.php'; ?>
</body>
</html>