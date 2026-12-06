<?php
session_start();
require_once '../include/db.php';

if (!isset($_SESSION['username'])) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare("SELECT account_type FROM forum_users WHERE username = :username");
$stmt->execute(['username' => $_SESSION['username']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || !in_array($user['account_type'], ['mod', 'admin', 'owner', 'creator'])) {
    header('Location: index.php');
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$id = $data['id'] ?? null;
$action = $data['action'] ?? null;
$days = $data['days'] ?? null;

if (!$id || !$action) {
    echo json_encode(['success' => false, 'message' => 'Brak wymaganych danych']);
    exit;
}

switch ($action) {
    case 'hide':
        $stmt = $pdo->prepare("UPDATE forum_posts SET status = 'hidden' WHERE id = :id");
        break;
    case 'archive':
        $stmt = $pdo->prepare("UPDATE forum_posts SET status = 'archived' WHERE id = :id");
        break;
    case 'trash':
        $stmt = $pdo->prepare("UPDATE forum_posts SET status = 'trash' WHERE id = :id");
        break;
    case 'schedule_delete':
        if (!$days || !is_numeric($days)) {
            echo json_encode(['success' => false, 'message' => 'Niepoprawna liczba dni']);
            exit;
        }
        $deleteAt = date('Y-m-d H:i:s', strtotime("+$days days"));
        $stmt = $pdo->prepare("UPDATE forum_posts SET delete_at = :delete_at WHERE id = :id");
        $stmt->bindParam(':delete_at', $deleteAt);
        break;
    case 'delete_chat':
        $stmt = $pdo->prepare("DELETE FROM forum_chat WHERE id = :id");
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Nieznana akcja']);
        exit;
}

$stmt->bindParam(':id', $id);
$success = $stmt->execute();

echo json_encode(['success' => $success, 'message' => $success ? 'Operacja wykonana pomyślnie' : 'Błąd operacji']);
