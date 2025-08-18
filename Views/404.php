<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
http_response_code(404);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Not Found · Bleeter</title>
  <link rel="stylesheet" href="../css/layout.css">
</head>
<body>
<div class="navbar">
  <a href="index.php" style="display:flex;align-items:center;gap:8px">
    <img class="logo" src="../assets/bleeter-logo.png" alt="Bleeter logo">
  </a>
  <nav>
    <a href="index.php">Home</a>
    <?php if (!empty($_SESSION['user_id'])): ?>
      <a href="profile.php">Profile</a>
      <a href="newtweet.php">New Tweet</a>
      <a href="logout.php">Logout</a>
    <?php else: ?>
      <a href="login.php">Login</a>
      <a href="register.php">Register</a>
    <?php endif; ?>
  </nav>
</div>

<div class="container">
  <div class="tweet" style="text-align:center;padding:24px">
    <img src="../assets/glitch-error-404-page_23-2148105404.avif" alt="404 not found" style="max-width:560px;margin:0 auto 16px;border-radius:12px">
    <h1 style="margin:0 0 8px">Page not found</h1>
    <p class="muted" style="margin:0 0 16px">The thing you’re looking for doesn’t exist (or moved).</p>
    <p><a href="index.php">← Back Home</a></p>
  </div>
</div>
</body>
</html>