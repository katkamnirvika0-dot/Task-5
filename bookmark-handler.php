<?php
// bookmark-handler.php
require_once 'database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || !isset($_POST['post_id'])) {
    echo json_encode(['error' => 'Invalid request']);
    exit();
}

$user_id = $_SESSION['user_id'];
$post_id = $_POST['post_id'];

// Check if already bookmarked
$stmt = $pdo->prepare("SELECT id FROM bookmarks WHERE user_id = ? AND post_id = ?");
$stmt->execute([$user_id, $post_id]);

if ($stmt->rowCount() > 0) {
    // Remove bookmark
    $stmt = $pdo->prepare("DELETE FROM bookmarks WHERE user_id = ? AND post_id = ?");
    $stmt->execute([$user_id, $post_id]);
    $action = 'unbookmarked';
    $message = 'Bookmark removed';
} else {
    // Add bookmark
    $stmt = $pdo->prepare("INSERT INTO bookmarks (user_id, post_id) VALUES (?, ?)");
    $stmt->execute([$user_id, $post_id]);
    $action = 'bookmarked';
    $message = 'Post saved to bookmarks';
}

echo json_encode([
    'success' => true,
    'action' => $action,
    'message' => $message
]);
?>