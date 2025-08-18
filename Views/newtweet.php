<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }

require_once __DIR__ . '/../Models/Database.php';
$db  = new Database('tweetsclone');
$conn = $db->getPDO();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $content   = trim($_POST['content'] ?? '');
    $imagePath = null;

    if (!empty($_FILES['tweet_image']) && $_FILES['tweet_image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = dirname(__DIR__) . '/uploads';
        if (!is_dir($uploadDir)) { mkdir($uploadDir, 0775, true); }
        $ext = strtolower(pathinfo($_FILES['tweet_image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif','webp'];
        if (in_array($ext, $allowed, true)) {
            $safe = bin2hex(random_bytes(8)) . ($ext ? ".$ext" : '');
            $dest = $uploadDir . '/' . $safe;
            if (move_uploaded_file($_FILES['tweet_image']['tmp_name'], $dest)) {
                $imagePath = 'uploads/' . $safe;
            } else {
                $errors[] = 'Upload failed.';
            }
        } else {
            $errors[] = 'Unsupported image type.';
        }
    }

    if ($content === '' && !$imagePath) {
        $errors[] = 'Tweet cannot be empty.';
    }

    if (!$errors) {
        $ins = $conn->prepare("
      INSERT INTO tweets (user_id, content, image_path, created_at)
      VALUES (:u, :c, :p, NOW())
    ");
        $ins->execute([
                ':u' => (int)$_SESSION['user_id'],
                ':c' => $content,
                ':p' => $imagePath
        ]);
        header('Location: index.php');
        exit;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>New Tweet</title>
    <link rel="stylesheet" href="../css/layout.css">
</head>
<body>
<div class="navbar">
    <nav>
        <a href="index.php">Home</a>
        <a href="profile.php">Profile</a>
        <a href="logout.php">Logout</a>
    </nav>
</div>

<div class="container">
    <?php if ($errors): ?><div class="errors"><?php foreach ($errors as $e): ?><p><?= htmlspecialchars($e) ?></p><?php endforeach; ?></div><?php endif; ?>
    <div class="tweet-box">
        <form method="post" enctype="multipart/form-data">
            <textarea name="content" rows="3" maxlength="280" placeholder="What’s happening?"></textarea>
            <input type="file" name="tweet_image" accept="image/*">
            <button type="submit">Tweet</button>
        </form>
    </div>
</div>
</body>
</html>