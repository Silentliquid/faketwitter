<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../Models/Database.php';

$db  = new Database('tweetsclone');
$conn = $db->getPDO();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $pass     = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if ($username === '' || $email === '' || $pass === '' || $confirm === '') {
        $error = 'All fields are required.';
    } elseif ($pass !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $exists = $conn->prepare('SELECT 1 FROM users WHERE username=:u OR email=:e');
        $exists->execute([':u'=>$username, ':e'=>$email]);
        if ($exists->fetch()) {
            $error = 'Username or email already taken.';
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $ins  = $conn->prepare('INSERT INTO users (username, email, password) VALUES (:u, :e, :p)');
            $ins->execute([':u'=>$username, ':e'=>$email, ':p'=>$hash]);
            header('Location: login.php');
            exit;
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Register</title>
    <link rel="stylesheet" href="../css/layout.css">
</head>
<body>
<div class="navbar">
    <nav>
        <a href="login.php">Login</a>
        <a href="register.php">Register</a>
    </nav>
</div>

<div class="container">
    <?php if ($error): ?><div class="errors"><p><?= htmlspecialchars($error) ?></p></div><?php endif; ?>
    <div class="tweet-box">
        <form method="post" autocomplete="off">
            <input type="text" name="username" placeholder="Username" maxlength="50" required style="width:100%;padding:10px;margin-bottom:10px">
            <input type="email" name="email" placeholder="Email" maxlength="255" required style="width:100%;padding:10px;margin-bottom:10px">
            <input type="password" name="password" placeholder="Password" required style="width:100%;padding:10px;margin-bottom:10px">
            <input type="password" name="confirm" placeholder="Confirm Password" required style="width:100%;padding:10px;margin-bottom:10px">
            <button type="submit">Sign up</button>
        </form>
    </div>
</div>
</body>
</html>