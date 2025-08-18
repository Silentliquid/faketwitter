=<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../Models/Database.php';
$db  = new Database('tweetsclone');
$conn = $db->getPDO();

$path = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
$maybe = basename($path) !== 'profile.php' ? basename($path) : '';
$username = trim($_GET['username'] ?? $maybe);

if ($username === '' && !empty($_SESSION['username'])) {
    $username = $_SESSION['username'];
}

$u = $conn->prepare('SELECT id, username FROM users WHERE username = :u');
$u->execute([':u' => $username]);
$profile = $u->fetch(PDO::FETCH_ASSOC);

if (!$profile) {
    http_response_code(404);
    include __DIR__ . '/404.php';
    exit;
}

$profileId = (int)$profile['id'];
$me        = (int)($_SESSION['user_id'] ?? 0);
$amSelf    = $me && $me === $profileId;

$t = $conn->prepare("
  SELECT id, content, image_path, created_at
  FROM tweets
  WHERE user_id = :uid
  ORDER BY created_at DESC
");
$t->execute([':uid' => $profileId]);
$tweets = $t->fetchAll(PDO::FETCH_ASSOC);

$c1 = $conn->prepare('SELECT COUNT(*) FROM follows WHERE followee_id = :pid'); // followers
$c1->execute([':pid' => $profileId]);
$followersCount = (int)$c1->fetchColumn();

$c2 = $conn->prepare('SELECT COUNT(*) FROM follows WHERE follower_id = :pid'); // following
$c2->execute([':pid' => $profileId]);
$followingCount = (int)$c2->fetchColumn();

$followers = $conn->prepare("
  SELECT u.username
  FROM follows f
  JOIN users u ON u.id = f.follower_id
  WHERE f.followee_id = :pid
  ORDER BY u.username
");
$followers->execute([':pid' => $profileId]);
$followers = $followers->fetchAll(PDO::FETCH_ASSOC);

$following = $conn->prepare("
  SELECT u.username
  FROM follows f
  JOIN users u ON u.id = f.followee_id
  WHERE f.follower_id = :pid
  ORDER BY u.username
");
$following->execute([':pid' => $profileId]);
$following = $following->fetchAll(PDO::FETCH_ASSOC);

$isFollowing = false;
if ($me && !$amSelf) {
    $chk = $conn->prepare('SELECT 1 FROM follows WHERE follower_id = :me AND followee_id = :them');
    $chk->execute([':me' => $me, ':them' => $profileId]);
    $isFollowing = (bool)$chk->fetchColumn();
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>@<?= htmlspecialchars($profile['username']) ?> · Profile</title>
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
        <?php if ($me): ?><a href="newtweet.php">New Tweet</a><a href="logout.php">Logout</a><?php else: ?><a href="login.php">Login</a><a href="register.php">Register</a><?php endif; ?>
    </nav>
</div>

<div class="timeline">
    <div class="profile-header">
        <div class="profile-title">@<?= htmlspecialchars($profile['username']) ?><?= $amSelf ? ' (You)' : '' ?></div>
        <div class="profile-right">
            <?php if ($me && !$amSelf): ?>
                <form action="follow.php" method="post" class="inline">
                    <input type="hidden" name="followee_id" value="<?= $profileId ?>">
                    <input type="hidden" name="username" value="<?= htmlspecialchars($profile['username']) ?>">
                    <input type="hidden" name="action" value="<?= $isFollowing ? 'unfollow' : 'follow' ?>">
                    <button type="submit"><?= $isFollowing ? 'Unfollow' : 'Follow' ?></button>
                </form>
            <?php endif; ?>
            <div class="counts">
                <a class="count-pill" href="#followers"><?= $followersCount ?> Followers</a>
                <a class="count-pill" href="#following"><?= $followingCount ?> Following</a>
            </div>
        </div>
    </div>

    <div class="tweets">
        <?php if (!$tweets): ?>
            <div class="tweet"><p class="muted">No tweets yet.</p></div>
        <?php else: foreach ($tweets as $tweet): ?>
            <article class="tweet">
                <header>
                    <time datetime="<?= htmlspecialchars($tweet['created_at']) ?>"><?= htmlspecialchars($tweet['created_at']) ?></time>
                </header>

                <?php if (!empty($tweet['content'])): ?>
                    <p><?= nl2br(htmlspecialchars($tweet['content'])) ?></p>
                <?php endif; ?>

                <?php if (!empty($tweet['image_path'])): ?>
                    <img src="../<?= htmlspecialchars($tweet['image_path']) ?>" alt="">
                <?php endif; ?>
            </article>
        <?php endforeach; endif; ?>
    </div>

    <section class="card connections">
        <div class="two-col">
            <div>
                <h3 id="followers">Followers (<?= $followersCount ?>)</h3>
                <?php if (!$followersCount): ?>
                    <p class="muted">No followers yet.</p>
                <?php else: ?>
                    <ul class="userlist">
                        <?php foreach ($followers as $row): ?>
                            <li><a href="profile.php?username=<?= urlencode($row['username']) ?>">@<?= htmlspecialchars($row['username']) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
            <div>
                <h3 id="following">Following (<?= $followingCount ?>)</h3>
                <?php if (!$followingCount): ?>
                    <p class="muted">Not following anyone.</p>
                <?php else: ?>
                    <ul class="userlist">
                        <?php foreach ($following as $row): ?>
                            <li><a href="profile.php?username=<?= urlencode($row['username']) ?>">@<?= htmlspecialchars($row['username']) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>
</body>
</html>