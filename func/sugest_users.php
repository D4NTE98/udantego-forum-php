<?php
require_once '../include/db.php';

$q = $_GET['q'] ?? '';

if (strlen($q) < 2) {
    echo json_encode([]);
    exit;
}

$stmt = $pdo->prepare("SELECT username FROM forum_users WHERE username LIKE :q LIMIT 5");
$stmt->execute(['q' => $q . '%']);

$usernames = $stmt->fetchAll(PDO::FETCH_COLUMN);
echo json_encode($usernames);