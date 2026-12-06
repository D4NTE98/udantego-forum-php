<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

// Połączenie z bazą danych
require_once '../include/db.php';

// Logika wyszukiwania
$searchQuery = isset($_GET['search']) ? $_GET['search'] : '';
$query = "SELECT forum_subposts.id, forum_subposts.content, forum_subposts.created_at, forum_users.username, forum_posts.title
          FROM forum_subposts
          JOIN forum_users ON forum_subposts.user_id = forum_users.id
          JOIN forum_posts ON forum_subposts.post_id = forum_posts.id
          WHERE forum_subposts.content LIKE :search";
$stmt = $pdo->prepare($query);
$stmt->execute(['search' => '%' . $searchQuery . '%']);
$subposts = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../assets/styles/style-admin.css">
    <title>Zarządzanie postami</title>
    <script>
        async function updateSubPost(id) {
            const contentInput = document.getElementById(`subpost-content-${id}`);
            const newContent = contentInput.value;

            const response = await fetch('func/admin_update_subpost.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id, content: newContent })
            });

            const result = await response.json();
            if (result.success) {
                alert('Post został zaktualizowany.');
                location.reload();
            } else {
                alert('Wystąpił problem przy aktualizacji postu.');
            }
        }

        async function deleteSubPost(id) {
            if (confirm('Czy na pewno chcesz usunąć ten post?')) {
                const response = await fetch('func/admin_delete_subpost.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id })
                });

                const result = await response.json();
                if (result.success) {
                    alert('Post został usunięty.');
                    location.reload();
                } else {
                    alert('Wystąpił problem przy usuwaniu postu.');
                }
            }
        }
    </script>
</head>
<body>
    
    <div class="admin-content">
        <h2>Zarządzanie postami w tematach</h2>
        <div class="management-bar">
            <form method="get" class="search-form">
                <input type="text" name="search" placeholder="Szukaj postu..." value="<?php echo htmlspecialchars($searchQuery); ?>">
                <button type="submit" class="small-button">Szukaj</button>
            </form>
        </div>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Treść</th>
                    <th>Autor</th>
                    <th>Temat</th>
                    <th>Data</th>
                    <th>Akcje</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($subposts as $subpost): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($subpost['id']); ?></td>
                        <td>
                            <textarea id="subpost-content-<?php echo $subpost['id']; ?>" class="edit-input"><?php echo htmlspecialchars($subpost['content']); ?></textarea>
                        </td>
                        <td><?php echo htmlspecialchars($subpost['username']); ?></td>
                        <td><?php echo htmlspecialchars($subpost['title']); ?></td>
                        <td><?php echo htmlspecialchars($subpost['created_at']); ?></td>
                        <td>
                            <button class="small-button save-button" onclick="updateSubPost(<?php echo $subpost['id']; ?>)">Zapisz</button>
                            <button class="small-button delete-button" onclick="deleteSubPost(<?php echo $subpost['id']; ?>)">Usuń</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
</body>
</html>
