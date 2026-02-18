<?php
// like-handler.php
require_once 'database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || !isset($_POST['post_id'])) {
    echo json_encode(['error' => 'Invalid request']);
    exit();
}

$user_id = $_SESSION['user_id'];
$post_id = $_POST['post_id'];

// Get post author
$stmt = $pdo->prepare("SELECT user_id, title FROM posts WHERE id = ?");
$stmt->execute([$post_id]);
$post = $stmt->fetch();

if (!$post) {
    echo json_encode(['error' => 'Post not found']);
    exit();
}

$author_id = $post['user_id'];

// Check if already liked
$stmt = $pdo->prepare("SELECT id FROM likes WHERE user_id = ? AND post_id = ?");
$stmt->execute([$user_id, $post_id]);

if ($stmt->rowCount() > 0) {
    // UNLIKE
    $stmt = $pdo->prepare("DELETE FROM likes WHERE user_id = ? AND post_id = ?");
    $stmt->execute([$user_id, $post_id]);
    
    // Delete notification
    $stmt = $pdo->prepare("DELETE FROM notifications WHERE user_id = ? AND type = 'like' AND notifiable_id = ?");
    $stmt->execute([$author_id, $post_id]);
    
    $action = 'unliked';
    $message = 'You unliked this post';
} else {
    // LIKE
    $stmt = $pdo->prepare("INSERT INTO likes (user_id, post_id) VALUES (?, ?)");
    $stmt->execute([$user_id, $post_id]);
    
    // Create notification for post author (if not own post)
    if ($author_id != $user_id) {
        // Get liker's username
        $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $liker = $stmt->fetch();
        
        $message = $liker['username'] . ' liked your post: ' . substr($post['title'], 0, 30);
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, type, notifiable_id, notifiable_type, message) VALUES (?, 'like', ?, 'post', ?)");
        $stmt->execute([$author_id, $post_id, $message]);
    }
    
    $action = 'liked';
    $message = 'You liked this post';
}

// Get updated like count
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM likes WHERE post_id = ?");
$stmt->execute([$post_id]);
$count = $stmt->fetch()['count'];

echo json_encode([
    'success' => true,
    'action' => $action,
    'count' => $count,
    'message' => $message
]);
?>