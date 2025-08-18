<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../Models/Database.php';

$db  = new Database('tweetsclone');
$conn = $db->getPDO();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username and password required.';
    } else {
        $stmt = $conn->prepare('SELECT id, username, password FROM users WHERE username = :u');
        $stmt->execute([':u' => $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($password, $user['password'])) {
            $error = 'Invalid username or password.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id']  = (int)$user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['loggedin'] = true;
            header('Location: index.php');
            exit;
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Login</title>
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
            <input type="password" name="password" placeholder="Password" required style="width:100%;padding:10px;margin-bottom:10px">
            <button type="submit">Sign in</button>
        </form>
    </div>
</div>
</body>
</html>