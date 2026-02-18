<?php
// mark-notification.php
require_once 'database.php';

if (!isset($_SESSION['user_id']) || !isset($_POST['id'])) {
    exit();
}

$stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
$stmt->execute([$_POST['id'], $_SESSION['user_id']]);
?>