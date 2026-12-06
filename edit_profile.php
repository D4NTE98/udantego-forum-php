<?php
//ini_set('display_errors', 1);
//error_reporting(E_ALL);

session_start();
require_once 'include/db.php'; 

if (!isset($_SESSION['username'])) {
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

$username = $_SESSION['username'];
$query = "SELECT * FROM forum_users WHERE username = :username";
$stmt = $pdo->prepare($query);
$stmt->execute(['username' => $username]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo "Nie znaleziono użytkownika.";
    exit;
}

$selectedStatus = $user['relationship_status'] ?? '';
$selectedPartnerId = $user['relationship_with'] ?? null;
$gender = $user['gender'];
$oppositeGender = $gender === 'male' ? 'female' : 'male';

$stmt = $pdo->prepare("SELECT id, username FROM forum_users WHERE gender = :opposite AND username != :current_user_id");
$stmt->execute(['opposite' => $oppositeGender, 'current_user_id' => $user['username']]);
$oppositeUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newUsername = $user['username'];
    $newEmail = !empty($_POST['email']) ? trim($_POST['email']) : $user['email'];
    $avatar = $user['avatar'];
    $background = $user['background'];

    $errors = [];

    $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];
    $maxAvatarSize = 2 * 1024 * 1024; // 2 MB
    $maxAvatarWidth = 500;
    $maxAvatarHeight = 500;

    $maxBgSize = 3 * 1024 * 1024; // 3 MB
    $maxBgWidth = 1920;
    $maxBgHeight = 1080;

    if (!empty($_FILES['avatar']['name']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $avatarTmp = $_FILES['avatar']['tmp_name'];
        $avatarType = mime_content_type($avatarTmp);
        $avatarSize = $_FILES['avatar']['size'];

        $avatarInfo = getimagesize($avatarTmp);
        $avatarWidth = $avatarInfo[0];
        $avatarHeight = $avatarInfo[1];

        if (!in_array($avatarType, $allowedTypes) || $avatarType === 'image/gif') {
            $errors[] = "Nieprawidłowy typ pliku avatara. Dozwolone: JPG, JPEG, PNG. GIFy są niedozwolone.";
        }

        if ($avatarSize > $maxAvatarSize) {
            $errors[] = "Avatar jest za duży. Maksymalna waga to 2 MB.";
        }

        if ($avatarWidth > $maxAvatarWidth || $avatarHeight > $maxAvatarHeight) {
            $errors[] = "Zbyt duża rozdzielczość avatara. Maksymalnie 500x500 px.";
        }

        $avatarFileName = time() . '_' . basename($_FILES['avatar']['name']);
        $avatarTarget = 'uploads/avatars/' . $avatarFileName;
        if (move_uploaded_file($avatarTmp, $avatarTarget)) {
            $avatar = $avatarTarget;
        }
    }

    if (!empty($_FILES['background']['name']) && $_FILES['background']['error'] === UPLOAD_ERR_OK) {
        $bgTmp = $_FILES['background']['tmp_name'];
        $bgType = mime_content_type($bgTmp);
        $bgSize = $_FILES['background']['size'];

        $bgInfo = getimagesize($bgTmp);
        $bgWidth = $bgInfo[0];
        $bgHeight = $bgInfo[1];

        if (!in_array($avatarType, $allowedTypes) || $avatarType === 'image/gif') {
            $errors[] = "Nieprawidłowy typ pliku avatara. Dozwolone: JPG, JPEG, PNG. GIFy są niedozwolone.";
        }

        if ($bgSize > $maxBgSize) {
            $errors[] = "Tło jest za duże. Maksymalna waga to 3 MB.";
        }

        if ($bgWidth > $maxBgWidth || $bgHeight > $maxBgHeight) {
            $errors[] = "Zbyt duża rozdzielczość tła. Maksymalnie 1920x1080 px.";
        }

        $backgroundFileName = time() . '_' . basename($_FILES['background']['name']);
        $backgroundTarget = 'uploads/backgrounds/' . $backgroundFileName;
        if (move_uploaded_file($bgTmp, $backgroundTarget)) {
            $background = $backgroundTarget;
        }
    }

    if (!empty($_POST['password'])) {
        $newPassword = password_hash(trim($_POST['password']), PASSWORD_BCRYPT);

        $updateQuery = "
            UPDATE forum_users 
            SET username = :username, email = :email, password_hash = :password, avatar = :avatar, background = :background 
            WHERE id = :id
        ";
        $params = [
            'username' => $newUsername,
            'email' => $newEmail,
            'password' => $newPassword,
            'avatar' => $avatar,
            'background' => $background,
            'id' => $user['id']
        ];
    } else {
        $updateQuery = "
            UPDATE forum_users 
            SET username = :username, email = :email, avatar = :avatar, background = :background 
            WHERE id = :id
        ";
        $params = [
            'username' => $newUsername,
            'email' => $newEmail,
            'avatar' => $avatar,
            'background' => $background,
            'id' => $user['id']
        ];
    }

    $updateStmt = $pdo->prepare($updateQuery);
    if (!$updateStmt->execute($params)) {
        print_r($updateStmt->errorInfo());
        exit;
    }

    $_SESSION['username'] = $newUsername;

    header('Location: profile.php');

    /* aktualizacja statusu, bio i lokalizacji */
    $status = $_POST['status'] ?? 'online';
    $bio = trim($_POST['bio'] ?? '');
    $location = trim($_POST['location'] ?? '');

    $stmt = $pdo->prepare("UPDATE forum_users SET status = :status, bio = :bio, location = :location WHERE username = :username");
    $stmt->execute([
        'status' => in_array($status, ['online', 'away', 'offline']) ? $status : 'online',
        'bio' => mb_substr($bio, 0, 250),
        'location' => mb_substr($location, 0, 100),
        'username' => $_SESSION['username']
    ]);

    $relationshipStatus = $_POST['relationship_status'] ?? '';
    $relationshipWith = ($relationshipStatus === 'w związku') ? ($_POST['relationship_with'] ?? null) : null;

    if ($relationship_status === 'w związku' && !empty($relationship_with)) {
        $stmt = $pdo->prepare("SELECT gender, relationship_status, relationship_with FROM forum_users WHERE username = ?");
        $stmt->execute([$relationship_with]);
        $partnerData = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$partnerData) {
            $errors[] = "Wybrany użytkownik nie istnieje.";
        } elseif ($partnerData['gender'] === $gender) {
            $errors[] = "Można być w związku tylko z osobą o przeciwniej płci.";
        } elseif ($partnerData['relationship_status'] === 'w związku') {
            $errors[] = "Wybrany użytkownik jest już w związku z kimś innym.";
        }
    }


    $stmt2 = $pdo->prepare("UPDATE forum_users SET relationship_status = :status, relationship_with = :with WHERE username = :username");
    $stmt2->execute([
        'status' => $relationshipStatus,
        'with' => $relationshipWith,
        'username' => $_SESSION['username']
    ]);

    exit;
}
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="assets/styles/style-edit_profile.css">
    <title>uDantego.pl - Edytuj profil</title>
</head>
<body>
    <?php include 'include/header.php'; ?>

    <div class="edit-profile-container">
        <h2>Edytuj swój profil</h2>
        <?php if (!empty($errors)): ?>
            <div class="form-alert">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form action="edit_profile.php" method="POST" enctype="multipart/form-data">
            <label for="email">E-mail:</label>
            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>">

            <label for="password">Nowe hasło:</label>
            <input type="password" id="password" name="password" placeholder="Pozostaw puste, jeśli nie chcesz zmieniać">

            <label for="avatar">Avatar:</label>
            <input type="file" id="avatar" name="avatar" accept="image/*">

            <label for="background">Tło profilu:</label>
            <input type="file" id="background" name="background" accept="image/*">

            <label for="status">Status:</label>
            <select name="status" id="status">
                <option value="online" <?= $user['status'] === 'online' ? 'selected' : '' ?>>Dostępny</option>
                <option value="away" <?= $user['status'] === 'away' ? 'selected' : '' ?>>Zajęty</option>
                <option value="offline" <?= $user['status'] === 'offline' ? 'selected' : '' ?>>Niedostępny</option>
            </select>

            <label for="bio">Bio (max 250 znaków):</label>
            <textarea name="bio" id="bio" maxlength="250"><?= htmlspecialchars($user['bio']) ?></textarea>

            <label for="location">Lokalizacja (miasto / region):</label>
            <input type="text" id="location" name="location" maxlength="100" value="<?= htmlspecialchars($user['location'] ?? '') ?>">

            <div class="input-group">
                <label for="relationship_status">Status związku:</label>
                <select name="relationship_status" id="relationship_status" onchange="togglePartnerField()">
                    <option value="">-- wybierz --</option>
                    <option value="wolny" <?= $selectedStatus === 'wolny' ? 'selected' : '' ?>>Wolny(a)</option>
                    <option value="w związku" <?= $selectedStatus === 'w związku' ? 'selected' : '' ?>>W związku</option>
                    <option value="skomplikowane" <?= $selectedStatus === 'skomplikowane' ? 'selected' : '' ?>>To skomplikowane</option>
                </select>
            </div>

            <div class="input-group" id="partnerField" style="<?= $selectedStatus === 'w związku' ? '' : 'display: none;' ?>">
                <label for="relationship_with">Z kim jesteś w związku?</label>
                <select name="relationship_with">
                    <option value="">-- wybierz użytkownika --</option>
                    <?php foreach ($oppositeUsers as $partner): ?>
                        <option value="<?= $partner['username'] ?>" <?= $selectedPartnerId == $partner['username'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($partner['username']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <script>
            function togglePartnerField() {
                const status = document.getElementById("relationship_status").value;
                document.getElementById("partnerField").style.display = status === "w związku" ? "" : "none";
            }
            </script>

            <button type="submit" class="button">Zapisz zmiany</button>
        </form>
    </div>

    <?php include 'include/footer.php'; ?>
</body>
</html>
