<?php
/*
    @project: d4tech-forum
    @author: Maciej "D4NTE" W.
    @perms: Nie zezwalam na wykorzystywanie mojego kodu bez mojej zgody.
    @file: create_post.php
*/
session_start();
require_once 'include/db.php';
require_once 'func/groups.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['username'])) {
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

$stmt = $pdo->prepare("SELECT is_accepted, account_type FROM forum_users WHERE username = :username");
$stmt->execute(['username' => $_SESSION['username']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || (int)$user['is_accepted'] !== 1) {
    exit('Twoje konto nie zostało jeszcze zatwierdzone przez administrację.');
}

$rules = [
    'special1' => [1,10,11,8,24],           // tylko owner, admin, creator
    'special2' => [2,9],                    // tylko owner, creator
];
$allowedSpecial1 = ['owner','admin','creator'];
$allowedSpecial2 = ['owner','creator'];

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$subcategory_id = isset($_GET['sub']) ? (int)$_GET['sub'] : 0;

if (!$subcategory_id) {
    die('Dział nie istnieje');
}

$tagStmt = $pdo->query("SELECT id, name, color FROM forum_tags ORDER BY name ASC");
$availableTags = $tagStmt->fetchAll(PDO::FETCH_ASSOC);

$accountType = $user['account_type'] ?? '';

if (in_array($subcategory_id, $rules['special1']) && !in_array($accountType, $allowedSpecial1)) {
    $groups = implode(', ', array_map(fn($g)=>renderGroup($pdo, $g), $allowedSpecial1));
    exit("W tym dziale nowe tematy mogą dodawać tylko: $groups");
}

if (in_array($subcategory_id, $rules['special2']) && !in_array($accountType, $allowedSpecial2)) {
    $groups = implode(', ', array_map(fn($g)=>renderGroup($pdo, $g), $allowedSpecial2));
    exit("W tym dziale nowe tematy mogą dodawać tylko: $groups");
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $attachments = [];

    if (!empty($title) && !empty($content)) {
        if (!empty($_FILES['attachments']['name'][0])) {
            $uploadDir = 'uploads/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

            foreach ($_FILES['attachments']['name'] as $key => $name) {
                $tmpName = $_FILES['attachments']['tmp_name'][$key];
                $uniqueName = uniqid() . '_' . basename($name);
                $target = $uploadDir . $uniqueName;

                $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'zip', 'rar', 'txt', 'mp4'];

                $maxFiles = 5;
                $maxSize = 2 * 1024 * 1024; // 2MB

                $names = $_FILES['attachments']['name'];
                $sizes = $_FILES['attachments']['size'];

                if (count($names) > $maxFiles) {
                    $error = "Możesz dodać maksymalnie $maxFiles załączników.";
                }

                foreach ($names as $idx => $name) {
                    if ($sizes[$idx] > $maxSize) {
                        $error = "Plik {$name} przekracza limit 2MB.";
                    }
                }


                if (in_array($ext, $allowed) && move_uploaded_file($tmpName, $target)) {
                    $attachments[] = $uniqueName;
                }
            }
        }

        function parseContent($text) {
            $text = preg_replace(
                '/https?:\/\/(www\.)?(youtube\.com\/watch\?v=|youtu\.be\/)([a-zA-Z0-9_-]+)/',
                '<iframe width="100%" height="315" src="https://www.youtube.com/embed/$3" frameborder="0" allowfullscreen></iframe>',
                $text
            );

            $bbcodes = [
                '/\[b\](.*?)\[\/b\]/i' => '<strong>$1</strong>',
                '/\[i\](.*?)\[\/i\]/i' => '<em>$1</em>',
                '/\[u\](.*?)\[\/u\]/i' => '<u>$1</u>',
                '/\[quote\](.*?)\[\/quote\]/is' => '<blockquote>$1</blockquote>',
                '/\[url=(.*?)\](.*?)\[\/url\]/i' => '<a href="$1" target="_blank">$2</a>'
            ];

            return preg_replace(array_keys($bbcodes), array_values($bbcodes), htmlspecialchars($text));
        }

        $stmt = $pdo->prepare("INSERT INTO forum_posts (title, content, user_id, subcategory_id, author, attachments, created_at) 
            VALUES (:title, :content, :user_id, :subcategory_id, :author, :attachments, NOW())");

        $stmt->execute([
            'title' => $title,
            'content' => $content,
            'user_id' => $user_id,
            'subcategory_id' => $subcategory_id,
            'author' => $username,
            'attachments' => json_encode($attachments)
        ]);

        $post_id = $pdo->lastInsertId();

        //if (!empty($_POST['tags']) && is_array($_POST['tags'])) {
        //    $tagInsert = $pdo->prepare("INSERT INTO forum_thread_tags (thread_id, tag_id) VALUES (?, ?)");
        //    foreach ($_POST['tags'] as $tag_id) {
        //        $tagInsert->execute([$post_id, (int)$tag_id]);
        //    }
        //}

        if (in_array($accountType, ['owner','admin','creator','mod']) 
            && !empty($_POST['tags']) 
            && is_array($_POST['tags'])) {
                $tagInsert = $pdo->prepare("INSERT INTO forum_thread_tags (thread_id, tag_id) VALUES (?, ?)");
                foreach ($_POST['tags'] as $tag_id) {
                    $tagInsert->execute([$post_id, (int)$tag_id]);
                }
        }


        header("Location: category.php?sub=$subcategory_id");
        exit;
    } else {
        $error = 'Wszystkie pola są wymagane!';
    }
}
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>uDantego.pl - Dodaj nowy temat</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="assets/styles/style.css">
    <link rel="stylesheet" href="assets/styles/style-createpost.css">
    <script src="https://cdn.tiny.cloud/1/omd0c0h56zsrfmo9t2up4661rsr4admynlsg0unwm8inm5sy/tinymce/8/tinymce.min.js" referrerpolicy="origin" crossorigin="anonymous"></script>
</head>
<body>
    <?php include 'include/header.php'; ?>

    <div class="content-create">
        <div class="info-box">
        <?php
        if (in_array($subcategory_id, $rules['special1'])) {
            echo "W tym dziale tematy mogą dodawać: ";
            echo implode(', ', array_map(fn($g)=>renderGroup($pdo,$g), $allowedSpecial1));
        } elseif (in_array($subcategory_id, $rules['special2'])) {
            echo "W tym dziale tematy mogą dodawać: ";
            echo implode(', ', array_map(fn($g)=>renderGroup($pdo,$g), $allowedSpecial2));
        } else {
            echo "W tym dziale każdy może dodać nowy temat.";
        }
        ?>
        </div>
        <h2>Dodaj nowy temat</h2>

        <?php if (isset($error)): ?>
            <p class="error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form action="create_post.php?sub=<?= $subcategory_id ?>" method="POST" enctype="multipart/form-data">
            <label for="title">Tytuł tematu:</label>
            <input type="text" name="title" id="title" required>

            <label for="content">Treść tematu:</label>
            <textarea id="content" name="content"></textarea>


            <?php if (in_array($accountType, ['owner','admin','creator','mod']) && !empty($availableTags)): ?>
                <?php if (!empty($availableTags)): ?>
                    <label>Wybierz tagi (opcjonalnie):</label>
                    <div class="tag-checkboxes">
                        <?php foreach ($availableTags as $tag): ?>
                            <label class="tag-label" style="background-color: <?= htmlspecialchars($tag['color']) ?>;">
                                <input type="checkbox" name="tags[]" value="<?= (int)$tag['id'] ?>">
                                <?= htmlspecialchars($tag['name']) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <label for="attachments">Załączniki (opcjonalnie):</label>
            <input type="file" name="attachments[]" multiple>

            <button type="submit">Dodaj temat</button>
        </form>
    </div>

    <?php include 'include/footer.php'; ?>

    <script>
    document.addEventListener("DOMContentLoaded", function () {
        const maxTags = 2;
        const tagCheckboxes = document.querySelectorAll('input[name="tags[]"]');

        function updateCheckboxState() {
            const checkedCount = Array.from(tagCheckboxes).filter(cb => cb.checked).length;

            tagCheckboxes.forEach(cb => {
                if (!cb.checked) {
                    cb.disabled = checkedCount >= maxTags;
                }
            });
        }

        tagCheckboxes.forEach(cb => {
            cb.addEventListener('change', updateCheckboxState);
        });

        updateCheckboxState(); 
    });
    </script>

<script>
tinymce.init({
    selector: '#content',
    height: 400,
    menubar: false,
    plugins: 'lists link image media emoticons codesample code',
    toolbar: 'undo redo | bold italic underline h1 h2 h3 forecolor fontsize backcolor | alignleft aligncenter alignright | bullist numlist | link image media emoticons | code',
    skin: 'oxide-dark',
    content_css: 'dark',
    branding: false,
    placeholder: 'Wprowadź treść posta...',
    images_upload_url: 'func/upload_image.php',
    automatic_uploads: true,
    file_picker_types: 'image',
    images_upload_handler: function (blobInfo, success, failure) {
        const formData = new FormData();
        formData.append('file', blobInfo.blob(), blobInfo.filename());

        fetch('func/upload_image.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(json => success(json.location))
        .catch(() => failure('Upload failed'));
    }
});
</script>
</body>
</html>