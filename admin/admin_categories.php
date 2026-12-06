<?php
/*
    @project: d4tech-forum
    @author: Maciej "D4NTE" W.
    @perms: Nie zezwalam na wykorzystywanie mojego kodu bez mojej zgody.
    @file: admin/admin_categories.php
*/
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

require_once '../include/db.php';

$searchQuery = isset($_GET['search']) ? $_GET['search'] : '';
$query = "SELECT * FROM forum_categories WHERE name LIKE :search ORDER BY `order` ASC";
$stmt = $pdo->prepare($query);
$stmt->execute(['search' => '%' . $searchQuery . '%']);
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../assets/styles/style-admin.css">
    <title>Zarządzanie kategoriami</title>
    <script>
        async function updateCategory(id) {
            const inputField = document.getElementById(`category-name-${id}`);
            const newName = inputField.value;

            const response = await fetch('func/admin_update_category.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id, name: newName })
            });

            const result = await response.json();
            if (result.success) {
                alert('Nazwa kategorii została zaktualizowana.');
                location.reload();
            } else {
                alert('Wystąpił problem przy aktualizacji kategorii.');
            }
        }

        async function deleteCategory(id) {
            if (confirm('Czy na pewno chcesz usunąć tę kategorię?')) {
                const response = await fetch('func/admin_delete_category.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id })
                });

                const result = await response.json();
                if (result.success) {
                    alert('Kategoria została usunięta.');
                    location.reload();
                } else {
                    alert('Wystąpił problem przy usuwaniu kategorii.');
                }
            }
        }
    </script>
</head>
<body>
    <div class="admin-content">
        <h2>Zarządzanie kategoriami</h2>
        <div class="management-bar">
            <form method="get" class="search-form">
                <input type="text" name="search" placeholder="Szukaj kategorii..." value="<?php echo htmlspecialchars($searchQuery); ?>">
                <button type="submit" class="small-button">Szukaj</button>
            </form>
            <button class="small-button add-button">Dodaj kategorię</button>
        </div>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nazwa kategorii</th>
                    <th>Akcje</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $category): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($category['id']); ?></td>
                        <td>
                            <input 
                                type="text" 
                                id="category-name-<?php echo $category['id']; ?>" 
                                value="<?php echo htmlspecialchars($category['name']); ?>" 
                                class="edit-input"
                            >
                        </td>
                        <td>
                            <button 
                                class="small-button save-button" 
                                onclick="updateCategory(<?php echo $category['id']; ?>)">
                                Zapisz
                            </button>
                            <button 
                                class="small-button delete-button" 
                                onclick="deleteCategory(<?php echo $category['id']; ?>)">
                                Usuń
                            </button>
                            <button class="small-button" onclick="moveCategory(<?= $category['id']; ?>, 'up')">↑</button>
                            <button class="small-button" onclick="moveCategory(<?= $category['id']; ?>, 'down')">↓</button>

                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <script>
        async function moveCategory(id, direction) {
            const response = await fetch('func/admin_move_category.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id, direction })
            });

            const result = await response.json();
            if (result.success) {
                location.reload();
            } else {
                alert('Nie udało się przesunąć kategorii.');
            }
        }
    </script>
</body>
</html>
