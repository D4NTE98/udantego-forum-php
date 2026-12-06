<?php 
    session_start();
    require_once 'include/db.php';
    function getNewMessagesCountByUsername(string $username, PDO $db): int {
        $query = "
            SELECT COUNT(m.id) AS new_count
            FROM forum_conversations_messages m
            INNER JOIN forum_conversations_members cm ON m.conversation_id = cm.conversation_id
            WHERE cm.username = :username
            AND m.sender_username != :username
        ";

        $stmt = $db->prepare($query);
        $stmt->execute([':username' => $username]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int) ($row['new_count'] ?? 0);
    }

    function getLatestMessagesByUsername(string $username, PDO $db, int $limit = 5): array {
        $query = "
            SELECT m.id, m.message, m.sender_username AS sender, m.created_at
            FROM forum_conversations_messages m
            INNER JOIN forum_conversations_members cm ON m.conversation_id = cm.conversation_id
            WHERE cm.username = :username
            AND m.sender_username != :username
            ORDER BY m.created_at DESC
            LIMIT :limit
        ";

        $stmt = $db->prepare($query);
        $stmt->bindValue(':username', $username, PDO::PARAM_STR);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


?>