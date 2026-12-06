<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require_once 'include/db.php';

if (!isset($_SESSION['username'])) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare("SELECT account_type FROM forum_users WHERE username = :username");
$stmt->execute(['username' => $_SESSION['username']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || !in_array($user['account_type'], ['mod', 'admin', 'owner', 'creator'])) {
    header('Location: index.php');
    exit;
}

$query = $pdo->query("SELECT * FROM forum_posts WHERE status NOT IN ('archived')");
$posts = $query->fetchAll(PDO::FETCH_ASSOC);

$query = $pdo->query("SELECT * FROM forum_subposts WHERE status NOT IN ('archived')");
$subposts = $query->fetchAll(PDO::FETCH_ASSOC);

$query = $pdo->query("SELECT * FROM forum_chat ORDER BY created_at DESC");
$chatMessages = $query->fetchAll(PDO::FETCH_ASSOC);

function logModerationAction($pdo, $moderator, $action, $target_id = null, $target_type = null) {
    $stmt = $pdo->prepare("
        INSERT INTO forum_moderation_logs (moderator, action, target_id, target_type)
        VALUES (:moderator, :action, :target_id, :target_type)
    ");
    $stmt->execute([
        'moderator' => $moderator,
        'action' => $action,
        'target_id' => $target_id,
        'target_type' => $target_type
    ]);
}

$query2 = $pdo->query("SELECT * FROM forum_helpchat ORDER BY created_at DESC");
$helpChats = $query2->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>uDantego.pl - Panel Moderacyjny</title>
    <link rel="stylesheet" href="assets/styles/style.css">
    <link rel="stylesheet" href="assets/styles/style-mcp.css">
    <script>
        async function moderatePost(id, action, days = null) {
            const response = await fetch('func/mcp_actions.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id, action, days })
            });

            const result = await response.json();
            if (result.success) {
                alert(result.message);
                location.reload();
            } else {
                alert('Wystąpił problem.');
            }
        }

        async function deleteChatMessage(id) {
            const response = await fetch('func/mcp_actions.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id, action: 'delete_chat' })
            });

            const result = await response.json();
            if (result.success) {
                alert(result.message);
                location.reload();
            } else {
                alert('Wystąpił problem.');
            }
        }
    </script>
</head>
<body>
    <?php include 'include/header.php'; ?>
    <div class="mcp-container">
        <h2>Panel Moderacyjny</h2>

        <?php
        $activeTab = $_GET['tab'] ?? 'posts';
        ?>
        <div class="tabs">
            <a href="mcp.php?tab=posts" class="<?= $activeTab === 'posts' ? 'active' : '' ?>">Tematy</a>
            <a href="mcp.php?tab=subposts" class="<?= $activeTab === 'subposts' ? 'active' : '' ?>">Odpowiedźi</a>
            <a href="mcp.php?tab=chat" class="<?= $activeTab === 'chat' ? 'active' : '' ?>">Chatbox</a>
            <a href="mcp.php?tab=warnings" class="<?= $activeTab === 'warnings' ? 'active' : '' ?>">Ostrzeżenia</a>
            <a href="mcp.php?tab=help" class="<?= $activeTab === 'help' ? 'active' : '' ?>">Czat pomocy</a>
        </div>

        <?php if ($activeTab === 'warnings'): ?>
        <section class="moderation-section">
            <h3>Dodaj ostrzeżenie</h3>
            <form method="POST" class="warning-form">
                <label>Użytkownik (nazwa):</label>
                <input type="text" name="warned_user" required>

                <label>Punkty ostrzeżenia:</label>
                <input type="number" name="points" min="1" max="10" value="1" required>

                <label>Powód:</label>
                <textarea name="reason" required></textarea>

                <button type="submit" name="warn_submit">Nadaj ostrzeżenie</button>
            </form>

            <?php
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['warn_submit'])) {
                $warnedUser = trim($_POST['warned_user']);
                $points = (int)$_POST['points'];
                $reason = trim($_POST['reason']);

                if ($warnedUser && $points > 0 && $reason) {
                    $stmt = $pdo->prepare("INSERT INTO forum_warnings (warned_user, warned_by, points, reason) VALUES (:user, :by, :pts, :reason)");
                    $stmt->execute([
                        'user' => $warnedUser,
                        'by' => $_SESSION['username'],
                        'pts' => $points,
                        'reason' => $reason
                    ]);
                    echo "<p style='color:lime;'>Ostrzeżenie dla <strong>" . htmlspecialchars($warnedUser) . "</strong> zostało nadane.</p>";
                }
            }

            // Historia ostrzeżeń
            $stmt = $pdo->query("SELECT * FROM forum_warnings ORDER BY created_at DESC");
            $warnings = $stmt->fetchAll(PDO::FETCH_ASSOC);
            ?>

            <h3>Historia ostrzeżeń</h3>
            <div class="warning-history">
                <table>
                    <thead>
                        <tr>
                            <th>Użytkownik</th>
                            <th>Moderator</th>
                            <th>Punkty</th>
                            <th>Powód</th>
                            <th>Data</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($warnings as $warn): ?>
                            <tr>
                                <td><?= htmlspecialchars($warn['warned_user']) ?></td>
                                <td><?= htmlspecialchars($warn['warned_by']) ?></td>
                                <td><?= $warn['points'] ?></td>
                                <td><?= htmlspecialchars($warn['reason']) ?></td>
                                <td><?= date('d.m.Y H:i', strtotime($warn['created_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <?php endif; ?>

        <?php if ($activeTab === 'posts'): ?>
        <section class="moderation-section">
            <h3>Tematy</h3>
            <table>
                <tr>
                    <th>ID</th>
                    <th>Tytuł</th>
                    <th>Autor</th>
                    <th>Opcje</th>
                </tr>
                <?php foreach ($posts as $post): ?>
                    <tr>
                        <td><?= $post['id'] ?></td>
                        <td><?= htmlspecialchars($post['title']) ?></td>
                        <td><?= htmlspecialchars($post['author']) ?></td>
                        <td>
                            <button onclick="moderatePost(<?= $post['id'] ?>, 'hide')">Ukryj</button>
                            <button onclick="moderatePost(<?= $post['id'] ?>, 'archive')">Archiwizuj</button>
                            <button onclick="moderatePost(<?= $post['id'] ?>, 'trash')">Kosz</button>
                            <input type="number" id="days-<?= $post['id'] ?>" placeholder="Dni do usunięcia" min="1">
                            <button onclick="moderatePost(<?= $post['id'] ?>, 'schedule_delete', document.getElementById('days-<?= $post['id'] ?>').value)">Ustaw czas</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </section>
        <?php endif; ?>


        <?php if ($activeTab === 'subposts'): ?>
        <section class="moderation-section">
            <h3>Odpowiedzi</h3>
            <table>
                <tr>
                    <th>ID</th>
                    <th>Treść</th>
                    <th>Autor</th>
                    <th>Opcje</th>
                </tr>
                <?php foreach ($subposts as $subpost): ?>
                    <tr>
                        <td><?= $subpost['id'] ?></td>
                        <td><?= htmlspecialchars($subpost['content']) ?></td>
                        <td><?= htmlspecialchars($subpost['author']) ?></td>
                        <td>
                            <button onclick="moderatePost(<?= $subpost['id'] ?>, 'hide_sub')">Ukryj</button>
                            <button onclick="moderatePost(<?= $subpost['id'] ?>, 'trash_sub')">Kosz</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </section>
        <?php endif; ?>


        <?php if ($activeTab === 'chat'): ?>
        <section class="moderation-section">
            <h3>Archiwum Chatboxa</h3>
            <table>
                <tr>
                    <th>ID</th>
                    <th>Autor</th>
                    <th>Wiadomość</th>
                    <th>Opcje</th>
                </tr>
                <?php foreach ($chatMessages as $message): ?>
                    <tr>
                        <td><?= $message['id'] ?></td>
                        <td><?= htmlspecialchars($message['username']) ?></td>
                        <td><?= htmlspecialchars($message['message']) ?></td>
                        <td>
                            <button onclick="deleteChatMessage(<?= $message['id'] ?>)">Usuń</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </section>
        <?php endif; ?>

        <?php if ($activeTab === 'help'): ?>
        <section class="moderation-section">
            <h3>Czat pomocy</h3>
            <table>
                <tr>
                    <th>Użytkownik</th>
                    <th>Pytanie</th>
                    <th>Odpowiedź</th>
                    <th>Status</th>
                    <th>Akcje</th>
                </tr>
                <?php foreach ($helpChats as $q): ?>
                    <tr>
                        <td><?= htmlspecialchars($q['username']) ?></td>
                        <td><?= htmlspecialchars($q['message']) ?></td>
                        <td><?= $q['response'] ? htmlspecialchars($q['response']) : '—' ?></td>
                        <td><?= $q['status'] ?></td>
                        <td>
                            <?php if ($q['status'] === 'open'): ?>
                                <form method="POST" action="func/helpchat_reply.php">
                                    <input type="hidden" name="id" value="<?= $q['id'] ?>">
                                    <textarea name="response" required placeholder="Odpowiedź..."></textarea>
                                    <button type="submit" name="reply">Odpowiedz</button>
                                    <button type="submit" name="close">Zamknij</button>
                                </form>
                            <?php else: ?>
                                Zamknięte
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </section>
        <?php endif; ?>
    </div>
</body>
</html>
