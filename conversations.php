<?php
ini_set('session.gc_maxlifetime', 60 * 60 * 24);
$czas_trwania = 60 * 60 * 24 * 7;
session_set_cookie_params($czas_trwania);
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once 'include/db.php';

if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit;
}

$currentUsername = $_SESSION['username'];

// 🔽 Pobierz użytkowników do selektora (do modala)
$stmt = $pdo->prepare("SELECT username FROM forum_users WHERE username != :current");
$stmt->execute(['current' => $currentUsername]);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("
    SELECT c.id, c.title, c.last_activity,
           m.username AS member_username, m.avatar
    FROM forum_conversations c
    JOIN forum_conversations_members fcm ON c.id = fcm.conversation_id
    JOIN forum_users m ON fcm.username = m.username
    WHERE c.id IN (
        SELECT conversation_id FROM forum_conversations_members WHERE username = :username
    ) AND m.username != :username
    ORDER BY c.last_activity DESC
");
$stmt->execute(['username' => $currentUsername]);
$conversations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 🔽 Pobierz wiadomości konwersacji jeśli wybrano
$selectedConversation = null;
$messages = [];

if (isset($_GET['conversation_id'])) {
    $conversationId = intval($_GET['conversation_id']);

    $stmt = $pdo->prepare("SELECT * FROM forum_conversations_members WHERE conversation_id = :id AND username = :username");
    $stmt->execute(['id' => $conversationId, 'username' => $currentUsername]);

    if ($stmt->rowCount()) {
        $stmt = $pdo->prepare("SELECT * FROM forum_conversations WHERE id = :id");
        $stmt->execute(['id' => $conversationId]);
        $selectedConversation = $stmt->fetch(PDO::FETCH_ASSOC);

        $stmt = $pdo->prepare("
            SELECT m.*, u.avatar FROM forum_conversations_messages m
            JOIN forum_users u ON m.sender_username = u.username
            WHERE m.conversation_id = :id ORDER BY m.created_at ASC
        ");
        $stmt->execute(['id' => $conversationId]);
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>uDantego.pl - Prywatne wiadomości</title>
    <link rel="stylesheet" href="assets/styles/style-conversations.css">
    <script>
    function toggleNewConversationModal() {
        let modal = document.getElementById("new-conversation-modal");

        if (!modal) {
            console.error("❌ Modal nie istnieje! Sprawdź, czy HTML go zawiera.");
            return;
        }

        modal.style.display = modal.style.display === "block" ? "none" : "block";
    }

    document.addEventListener("DOMContentLoaded", function () {
        const messageForm = document.getElementById("message-form");
        const messageInput = document.getElementById("message-input");
        const conversationId = new URLSearchParams(window.location.search).get('conversation_id');
        const typingIndicator = document.getElementById("typing-indicator");

        // ✅ Wysyłanie wiadomości (do conversations_send.php)
        if (messageForm) {
            messageForm.addEventListener("submit", function (e) {
                e.preventDefault();
                let message = messageInput.value.trim();
                if (!message) return;

                fetch('func/conversations_send.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `conversation_id=${conversationId}&message=${encodeURIComponent(message)}`
                }).then(response => response.text())
                  .then(() => {
                      messageInput.value = '';
                      // Opcjonalnie: odśwież wiadomości dynamicznie
                  });
            });
        }

        // ✅ Tworzenie nowej konwersacji (z użyciem username)
        const startButton = document.getElementById("start-new-conversation");

        if (startButton) {
            startButton.addEventListener("click", function () {
                const titleElement = document.getElementById("conversation-title");
                const receiverElement = document.getElementById("conversation-user");
                const messageElement = document.getElementById("conversation-message");

                if (!titleElement || !receiverElement || !messageElement) {
                    console.error("Brakuje wymaganych pól formularza.");
                    return;
                }

                const title = titleElement.value.trim();
                const receiver_username = receiverElement.value.trim();
                const message = messageElement.value.trim();

                if (!title || !receiver_username || !message) {
                    alert("Wypełnij wszystkie pola!");
                    return;
                }

                fetch("func/conversations_create.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/x-www-form-urlencoded" },
                    body: `title=${encodeURIComponent(title)}&receiver_username=${encodeURIComponent(receiver_username)}&message=${encodeURIComponent(message)}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        window.location.href = `conversations.php?conversation_id=${data.conversation_id}`;
                    } else {
                        alert("Błąd: " + data.error);
                    }
                })
                .catch(error => console.error("Błąd:", error));
            });
        }

        /*
        // ✅ Wskaźnik "użytkownik pisze..."
        messageInput?.addEventListener("input", function () {
            fetch('func/update_typing.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `conversation_id=${conversationId}&typing=1`
            });

            setTimeout(() => {
                fetch('func/update_typing.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `conversation_id=${conversationId}&typing=0`
                });
            }, 2000);
        });

        function checkTypingStatus() {
            fetch(`func/check_typing.php?conversation_id=${conversationId}`)
                .then(response => response.json())
                .then(data => {
                    if (typingIndicator) {
                        typingIndicator.style.display = data.typing ? "block" : "none";
                    }
                });
        }

        setInterval(checkTypingStatus, 2000);
        */
    });
</script>

</head>
<body>
<?php include 'include/header.php'; ?>

<div class="conversations-container">
    <div class="conversations-sidebar">
        <h3>Twoje konwersacje</h3>
        <ul>
            <?php foreach ($conversations as $conv): ?>
                <li>
                    <img src="<?= htmlspecialchars($conv['avatar']) ?>" class="avatar">
                    <a href="conversations.php?conversation_id=<?= $conv['id'] ?>">
                        <?= htmlspecialchars($conv['title']) ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
        <button id="start-conversation" onclick="toggleNewConversationModal()">+ Nowa konwersacja</button>
    </div>

    <div class="chat-window">
        <?php if (isset($_GET['conversation_id'])): ?>
            <div class="messages">
                <?php foreach ($messages as $msg): ?>
                    <div class="message <?= $msg['sender_username'] === $currentUsername ? 'me' : 'them' ?>">
                        <div class="meta">
                            <img src="<?= htmlspecialchars($msg['avatar']) ?>" width="16" height="16">
                            <span><?= htmlspecialchars($msg['sender_username']) ?></span>
                        </div>
                        <div class="text"><?= nl2br(htmlspecialchars($msg['message'])) ?></div>
                        <div class="info"><?= htmlspecialchars($msg['created_at']) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>

            <form method="post" id="message-form">
                <input type="text" id="message-input" placeholder="Napisz wiadomość...">
                <button type="submit">Wyślij</button>
            </form>
        <?php else: ?>
            <p>Wybierz konwersację lub rozpocznij nową.</p>
        <?php endif; ?>
    </div>
</div>

<!-- MODAL -->
<div id="new-conversation-modal" class="modal">
    <div class="modal-content">
        <h3>Nowa konwersacja</h3>
        <form id="new-conversation-form">
            <label for="conversation-title">Tytuł:</label>
            <input type="text" id="conversation-title" required>

            <label for="conversation-user">Wybierz rozmówcę:</label>
            <select id="conversation-user" required>
                <?php foreach ($users as $user): ?>
                    <option value="<?= htmlspecialchars($user['username']) ?>"><?= htmlspecialchars($user['username']) ?></option>
                <?php endforeach; ?>
            </select>

            <label for="conversation-message">Pierwsza wiadomość:</label>
            <textarea id="conversation-message" required></textarea>

            <button type="button" id="start-new-conversation">Rozpocznij</button>
            <button type="button" onclick="toggleNewConversationModal()">Anuluj</button>
        </form>
    </div>
</div>

<?php include 'include/footer.php'; ?>
</body>
</html>
