<?php
require_once 'include/db.php';
require_once 'func/groups.php';

$search = isset($_GET['q']) ? trim($_GET['q']) : '';

$sql = "
    SELECT c.*, u.account_type, u.username, u.avatar, g.style, g.visualName 
    FROM forum_chat c
    JOIN forum_users u ON c.username = u.username
    LEFT JOIN forum_groups g ON u.account_type = g.name
";

if ($search !== '') {
    $sql .= " WHERE c.message LIKE :search ";
}

$sql .= " ORDER BY c.created_at DESC";

$stmt = $pdo->prepare($sql);

if ($search !== '') {
    $stmt->execute(['search' => "%$search%"]);
} else {
    $stmt->execute();
}

$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach (array_reverse($messages) as $message): 
    $avatarPath = !empty($message['avatar']) ? htmlspecialchars($message['avatar']) : 'assets/img/default-avatar.jpg';
    $profileUrl = 'profile.php?username=' . urlencode($message['username']);

    // Wyróżnianie @Nick
    $msgContent = htmlspecialchars($message['message']);
    $msgContent = preg_replace_callback('/@(\w{3,20})/u', function ($matches) use ($pdo) {
        $nick = $matches[1];
        $stmt = $pdo->prepare("SELECT username FROM forum_users WHERE username = :nick LIMIT 1");
        $stmt->execute(['nick' => $nick]);

        if ($stmt->fetch()) {
            return '<span class="mention">' . renderUsername($pdo, $nick) . '</span>';
        }
        return '@' . htmlspecialchars($nick);
    }, htmlspecialchars($message['message']));
?>
<div class="chatbox-message <?= htmlspecialchars($message['account_type']) ?>">
    <div class="chatbox-message-header">
        <img class="chatbox-avatar" src="<?= $avatarPath ?>" alt="avatar <?= htmlspecialchars($message['username']) ?>">

        <div class="chatbox-user-line">
            <div class="chatbox-username">
                <?= renderUsername($pdo, $message['username']) ?>
            </div>
            <div class="chatbox-rank">
                <?= renderGroup($pdo, $message['account_type']) ?>
            </div>
        </div>
    </div>

    <div class="message-text">
        <?= $msgContent ?>
    </div>
    <div class="message-time">
        <?= date('H:i d-m-Y', strtotime($message['created_at'])) ?>
    </div>
</div>

<?php endforeach; ?>
