<?php
/*
    @project: d4tech-forum
    @author: Maciej "D4NTE" W.
    @perms: Nie zezwalam na wykorzystywanie mojego kodu bez mojej zgody.
    @file: admin/admin_posts.php
*/
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

// Połączenie z bazą danych
require_once '../include/db.php';

// Logika wyszukiwania
$searchQuery = isset($_GET['search']) ? $_GET['search'] : '';
$query = "SELECT forum_posts.id, forum_posts.title, forum_posts.content, forum_subcategories.name AS subcategory_name 
          FROM forum_posts 
          JOIN forum_subcategories ON forum_posts.subcategory_id = forum_subcategories.id 
          WHERE forum_posts.title LIKE :search";
$stmt = $pdo->prepare($query);
$stmt->execute(['search' => '%' . $searchQuery . '%']);
$posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../assets/styles/style-admin.css">
    <title>Zarządzanie tematami</title>
    <script>
        // Funkcja do aktualizacji postu
        async function updatePost(id) {
            const titleInput = document.getElementById(`post-title-${id}`);
            const contentInput = document.getElementById(`post-content-${id}`);
            const newTitle = titleInput.value;
            const newContent = contentInput.value;

            const response = await fetch('func/admin_update_post.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id, title: newTitle, content: newContent })
            });

            const result = await response.json();
            if (result.success) {
                alert('Temat został zaktualizowany.');
                location.reload();
            } else {
                alert('Wystąpił problem przy aktualizacji tematu.');
            }
        }

        // Funkcja do usuwania postu
        async function deletePost(id) {
            if (confirm('Czy na pewno chcesz usunąć ten post?')) {
                const response = await fetch('func/admin_delete_post.php', {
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
        <h2>Zarządzanie tematami</h2>
        <div class="management-bar">
            <form method="get" class="search-form">
                <input type="text" name="search" placeholder="Szukaj tematu..." value="<?php echo htmlspecialchars($searchQuery); ?>">
                <button type="submit" class="small-button">Szukaj</button>
            </form>
            <button class="small-button add-button">Dodaj temat</button>
        </div>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tytuł tematu</th>
                    <th>Treść tematu</th>
                    <th>Dział</th>
                    <th>Akcje</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($posts as $post): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($post['id']); ?></td>
                        <td>
                            <input 
                                type="text" 
                                id="post-title-<?php echo $post['id']; ?>" 
                                value="<?php echo htmlspecialchars($post['title']); ?>" 
                                class="edit-input"
                            >
                        </td>
                        <td>
                            <textarea 
                                id="post-content-<?php echo $post['id']; ?>" 
                                class="edit-input"><?php echo htmlspecialchars($post['content']); ?></textarea>
                        </td>
                        <td><?php echo htmlspecialchars($post['subcategory_name']); ?></td>
                        <td>
                            <button 
                                class="small-button save-button" 
                                onclick="updatePost(<?php echo $post['id']; ?>)">
                                Zapisz
                            </button>
                            <button 
                                class="small-button delete-button" 
                                onclick="deletePost(<?php echo $post['id']; ?>)">
                                Usuń
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>