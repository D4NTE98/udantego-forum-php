<?php
/*
    @project: d4tech-forum
    @author: Maciej "D4NTE" W.
    @perms: Nie zezwalam na wykorzystywanie mojego kodu bez mojej zgody.
    @file: admin/func/admin_delete_subcategory.php
*/
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false]);
    exit;
}

require_once '../../include/db.php';

$data = json_decode(file_get_contents('php://input'), true);
if (isset($data['id'])) {
    $stmt = $pdo->prepare("DELETE FROM forum_subcategories WHERE id = :id");
    $success = $stmt->execute(['id' => $data['id']]);
    echo json_encode(['success' => $success]);
} else {
    echo json_encode(['success' => false]);
}
exit;
