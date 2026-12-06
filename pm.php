<?php
session_start();
require_once 'include/db.php';

if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit;
}

require_once 'include/check_ban.php';

$settingStmt = $pdo->query("SELECT setting_key, setting_value FROM forum_settings");
$settings = [];
while ($row = $settingStmt->fetch(PDO::FETCH_ASSOC)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

if (!empty($settings['techpause']) && $settings['techpause'] == 1 && basename($_SERVER['PHP_SELF']) !== 'techpause.php' && $_SESSION['account_type'] !== 'admin') {
    header("Location: techpause.php");
    exit;
}

$currentUser = $_SESSION['username'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['receiver'], $_POST['title'], $_POST['message'])) {
    $stmt = $pdo->prepare("INSERT INTO forum_pms (title, sender, receiver, message) VALUES (:title, :sender, :receiver, :message)");
    $stmt->execute([
        'title' => $_POST['title'],
        'sender' => $currentUser,
        'receiver' => $_POST['receiver'],
        'message' => $_POST['message']
    ]);
    header("Location: pm.php?with=" . urlencode($_POST['receiver']));
    exit;
}

$stmt = $pdo->prepare("
    SELECT 
        IF(sender = :username, receiver, sender) AS conversation_with,
        MAX(created_at) as last_time,
        (
            SELECT avatar FROM forum_users 
            WHERE username = IF(sender = :username, receiver, sender)
        ) AS avatar,
        (
            SELECT title FROM forum_pms 
            WHERE 
                (sender = :username AND receiver = conversation_with) OR 
                (receiver = :username AND sender = conversation_with)
            ORDER BY created_at DESC LIMIT 1
        ) AS title
    FROM forum_pms
    WHERE sender = :username OR receiver = :username
    GROUP BY conversation_with
    ORDER BY last_time DESC
");

$stmt->execute(['username' => $currentUser]);
$pm = $stmt->fetchAll(PDO::FETCH_ASSOC);

$users = $pdo->query("SELECT username FROM forum_users WHERE username != " . $pdo->quote($currentUser))->fetchAll(PDO::FETCH_ASSOC);

$messages = [];
$with = $_GET['with'] ?? null;
if ($with) {
    $pdo->prepare("
        UPDATE forum_pms 
        SET is_read = 1 
        WHERE sender = :with AND receiver = :user
    ")->execute(['with' => $with, 'user' => $currentUser]);

    $stmt = $pdo->prepare("
        SELECT * FROM forum_pms 
        WHERE (sender = :user AND receiver = :with) OR (sender = :with AND receiver = :user)
        ORDER BY created_at ASC
    ");
    $stmt->execute(['user' => $currentUser, 'with' => $with]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['theme'])) {
    $_SESSION['chat_theme'] = $_POST['theme'];

    $stmt = $pdo->prepare("UPDATE forum_users SET chat_theme = :theme WHERE username = :user");
    $stmt->execute(['theme' => $_POST['theme'], 'user' => $currentUser]);
}

if (!isset($_SESSION['chat_theme'])) {
    $stmt = $pdo->prepare("SELECT chat_theme FROM forum_users WHERE username = :user");
    $stmt->execute(['user' => $currentUser]);
    $_SESSION['chat_theme'] = $stmt->fetchColumn() ?: 'chat-theme-1';
}
$currentTheme = $_SESSION['chat_theme'];

?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>uDantego.pl - Prywatne Wiadomości</title>
    <link rel="stylesheet" href="assets/styles/style-pm.css">
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const emojiButton = document.getElementById('emoji-button');
        const emojiContainer = document.getElementById('emoji-container');
        const messageInput = document.getElementById('message');

        const emojis = [ "😀","😃","😄","😁","😆","😅","😂","🤣","😊","😇","🙂","🙃","😉","😌","😍","🥰","😘","😗","😙","😚","😋","😜","😝","😛","🤑","🤗","🤔","🤨",
            "🐱","🐶","🐵","🐸","🐧","🐔","🐢","🐍","🐳","🐠","🍕","🍔","🍟","🍦","🍩","🍪","🎂","🍰","🍺","🍻","🍷","🍎","🍉","🍓","🍒","🌈","🌞","⭐","❄️"
        ];

        emojiContainer.innerHTML = '';
        emojis.forEach(emoji => {
            const span = document.createElement('span');
            span.textContent = emoji;
            span.title = emoji;
            span.style.cursor = 'pointer';
            span.style.fontSize = '18px';
            span.style.margin = '4px';
            span.addEventListener('click', () => {
                insertAtCursor(messageInput, emoji);
                emojiContainer.style.display = 'none';
                messageInput.focus();
            });
            emojiContainer.appendChild(span);
        });

        emojiButton.addEventListener('click', (e) => {
            e.preventDefault();
            emojiContainer.style.display = emojiContainer.style.display === 'none' ? 'block' : 'none';
        });

        document.addEventListener('click', (e) => {
            if (!emojiContainer.contains(e.target) && e.target !== emojiButton) {
                emojiContainer.style.display = 'none';
            }
        });

        function insertAtCursor(input, textToInsert) {
            const start = input.selectionStart;
            const end = input.selectionEnd;
            const text = input.value;
            input.value = text.slice(0, start) + textToInsert + text.slice(end);
            input.selectionStart = input.selectionEnd = start + textToInsert.length;
        }
    });
    </script>
</head>
<body>
<?php include 'include/header.php'; ?>

<div class="pm-container">
    <div class="pm-sidebar">
        <h3>Twoje rozmowy</h3>
        <ul>
            <?php foreach ($pm as $conv): ?>
                <?php
                    $stmt = $pdo->prepare("
                        SELECT COUNT(*) FROM forum_pms 
                        WHERE sender = :sender 
                        AND receiver = :receiver 
                        AND is_read = 0
                    ");
                    $stmt->execute([
                        'sender' => $conv['conversation_with'],
                        'receiver' => $currentUser
                    ]);
                    $conv['unread_count'] = $stmt->fetchColumn();
                ?>
                <li class="<?= ($conv['conversation_with'] === $with) ? 'active' : '' ?>">
                    <a href="pm.php?with=<?= urlencode($conv['conversation_with']) ?>">
                        <img 
                            src="<?= htmlspecialchars(!empty($conv['avatar']) ? $conv['avatar'] : 'assets/img/default-avatar.jpg') ?>" 
                            class="avatar" 
                            alt="avatar" 
                            width="28" 
                            height="28"
                        >
                        <div style="display: flex; flex-direction: column;">
                            <strong><?= htmlspecialchars($conv['conversation_with']) ?></strong>
                            <span class="title" style="color: #a0a0a0ff;"><strong>Tytuł:</strong> <?= htmlspecialchars($conv['title'] ?? 'Bez tytułu') ?></span>
                        </div>

                        <?php if (!empty($conv['unread_count'])): ?>
                            <span class="unread-badge"><?= $conv['unread_count'] ?></span>
                        <?php endif; ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>

        <form method="POST" class="new-message-box">
            <h4>Nowa wiadomość</h4>
            <select name="receiver" required>
                <option value="">Wybierz użytkownika</option>
                <?php foreach ($users as $user): ?>
                    <option value="<?= htmlspecialchars($user['username']) ?>">
                        <?= htmlspecialchars($user['username']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <input type="text" name="title" placeholder="Tytuł" required>
            <textarea name="message" placeholder="Wiadomość..." required></textarea>
            <button type="submit" id="start-conversation">Wyślij</button>
        </form>
    </div>

    <div class="pm-chat <?= htmlspecialchars($currentTheme) ?>">
        <?php if ($with): ?>
            <div class="messages">
                <?php foreach ($messages as $msg): 
                    $isMe = $msg['sender'] === $currentUser;
                    $class = $isMe ? 'me' : 'them';

                    $avatar = 'assets/img/default-avatar.jpg';
                    if (!$isMe) {
                        $stmt = $pdo->prepare("SELECT avatar FROM forum_users WHERE username = :u");
                        $stmt->execute(['u' => $msg['sender']]);
                        $u = $stmt->fetch();
                        if ($u && !empty($u['avatar'])) {
                            $avatar = htmlspecialchars($u['avatar']);
                        }
                    }
                ?>
                    <div class="message <?= $class ?>">
                        <div class="meta">
                            <?php if (!$isMe): ?>
                                <img src="<?= $avatar ?>" alt="avatar">
                            <?php endif; ?>
                            <?= htmlspecialchars($msg['sender']) ?> | <?= date('d.m.Y H:i', strtotime($msg['created_at'])) ?>
                        </div>
                        <div class="text">
                            <?= nl2br(htmlspecialchars($msg['message'])) ?>
                            <div class="info">
                                <span class="status-icon">✔</span>
                                <?= date('H:i', strtotime($msg['created_at'])) ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <form id="message-form" method="POST">
                <input type="hidden" name="receiver" value="<?= htmlspecialchars($with) ?>">
                <input type="hidden" name="title" value="<?= htmlspecialchars($messages[0]['title'] ?? 'Rozmowa') ?>">

                <div style="position: relative; display: flex; flex-direction: column; gap: 8px;">
                    <div style="display: flex; gap: 10px; align-items: center;">
                        <input type="text" id="message" name="message" placeholder="Napisz wiadomość..." required style="flex: 1;">
                        <div class="emoji-picker">
                            <button type="button" id="emoji-button">😀</button>
                            <div id="emoji-container" style="display:none; position:absolute; background:#222; border:1px solid #555; border-radius:8px; padding:10px; max-width:250px; max-height:150px; overflow-y:auto; z-index:1000;"></div>
                        </div>
                        <button type="submit">Wyślij</button>
                    </div>
                </div>
            </form>

            <form method="POST" style="margin-bottom: 10px; display: flex; align-items: center; gap: 10px;">
                            <label for="theme" class="theme-label">Motyw czatu:</label>
                            <select name="theme" id="theme" class="theme-selector" onchange="this.form.submit()">
                                <option value="chat-theme-1" <?= $currentTheme == 'chat-theme-1' ? 'selected' : '' ?>>Domyślny</option>
                                <option value="chat-theme-2" <?= $currentTheme == 'chat-theme-2' ? 'selected' : '' ?>>Ciemno niebieski</option>
                                <option value="chat-theme-3" <?= $currentTheme == 'chat-theme-3' ? 'selected' : '' ?>>Kosmos</option>
                                <option value="chat-theme-4" <?= $currentTheme == 'chat-theme-4' ? 'selected' : '' ?>>Polana</option>
                                <option value="chat-theme-5" <?= $currentTheme == 'chat-theme-5' ? 'selected' : '' ?>>Ocean</option>
                            </select>
                        </form>

        <?php else: ?>
            <p style="color: #aaa;">Wybierz rozmowę z lewej strony lub utwórz nową.</p>
        <?php endif; ?>
    </div>
</div>

<script>
document.getElementById('theme').addEventListener('change', function() {
    const chat = document.querySelector('.pm-chat');
    chat.className = 'pm-chat ' + this.value;
    localStorage.setItem('chatTheme', this.value);
});

document.addEventListener('DOMContentLoaded', () => {
    const saved = localStorage.getItem('chatTheme');
    if (saved) {
        document.querySelector('.pm-chat').className = 'pm-chat ' + saved;
        document.getElementById('theme').value = saved;
    }
});
</script>
<?php include 'include/footer.php'; ?>
</body>
</html>
