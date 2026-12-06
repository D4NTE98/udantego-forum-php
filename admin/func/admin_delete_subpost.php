<?php
session_start();
require_once '../../include/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Brak dostępu']);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data['id'])) {
    echo json_encode(['success' => false, 'message' => 'Brak ID odpowiedzi']);
    exit;
}

$id = $data['id'];

$query = "DELETE FROM forum_subposts WHERE id = :id";
$stmt = $pdo->prepare($query);

if ($stmt->execute(['id' => $id])) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Błąd podczas usuwania odpowiedzi']);
}
?>
