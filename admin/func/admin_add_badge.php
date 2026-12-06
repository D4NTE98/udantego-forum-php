<?php
require_once '../../include/db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit;
}

// Walidacja
if (empty($_POST['name']) || empty($_POST['description']) || empty($_POST['criteria'])) {
    die("Wszystkie pola są wymagane.");
}

// Upload ikony
$targetDir = "../../assets/badges/";
$iconName = basename($_FILES["icon"]["name"]);
$targetFilePath = $targetDir . $iconName;
move_uploaded_file($_FILES["icon"]["tmp_name"], $targetFilePath);

// Wstawienie odznaki do bazy
$stmt = $pdo->prepare("
    INSERT INTO forum_badges (name, description, icon, criteria, threshold, is_manual) 
    VALUES (:name, :description, :icon, :criteria, :threshold, :is_manual)
");
$stmt->execute([
    'name' => $_POST['name'],
    'description' => $_POST['description'],
    'icon' => "assets/badges/" . $iconName,
    'criteria' => $_POST['criteria'],
    'threshold' => $_POST['threshold'] ?? null,
    'is_manual' => isset($_POST['is_manual']) ? 1 : 0
]);

header('Location: ../admin_badges.php');
exit;
?>
