<?php
// comment-handler.php
require_once 'database.php';

if (!isset($_SESSION['user_id']) || !isset($_POST['action'])) {
    header('Location: index.php');
    exit();
}

$user_id = $_SESSION['user_id'];

if ($_POST['action'] === 'add') {
    $post_id = $_POST['post_id'];
    $content = trim($_POST['content']);
    
    if (!empty($content)) {
        $stmt = $pdo->prepare("INSERT INTO comments (user_id, post_id, content) VALUES (?, ?, ?)");
        $stmt->execute([$user_id, $post_id, $content]);
    }
}

header('Location: view-post.php?id=' . $_POST['post_id']);
exit();
?>