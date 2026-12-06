<?php
/*
    @project: d4tech-forum
    @author: Maciej "D4NTE" W.
    @perms: Nie zezwalam na wykorzystywanie mojego kodu bez mojej zgody.
    @file: admin/admin_subcategories.php
*/
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

require_once '../include/db.php';

// Wyszukiwanie
$searchQuery = $_GET['search'] ?? '';
$query = "
    SELECT s.id, s.name, s.category_id, s.parent_id, c.name AS category_name
    FROM forum_subcategories s
    JOIN forum_categories c ON s.category_id = c.id
    WHERE s.name LIKE :search
";
$stmt = $pdo->prepare($query);
$stmt->execute(['search' => "%$searchQuery%"]);
$subcategories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Pobierz listę wszystkich subkategorii do wyboru parent_id
$allSubcategoriesStmt = $pdo->query("SELECT id, name FROM forum_subcategories");
$allSubcategories = $allSubcategoriesStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Zarządzanie podkategoriami</title>
    <link rel="stylesheet" href="../assets/styles/style-admin.css">
</head>
<body>

<div class="admin-content">
    <h2>Zarządzanie podkategoriami (z obsługą poddziałów)</h2>
    <div class="management-bar">
        <form method="get" class="search-form">
            <input type="text" name="search" placeholder="Szukaj podkategorii..." value="<?= htmlspecialchars($searchQuery); ?>">
            <button type="submit" class="small-button">Szukaj</button>
        </form>
        <button class="small-button add-button">Dodaj podkategorię</button>
    </div>
    <table class="admin-table">
        <thead>
        <tr>
            <th>ID</th>
            <th>Nazwa</th>
            <th>Kategoria</th>
            <th>Poddział nadrzędny</th>
            <th>Akcje</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($subcategories as $sub): ?>
            <tr>
                <td><?= $sub['id'] ?></td>
                <td>
                    <input type="text" id="name-<?= $sub['id'] ?>" value="<?= htmlspecialchars($sub['name']) ?>" class="edit-input">
                </td>
                <td><?= htmlspecialchars($sub['category_name']) ?></td>
                <td>
                    <select id="parent-<?= $sub['id'] ?>" class="edit-select">
                        <option value="">Brak</option>
                        <?php foreach ($allSubcategories as $option): ?>
                            <?php if ($option['id'] != $sub['id']): ?>
                                <option value="<?= $option['id'] ?>" <?= $option['id'] == $sub['parent_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($option['name']) ?>
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </td>
                <td>
                    <button class="small-button save-button" onclick="updateSubcategory(<?= $sub['id'] ?>)">Zapisz</button>
                    <button class="small-button delete-button" onclick="deleteSubcategory(<?= $sub['id'] ?>)">Usuń</button>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>
    async function updateSubcategory(id) {
        const name = document.getElementById('name-' + id).value;
        const parentId = document.getElementById('parent-' + id).value;

        const res = await fetch('func/admin_update_subcategory.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({id, name, parent_id: parentId})
        });

        const result = await res.json();
        alert(result.success ? 'Zaktualizowano.' : 'Błąd przy aktualizacji.');
        if (result.success) location.reload();
    }

    async function deleteSubcategory(id) {
        if (!confirm('Na pewno usunąć?')) return;
        const res = await fetch('func/admin_delete_subcategory.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({id})
        });

        const result = await res.json();
        alert(result.success ? 'Usunięto.' : 'Błąd przy usuwaniu.');
        if (result.success) location.reload();
    }
</script>


</body>
</html>
