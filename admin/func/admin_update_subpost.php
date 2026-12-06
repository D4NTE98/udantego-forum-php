<?php
session_start();
require_once '../../include/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Brak dostępu']);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data['id']) || !isset($data['content'])) {
    echo json_encode(['success' => false, 'message' => 'Brak wymaganych danych']);
    exit;
}

$id = $data['id'];
$content = trim($data['content']);

$query = "UPDATE forum_subposts SET content = :content WHERE id = :id";
$stmt = $pdo->prepare($query);

if ($stmt->execute(['content' => $content, 'id' => $id])) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Błąd podczas aktualizacji']);
}
?>
