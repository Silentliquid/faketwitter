<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }

require_once __DIR__ . '/../Models/Database.php';
$db  = new Database('tweetsclone');
$conn = $db->getPDO();

$me = (int)$_SESSION['user_id'];

$stmt = $conn->query("
  SELECT t.id, t.user_id, t.content, t.image_path, t.created_at, u.username
  FROM tweets t
  JOIN users u ON u.id = t.user_id
  ORDER BY t.created_at DESC
");
$tweets = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Home · Latest Tweets</title>
    <link rel="stylesheet" href="../css/layout.css">
</head>
<body>
<div class="navbar">
    <a href="index.php" style="display:flex;align-items:center;gap:8px">
        <img class="logo" src="../assets/bleeter-logo.png" alt="Bleeter">
    </a>
    <nav>
        <a href="index.php">Home</a>
        <a href="profile.php">Profile</a>
        <a href="newtweet.php">New Tweet</a>
        <a href="logout.php">Logout</a>
    </nav>
</div>

<div class="timeline">
    <?php if (!$tweets): ?>
        <div class="notice">No tweets yet.</div>
    <?php else: ?>
        <div class="tweets">
            <?php foreach ($tweets as $tweet): ?>
                <article class="tweet">
                    <header>
                        <a href="profile.php?username=<?= urlencode($tweet['username']) ?>">@<?= htmlspecialchars($tweet['username']) ?></a>
                        <time datetime="<?= htmlspecialchars($tweet['created_at']) ?>"><?= htmlspecialchars($tweet['created_at']) ?></time>
                    </header>

                    <?php if (!empty($tweet['content'])): ?>
                        <p><?= nl2br(htmlspecialchars($tweet['content'])) ?></p>
                    <?php endif; ?>

                    <?php if (!empty($tweet['image_path'])): ?>
                        <img src="../<?= htmlspecialchars($tweet['image_path']) ?>" alt="">
                    <?php endif; ?>

                    <?php
                    $q = $conn->prepare("SELECT COUNT(*) FROM likes WHERE tweet_id = ?");
                    $q->execute([$tweet['id']]);
                    $likeCount = (int)$q->fetchColumn();

                    $q = $conn->prepare("SELECT 1 FROM likes WHERE tweet_id = ? AND user_id = ?");
                    $q->execute([$tweet['id'], $me]);
                    $liked = (bool)$q->fetchColumn();
                    ?>
                    <form action="likes.php" method="post" class="inline">
                        <input type="hidden" name="tweet_id" value="<?= (int)$tweet['id'] ?>">
                        <button type="submit"><?= $liked ? '💔 Unlike' : '❤️ Like' ?></button>
                        <span><?= $likeCount ?> like<?= $likeCount === 1 ? '' : 's' ?></span>
                    </form>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
</body>
</html>