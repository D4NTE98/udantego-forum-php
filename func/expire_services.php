<?php
require_once 'include/db.php';

$now = date('Y-m-d H:i:s');

$stmt = $pdo->query("SELECT * FROM forum_services WHERE expires_at < '$now'");
$expired = $stmt->fetchAll();

foreach ($expired as $row) {
    $pdo->prepare("UPDATE forum_users SET account_type = 'user' WHERE id = ?")->execute([$row['user_id']]);
    $pdo->prepare("DELETE FROM forum_services WHERE id = ?")->execute([$row['id']]);
}
