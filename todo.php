<?php
session_start();
require 'include/db.php';
require 'include/header.php';

$stmt = $pdo->query("SELECT * FROM forum_todo ORDER BY FIELD(status, 'do_zrobienia','w_trakcie','zrobione'), priority DESC, created_at DESC");
$todos = $stmt->fetchAll(PDO::FETCH_ASSOC);

function renderPriority($priority) {
    switch ($priority) {
        case 'niski':
            return "<span class='priority low'>Niski</span>";
        case 'sredni':
            return "<span class='priority medium'>Średni</span>";
        case 'wysoki':
            return "<span class='priority high'>Wysoki</span>";
        default:
            return "<span class='priority'>-</span>";
    }
}

?>

<div class="todo-wrapper">
    <h2>Lista ToDo</h2>
    <div class="todo-columns">
        <?php
        $statuses = [
            'do_zrobienia' => 'Do zrobienia',
            'w_trakcie' => 'W trakcie',
            'zrobione' => 'Zrobione'
        ];
        foreach ($statuses as $statusKey => $statusLabel): ?>
            <div class="todo-column">
                <h3><?= $statusLabel ?></h3>
                <?php foreach ($todos as $task): ?>
                    <?php if ($task['status'] === $statusKey): ?>
                        <div class="todo-card" style="border-left-color: <?= htmlspecialchars($task['color']) ?>;">
                            <h4><?= htmlspecialchars($task['title']) ?></h4>
                            <p class="desc"><?= nl2br(htmlspecialchars($task['description'])) ?></p>
                            <div class="meta">
                                <?= renderPriority($task['priority']) ?>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?= (int)$task['progress'] ?>%;"></div>
                                </div>
                                <span class="progress-text"><?= (int)$task['progress'] ?>%</span>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require 'include/footer.php'; ?>