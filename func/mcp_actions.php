<?php
session_start();
require_once '../include/db.php';

if (!isset($_SESSION['account_type']) || !in_array($_SESSION['account_type'], ['mod', 'admin', 'owner', 'creator'])) {
    echo json_encode(['success' => false, 'message' => 'Brak dostępu']);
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

function logModerationAction($pdo, $moderator, $action, $target_id = null, $target_type = null) {
    $stmt = $pdo->prepare("
        INSERT INTO forum_moderation_logs (moderator, action, target_id, target_type)
        VALUES (:moderator, :action, :target_id, :target_type)
    ");
    $stmt->execute([
        'moderator' => $moderator,
        'action' => $action,
        'target_id' => $target_id,
        'target_type' => $target_type
    ]);
}
