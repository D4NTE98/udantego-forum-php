<?php
require '../include/db.php';
session_start();

// Sprawdzenie uprawnień
$stmt = $pdo->prepare("
    SELECT g.permission_level 
    FROM forum_users u
    JOIN forum_groups g ON u.account_type = g.name
    WHERE u.id = :uid
");
$stmt->execute(['uid' => $_SESSION['user_id']]);
if ((int)$stmt->fetchColumn() < 60) {
    die("Brak uprawnień.");
}

$post_id = (int)$_GET['post_id'];

// Jeśli przesłano formularz
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_subcat_id = (int)$_POST['subcategory_id'];
    $stmt = $pdo->prepare("UPDATE forum_posts SET subcategory_id = ? WHERE id = ?");
    $stmt->execute([$new_subcat_id, $post_id]);
    header("Location: post.php?id=" . $post_id);
    exit;
}

// Pobranie listy kategorii i podkategorii
$subcategories = $pdo->query("
    SELECT id, name, parent_id 
    FROM forum_subcategories 
    ORDER BY parent_id ASC, name ASC
")->fetchAll(PDO::FETCH_ASSOC);

// Grupujemy w strukturę kategorii -> podkategorie
$categories = [];
foreach ($subcategories as $row) {
    if ((int)$row['parent_id'] === 0) {
        $categories[$row['id']] = [
            'name' => $row['name'],
            'subs' => []
        ];
    } else {
        if (isset($categories[$row['parent_id']])) {
            $categories[$row['parent_id']]['subs'][] = [
                'id' => $row['id'],
                'name' => $row['name']
            ];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
<meta charset="UTF-8">
<title>Przenieś temat - uDantego.pl</title>
<link rel="stylesheet" href="assets/styles/style.css">
<style>
    @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');

    :root {
        --accent: #e74c3c;        
        --accent-hover: #c0392b;
        --accent-glow: rgba(255, 76, 76, 0.4);
    }

    body {
        margin: 0;
        font-family: 'Poppins', sans-serif;
        background: linear-gradient(to bottom, #0f0f0f, #0f0f0f);
        color: #f0f0f0;
        background: url('https://udantego.pl/assets/img/panel.png');
        background-image: url('https://udantego.pl/assets/img/panel.png');
        background-size: cover; 
        background-position: center;
    }

    a {
        color: var(--accent);
        text-decoration: none;
        transition: color 0.3s ease, opacity 0.3s ease;
    }

    .move-container {
        background: #121212;
        max-width: 500px;
        margin: auto;
        padding: 20px;
        border-radius: 12px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    }
    h1 {
        font-size: 20px;
        margin-bottom: 15px;
        color: #333;
        border-bottom: 1px solid #ddd;
        padding-bottom: 8px;
    }
    label {
        display: block;
        font-weight: bold;
        margin-bottom: 8px;
        color: #555;
    }
    select {
        width: 100%;
        padding: 8px;
        font-size: 14px;
        border-radius: 6px;
        border: 1px solid #ccc;
        background-color: #fff;
    }
    option {
        padding: 4px;
    }
    button {
        margin-top: 15px;
        background-color: #e74c3c;
        color: white;
        padding: 8px 16px;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        font-size: 14px;
    }
    button:hover {
        background-color: #aa3427ff;
    }
</style>
</head>
<body>
    <div class="move-container">
        <h1>Przenieś temat</h1>
        <form method="post">
            <label>Wybierz nowy dział/poddział:</label>
            <select name="subcategory_id" required>
                <?php foreach ($categories as $cat_id => $cat): ?>
                    <optgroup label="<?= htmlspecialchars($cat['name']) ?>">
                        <option value="<?= $cat_id ?>"><?= htmlspecialchars($cat['name']) ?> (Dział główny)</option>
                        <?php foreach ($cat['subs'] as $sub): ?>
                            <option value="<?= $sub['id'] ?>">↳ <?= htmlspecialchars($sub['name']) ?></option>
                        <?php endforeach; ?>
                    </optgroup>
                <?php endforeach; ?>
            </select>
            <button type="submit">Przenieś</button>
        </form>
    </div>
</body>
</html>
