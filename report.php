<?php
session_start();
require_once 'include/db.php';
require_once 'func/groups.php';

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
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

$allowed_types = ['post', 'subpost'];
$target_type = $_GET['type'] ?? '';
$target_id = (int)($_GET['id'] ?? 0);

if (!in_array($target_type, $allowed_types) || $target_id <= 0) {
    die("Nieprawidłowy typ zgłoszenia lub ID.");
}

$report_sent = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reason = trim($_POST['reason'] ?? '');
    if ($reason !== '') {
        $stmt = $pdo->prepare("INSERT INTO forum_reports (reported_by, target_type, target_id, reason, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([$_SESSION['username'], $target_type, $target_id, $reason]);
        $report_sent = true;
    } else {
        $error = "Proszę podać powód zgłoszenia.";
    }
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8" />
    <title>yDantego.pl - Zgłoś treść</title>
    <link rel="stylesheet" href="assets/styles/style-report.css" />
</head>
<body>
<div class="report-box">
    <?php if ($report_sent): ?>
        <h2>Dziękujemy za zgłoszenie</h2>
        <p>Twoje zgłoszenie zostało przesłane do moderacji.</p>
        <a href="post.php?post_id=<?= ($target_type === 'post') ? $target_id : getPostIdForSubpost($pdo, $target_id) ?>" class="btn btn-green" style="margin-top:20px;">Powrót do tematu</a>
    <?php else: ?>
        <h2>Zgłoś treść</h2>
        <?php if (!empty($error)): ?>
            <p class="error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>
        <form method="POST" autocomplete="off">
            <label for="reason">Powód zgłoszenia:</label>
            <textarea id="reason" name="reason" required placeholder="Opisz powód zgłoszenia..."></textarea>
            <button type="submit">Wyślij zgłoszenie</button>
        </form>
    <?php endif; ?>
</div>
</body>
</html>

<?php
function getPostIdForSubpost($pdo, $subpost_id) {
    $stmt = $pdo->prepare("SELECT post_id FROM forum_subposts WHERE id = ?");
    $stmt->execute([$subpost_id]);
    $post_id = $stmt->fetchColumn();
    return $post_id ?: 1;
}
?>