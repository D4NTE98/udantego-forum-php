<?php
session_start();
require_once '../../include/db.php';

// Sprawdzenie uprawnień
if (!isset($_SESSION['username'])) {
    die(json_encode(['error' => 'Brak dostępu.']));
}

$query = $pdo->prepare("SELECT account_type FROM forum_users WHERE username = :username");
$query->execute(['username' => $_SESSION['username']]);
$user = $query->fetch(PDO::FETCH_ASSOC);

if (!in_array($user['account_type'], ['admin', 'owner', 'creator'])) {
    die(json_encode(['error' => 'Brak uprawnień.']));
}

// Aktualizacja pliku CSS
if (isset($_POST['file']) && isset($_POST['content'])) {
    $file = basename($_POST['file']);
    $content = $_POST['content'];

    $cssDir = '../../assets/styles/';
    $filePath = $cssDir . $file;

    if (file_exists($filePath)) {
        file_put_contents($filePath, $content);
        echo json_encode(['success' => 'Plik został zapisany.']);
    } else {
        echo json_encode(['error' => 'Plik nie istnieje.']);
    }
} else {
    echo json_encode(['error' => 'Niepoprawne dane.']);
}
?>
