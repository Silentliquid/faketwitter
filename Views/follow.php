<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (empty($_SESSION['user_id']) || empty($_POST['followee_id'])) { header('Location: login.php'); exit; }

require_once __DIR__ . '/../Models/Database.php';
$db  = new Database('tweetsclone');
$conn = $db->getPDO();

$me   = (int)$_SESSION['user_id'];
$them = (int)$_POST['followee_id'];
$act  = $_POST['action'] ?? '';

if ($them > 0 && $me !== $them) {
    if ($act === 'follow') {
        $ins = $conn->prepare('INSERT IGNORE INTO follows (follower_id, followee_id) VALUES (:me, :them)');
        $ins->execute([':me'=>$me, ':them'=>$them]);
    } elseif ($act === 'unfollow') {
        $del = $conn->prepare('DELETE FROM follows WHERE follower_id = :me AND followee_id = :them');
        $del->execute([':me'=>$me, ':them'=>$them]);
    }
}

$back = $_POST['username'] ?? null;
header('Location: ' . ($back ? 'profile.php?username=' . urlencode($back) : ($_SERVER['HTTP_REFERER'] ?? 'index.php')));
exit;