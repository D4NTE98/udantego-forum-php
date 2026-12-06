<?php
session_start();
require 'include/db.php';
require 'func/groups.php';
include 'include/header.php';

function getTitleByReputation($rep) {
    if ($rep >= 500) return 'Legenda forum';
    if ($rep >= 250) return 'Weteran';
    if ($rep >= 100) return 'Bywalec';
    if ($rep >= 50)  return 'Aktywny';
    if ($rep >= 10)  return 'Nowicjusz';
    return 'Początkujący';
}

$usersStmt = $pdo->query("SELECT username, reputation FROM forum_users ORDER BY reputation DESC");
$usersWithTitles = $usersStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<link rel="stylesheet" href="assets/styles/style-awards.css">

<div class="titles-wrapper">
    <h2>🏆 Tytuły użytkowników</h2>
    <table class="titles-table">
        <thead>
            <tr>
                <th>Użytkownik</th>
                <th>Tytuł</th>
                <th>Reputacja</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($usersWithTitles as $u): ?>
                <tr>
                    <td><?= renderUsername($pdo, $u['username']) ?></td>
                    <td><?= htmlspecialchars(getTitleByReputation($u['reputation'])) ?></td>
                    <td><?= (int)$u['reputation'] ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include 'include/footer.php'; ?>