<?php
// follow-handler.php
require_once 'database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || !isset($_POST['author_id'])) {
    echo json_encode(['error' => 'Invalid request']);
    exit();
}

$follower_id = $_SESSION['user_id'];
$following_id = $_POST['author_id'];

// Can't follow yourself
if ($follower_id == $following_id) {
    echo json_encode(['error' => 'You cannot follow yourself']);
    exit();
}

// Check if already following
$stmt = $pdo->prepare("SELECT id FROM follows WHERE follower_id = ? AND following_id = ?");
$stmt->execute([$follower_id, $following_id]);

if ($stmt->rowCount() > 0) {
    // UNFOLLOW
    $stmt = $pdo->prepare("DELETE FROM follows WHERE follower_id = ? AND following_id = ?");
    $stmt->execute([$follower_id, $following_id]);
    
    // Delete notification
    $stmt = $pdo->prepare("DELETE FROM notifications WHERE user_id = ? AND type = 'follow' AND notifiable_id = ?");
    $stmt->execute([$following_id, $follower_id]);
    
    $action = 'unfollowed';
    $message = 'You unfollowed this user';
} else {
    // FOLLOW
    $stmt = $pdo->prepare("INSERT INTO follows (follower_id, following_id) VALUES (?, ?)");
    $stmt->execute([$follower_id, $following_id]);
    
    // Get follower's username
    $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
    $stmt->execute([$follower_id]);
    $follower = $stmt->fetch();
    
    // Get following's username
    $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
    $stmt->execute([$following_id]);
    $following = $stmt->fetch();
    
    // Create notification for the person being followed
    $notify_message = $follower['username'] . ' started following you';
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, type, notifiable_id, notifiable_type, message) VALUES (?, 'follow', ?, 'user', ?)");
    $stmt->execute([$following_id, $follower_id, $notify_message]);
    
    $action = 'followed';
    $message = 'You are now following ' . $following['username'];
}

// Get updated follower count for the author
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM follows WHERE following_id = ?");
$stmt->execute([$following_id]);
$count = $stmt->fetch()['count'];

echo json_encode([
    'success' => true,
    'action' => $action,
    'count' => $count,
    'message' => $message
]);
?>