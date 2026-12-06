<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'include/db.php';

function sendNotification($pdo, $username, $message) {
    $stmt = $pdo->prepare("INSERT INTO forum_notifications (username, message) VALUES (:username, :message)");
    $stmt->execute(['username' => $username, 'message' => $message]);
}

$user_id = $_SESSION['user_id'];
$query = "
    SELECT DISTINCT u.id, u.username
    FROM forum_private_messages pm
    JOIN forum_users u ON (u.id = pm.sender_id AND pm.receiver_id = :user_id)
                 OR (u.id = pm.receiver_id AND pm.sender_id = :user_id)
";
$stmt = $pdo->prepare($query);
$stmt->execute(['user_id' => $user_id]);
$conversations = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $receiver_id = $_POST['receiver_id'];
    $message = $_POST['message'];

    if (!empty($receiver_id) && !empty($message)) {
        $stmt = $pdo->prepare("INSERT INTO forum_private_messages (sender_id, receiver_id, message) VALUES (:sender_id, :receiver_id, :message)");
        $stmt->execute([
            'sender_id' => $user_id,
            'receiver_id' => $receiver_id,
            'message' => $message,
        ]);
        //sendNotification($pdo, 'target_username', 'Masz nową wiadomość!');
        header('Location: messages.php');
        exit;
    }
}

$active_user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : null;
$messages = [];
if ($active_user_id) {
    $stmt = $pdo->prepare("
        SELECT pm.*, u.username AS sender_username
        FROM forum_private_messages pm
        JOIN forum_users u ON pm.sender_id = u.id
        WHERE (pm.sender_id = :user_id AND pm.receiver_id = :active_user_id)
           OR (pm.receiver_id = :user_id AND pm.sender_id = :active_user_id)
        ORDER BY pm.created_at ASC
    ");
    $stmt->execute([
        'user_id' => $user_id,
        'active_user_id' => $active_user_id,
    ]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style-messages.css">
    <title>uDantego.pl - Prywatne wiadomości</title>
</head>
<body>
    <?php include 'include/header.php'; ?>
    <div class="messages-container">
        <div class="conversations">
            <h3>Konwersacje</h3>
            <ul>
                <?php foreach ($conversations as $conversation): ?>
                    <li>
                        <a href="messages.php?user_id=<?php echo $conversation['id']; ?>">
                            <?php echo htmlspecialchars($conversation['username']); ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <div class="messages-content">
            <?php if ($active_user_id): ?>
                <h3>Wiadomości z <?php echo htmlspecialchars($conversation['username']); ?></h3>
                <div class="messages">
                    <?php foreach ($messages as $msg): ?>
                        <div class="message <?php echo $msg['sender_id'] == $user_id ? 'sent' : 'received'; ?>">
                            <p><?php echo htmlspecialchars($msg['message']); ?></p>
                            <small><?php echo $msg['created_at']; ?></small>
                        </div>
                    <?php endforeach; ?>
                </div>
                <form method="post" class="send-message-form">
                    <textarea name="message" placeholder="Napisz wiadomość..." required></textarea>
                    <input type="hidden" name="receiver_id" value="<?php echo $active_user_id; ?>">
                    <button type="submit">Wyślij</button>
                </form>
                <?php else: ?>
                    <h3>Wybierz użytkownika, aby rozpocząć rozmowę</h3>
                    <form method="post" action="messages.php" class="select-user-form">
                        <label for="receiver_id">Wybierz użytkownika:</label>
                        <select name="receiver_id" id="receiver_id" required>
                            <option value="">-- Wybierz użytkownika --</option>
                            <?php
                           
                            $stmt = $pdo->prepare("SELECT id, username FROM users WHERE id != :current_user_id");
                            $stmt->execute(['current_user_id' => $user_id]);
                            $all_users = $stmt->fetchAll(PDO::FETCH_ASSOC);

                            foreach ($all_users as $user): ?>
                                <option value="<?php echo htmlspecialchars($user['id']); ?>">
                                    <?php echo htmlspecialchars($user['username']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <textarea name="message" placeholder="Napisz wiadomość..." required></textarea>
                        <button type="submit">Wyślij wiadomość</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </body>
</html>
