<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (empty($_SESSION['user_id']) || empty($_POST['tweet_id'])) { header('Location: index.php'); exit; }

require_once __DIR__ . '/../Models/Database.php';
$db  = new Database('tweetsclone');
$conn = $db->getPDO();

$uid = (int)$_SESSION['user_id'];
$tid = (int)$_POST['tweet_id'];

$exists = $conn->prepare("SELECT 1 FROM likes WHERE tweet_id = :t AND user_id = :u");
$exists->execute([':t'=>$tid, ':u'=>$uid]);

if ($exists->fetchColumn()) {
    $del = $conn->prepare("DELETE FROM likes WHERE tweet_id = :t AND user_id = :u");
    $del->execute([':t'=>$tid, ':u'=>$uid]);
} else {
    $ins = $conn->prepare("INSERT INTO likes (tweet_id, user_id) VALUES (:t, :u)");
    $ins->execute([':t'=>$tid, ':u'=>$uid]);
}

$cnt = $conn->prepare("SELECT COUNT(*) FROM likes WHERE tweet_id = :t");
$cnt->execute([':t'=>$tid]);
$total = (int)$cnt->fetchColumn();
$upd = $conn->prepare("UPDATE tweets SET likes = :n WHERE id = :t");
$upd->execute([':n'=>$total, ':t'=>$tid]);

header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'index.php'));
exit;