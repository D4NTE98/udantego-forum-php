<?php
session_start();
require '../include/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metoda niedozwolona']);
    exit;
}

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Brak uprawnień']);
    exit;
}

// Sprawdź uprawnienia
$stmt = $pdo->prepare("
    SELECT g.permission_level 
    FROM forum_users u
    JOIN forum_groups g ON u.account_type = g.name
    WHERE u.id = :uid
");
$stmt->execute(['uid' => $_SESSION['user_id']]);
$permission_level = (int)$stmt->fetchColumn();
if ($permission_level < 60) {
    echo json_encode(['success' => false, 'message' => 'Brak uprawnień']);
    exit;
}

// Walidacja danych
$post_id = (int)($_POST['post_id'] ?? 0);
$new_subcat_id = (int)($_POST['subcategory_id'] ?? 0);

if ($post_id <= 0 || $new_subcat_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Nieprawidłowe dane']);
    exit;
}

// Aktualizacja
$stmt = $pdo->prepare("UPDATE forum_posts SET subcategory_id = ? WHERE id = ?");
if ($stmt->execute([$new_subcat_id, $post_id])) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Błąd bazy danych']);
}
