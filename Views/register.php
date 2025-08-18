<?php
if ($_SERVER["REQUEST_METHOD"] ?? '' == "POST") {

    $username = trim($_POST["username"]);
    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    if (empty($username) || empty($email) || empty($password)) {
        $error = "All fields are required.";
    } else {
        $db = new Database('tweetsclone');


        $existingUser = $db->get('users', 'username = :username OR email = :email', [
            'username' => $username,
            'email' => $email
        ]);

        if ($existingUser) {
            $error = "Username or email is already taken.";
        } else {

            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $db->add('users', [
                'username' => $username,
                'email' => $email,
                'password' => $hashedPassword
            ]);

            header("Location: login.php");
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register</title>
    <link rel="stylesheet" href="css/layout.css">
</head>
<body>
<div class="navbar">
    <img src="../images/screenshot.jpg" alt="Logo" class="logo">
    <nav>
        <a href="index.php">Home</a>
        <a href="profile.php">Profile</a>
        <a href="login.php">Login</a>
    </nav>
</div>

<div class="container">
    <h2>Register</h2>
    <form method="POST" action="register.php">
        <input type="text" name="username" placeholder="Username" required>
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit">Register</button>
    </form>
    <?php if (isset($error)): ?>
        <p><?php echo $error; ?></p>
    <?php endif; ?>
</div>
</body>
</html>
