<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    echo json_encode(['success' => false]);
    exit;
}

require_once '../../include/db.php';

$data = json_decode(file_get_contents('php://input'), true);
$id = (int)($data['id'] ?? 0);
$direction = $data['direction'] ?? '';

if ($id > 0 && in_array($direction, ['up', 'down'])) {
    $stmt = $pdo->prepare("SELECT `id`, `order` FROM forum_categories WHERE id = ?");
    $stmt->execute([$id]);
    $current = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($current) {
        $order = $current['order'];
        $comparison = $direction === 'up' ? '<' : '>';
        $sort = $direction === 'up' ? 'DESC' : 'ASC';

        $stmt = $pdo->prepare("SELECT id, `order` FROM forum_categories WHERE `order` $comparison ? ORDER BY `order` $sort LIMIT 1");
        $stmt->execute([$order]);
        $neighbor = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($neighbor) {
            $pdo->prepare("UPDATE forum_categories SET `order` = ? WHERE id = ?")->execute([$neighbor['order'], $current['id']]);
            $pdo->prepare("UPDATE forum_categories SET `order` = ? WHERE id = ?")->execute([$current['order'], $neighbor['id']]);

            echo json_encode(['success' => true]);
            exit;
        }
    }
}

echo json_encode(['success' => false]);
