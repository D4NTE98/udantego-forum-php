<?php
/*
    @project: d4tech-forum
    @author: Maciej "D4NTE" W.
    @perms: Nie zezwalam na wykorzystywanie mojego kodu bez mojej zgody.
    @file: admin/func/admin_update_user.php
*/
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false]);
    exit;
}

require_once '../../include/db.php';

$data = json_decode(file_get_contents('php://input'), true);

if (isset($data['id'], $data['username'], $data['email'], $data['role'])) {
    $newUsername = $data['username'];
    $newEmail = $data['email'];
    $newRole = $data['role'];
    $newPassword = !empty($data['password']) ? password_hash($data['password'], PASSWORD_BCRYPT) : null;

    if ($newPassword) {
        $stmt = $pdo->prepare("UPDATE forum_users SET username = :username, email = :email, role = :role, password = :password WHERE id = :id");
        $stmt->execute([
            'username' => $newUsername,
            'email' => $newEmail,
            'role' => $newRole,
            'password' => $newPassword,
            'id' => $data['id']
        ]);
    } else {
        $stmt = $pdo->prepare("UPDATE forum_users SET username = :username, email = :email, role = :role WHERE id = :id");
        $stmt->execute([
            'username' => $newUsername,
            'email' => $newEmail,
            'role' => $newRole,
            'id' => $data['id']
        ]);
    }

    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false]);
}
exit;
