<?php
/*
    @project: d4tech-forum
    @author: Maciej "D4NTE" W.
    @perms: Nie zezwalam na wykorzystywanie mojego kodu bez mojej zgody.
    @file: admin/func/admin_update_subcategory.php
*/
session_start();
require_once '../../include/db.php';

$data = json_decode(file_get_contents("php://input"), true);
$id = (int)$data['id'];
$name = trim($data['name']);
$parent_id = !empty($data['parent_id']) ? (int)$data['parent_id'] : null;

$stmt = $pdo->prepare("UPDATE forum_subcategories SET name = :name, parent_id = :parent_id WHERE id = :id");
$success = $stmt->execute([
    'name' => $name,
    'parent_id' => $parent_id,
    'id' => $id
]);

echo json_encode(['success' => $success]);