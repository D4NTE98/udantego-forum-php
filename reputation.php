<?php
session_start();
require_once 'include/db.php';

header('Content-Type: application/json');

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

if (!isset($_SESSION['username'])) {
    http_response_code(403);
    header("Location: index.php");
    echo json_encode(['status' => 'error', 'message' => 'Musisz być zalogowany.']);
    exit();
}

$from_username = $_SESSION['username'];
$to_username = trim($_POST['to_username'] ?? '');
$post_id = (int)($_POST['post_id'] ?? 0);
$post_type = ($_POST['post_type'] === 'subpost') ? 'subpost' : 'post';

if (empty($to_username) || $post_id === 0 || $from_username === $to_username) {
    http_response_code(400);
    header("Location: index.php");
    echo json_encode(['status' => 'error', 'message' => 'Nieprawidłowe dane.']);
    exit();
}

$stmt = $pdo->prepare("SELECT id FROM forum_reputation_logs WHERE from_username = :from AND post_type = :type AND post_id = :pid");
$stmt->execute([
    'from' => $from_username,
    'type' => $post_type,
    'pid'  => $post_id
]);

if ($stmt->fetch()) {
    http_response_code(409);
    echo json_encode(['status' => 'error', 'message' => 'Już oceniłeś ten post.']);
    header("Location: /post.php?post_id=$post_id");
    return;
}

$pdo->beginTransaction();

try {
    $stmt = $pdo->prepare("UPDATE forum_users SET reputation = reputation + 1 WHERE username = :to");
    $stmt->execute(['to' => $to_username]);

    $stmt = $pdo->prepare("INSERT INTO forum_reputation_logs (from_username, to_username, post_type, post_id) VALUES (:from, :to, :type, :pid)");
    $stmt->execute([
        'from' => $from_username,
        'to'   => $to_username,
        'type' => $post_type,
        'pid'  => $post_id
    ]);

    $pdo->commit();
    echo json_encode(['status' => 'success', 'message' => 'Reputacja dodana!']);
    header("Location: /post.php?post_id=$post_id");
} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Błąd serwera.']);
    header("Location: /post.php?post_id=$post_id");
}
?>