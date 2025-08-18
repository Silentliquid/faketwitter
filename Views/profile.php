<?php
require_once '../Models/Database.php';
require_once '../Views/follow.php';

session_start();

$db = new Database('tweetsclone');
$conn = $db->getPDO();
$follow = new Follow($conn);

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("Location: login.php");
    exit;
}


if (isset($_GET['username'])) {
    $username = $_GET['username'];


    $user = $db->get('users', 'username = :username', ['username' => $username]);

    if ($user) {
        $userId = $user[0]['id']; // Get the user ID
        $tweets = $db->get('tweets', 'user_id = :user_id', ['user_id' => $userId]);
        $isFollowing = $follow->isFollowing($_SESSION['user_id'], $userId);
    } else {

        echo "User not found.";
        exit;
    }
} else {

    $userId = $_SESSION['user_id'];
    $username = $_SESSION['username'];
    $tweets = $db->get('tweets', 'user_id = :user_id', ['user_id' => $userId]);
    $isFollowing = false;
}


$followedUsers = $conn->prepare("SELECT u.username FROM users u JOIN follows f ON u.id = f.followee_id WHERE f.follower_id = :follower_id");
$followedUsers->execute(['follower_id' => $_SESSION['user_id']]);
$followedUsersList = $followedUsers->fetchAll(PDO::FETCH_ASSOC);

// Handle follow/unfollow action
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['follow'])) {
        $follow->follow($_SESSION['user_id'], $userId);
    } elseif (isset($_POST['unfollow'])) {
        $follow->unfollow($_SESSION['user_id'], $userId);
    }
    header("Location: profile.php?username=" . urlencode($username));
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($username); ?>'s Profile</title>
    <link rel="stylesheet" href="css/layout.css">
</head>
<body>
<div class="navbar">
    <img src="../images/screenshot.jpg" alt="Logo" class="logo">
    <nav>
        <a href="index.php">Home</a>
        <a href="register.php">Register</a>
        <a href="login.php">Login</a>
        <a href="profile.php">Your Profile</a>
    </nav>
</div>

<div class="container">
    <div class="profile-content">
        <div class="main-content">
            <h2><?php echo htmlspecialchars($username); ?>'s Profile</h2>

            <!-- Follow/Unfollow Button -->
            <?php if ($_SESSION['user_id'] !== $userId): ?>
                <form method="POST" action="profile.php?username=<?php echo urlencode($username); ?>">
                    <?php if ($isFollowing): ?>
                        <button type="submit" name="unfollow">Unfollow</button>
                    <?php else: ?>
                        <button type="submit" name="follow">Follow</button>
                    <?php endif; ?>
                </form>
            <?php endif; ?>

            <div class="tweets">
                <?php if (!empty($tweets)): ?>
                    <?php foreach ($tweets as $tweet): ?>
                        <div class="tweet">
                            <p><?php echo htmlspecialchars($tweet['content']); ?></p>
                            <?php if ($tweet['image_data']): ?>
                                <img src="data:image/jpeg;base64,<?php echo base64_encode($tweet['image_data']); ?>" alt="Tweet Image" style="max-width: 100%; height: auto;">
                            <?php endif; ?>
                            <span>Posted at <?php echo $tweet['created_at']; ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No tweets found.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="sidebar">
            <h3>People You Follow</h3>
            <ul>
                <?php if (!empty($followedUsersList)): ?>
                    <?php foreach ($followedUsersList as $followedUser): ?>
                        <li><a href="profile.php?username=<?php echo urlencode($followedUser['username']); ?>"><?php echo htmlspecialchars($followedUser['username']); ?></a></li>
                    <?php endforeach; ?>
                <?php else: ?>
                    <li>You are not following anyone yet.</li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</div>
</body>
</html>

