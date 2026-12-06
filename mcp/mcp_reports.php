<?php
session_start();
require_once '../include/db.php';
require_once '../func/groups.php';

if (!isMod($_SESSION['username'])) {
    header("Location: ../index.php");
    exit;
}

$query = $pdo->query("SELECT * FROM forum_reports ORDER BY created_at DESC");
$reports = $query->fetchAll(PDO::FETCH_ASSOC);
?>

<!--
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Panel MCP – Zgłoszenia</title>
    <link rel="stylesheet" href="../assets/styles/style-mcp.css">
</head>
<body>
    <div class="mcp-reports">
        <h2>Zgłoszenia treści</h2>
        <?php foreach ($reports as $report): ?>
            <div class="report-entry">
                <strong>Zgłoszone przez:</strong> <?= renderUsername($pdo, $report['reported_by']) ?><br>
                <strong>Typ:</strong> <?= htmlspecialchars($report['target_type']) ?> ID: <?= (int)$report['target_id'] ?><br>
                <strong>Powód:</strong> <?= nl2br(htmlspecialchars($report['reason'])) ?><br>
                <small><?= $report['created_at'] ?></small>
            </div>
        <?php endforeach; ?>
    </div>
</body>
</html>
        -->