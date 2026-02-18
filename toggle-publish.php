<?php
require_once 'database.php';
requireLogin();

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: dashboard.php');
    exit();
}

$post_id = (int)$_GET['id'];
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];
$action = isset($_GET['action']) ? $_GET['action'] : '';
$return_page = isset($_GET['return']) ? $_GET['return'] : 'dashboard';

// Get post details
$stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ?");
$stmt->execute([$post_id]);
$post = $stmt->fetch();

if (!$post) {
    header('Location: dashboard.php?error=post_not_found');
    exit();
}

// ========== PERMISSION CHECK ==========
// Admin aur Editor kisi bhi post ko publish/unpublish kar sakte hain
if ($user_role === 'admin' || $user_role === 'editor') {
    $can_toggle = true;
} 
// User sirf apni post ko publish/unpublish kar sakta hai
elseif ($user_role === 'user' && $post['user_id'] == $user_id) {
    $can_toggle = true;
} 
else {
    $can_toggle = false;
}

if (!$can_toggle) {
    header('Location: dashboard.php?error=no_permission_to_publish');
    exit();
}

// Toggle publish status
$new_status = 0; // Default to unpublish
if ($action === 'publish' || ($action === '' && $post['published'] == 0)) {
    $new_status = 1;
}

try {
    $stmt = $pdo->prepare("UPDATE posts SET published = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$new_status, $post_id]);
    
    // Redirect back
    $message = $new_status ? 'published' : 'unpublished';
    
    if ($return_page === 'view') {
        header("Location: view-post.php?id=$post_id&success=post_$message");
    } elseif ($return_page === 'edit') {
        header("Location: edit-post.php?id=$post_id&success=post_$message");
    } else {
        header("Location: dashboard.php?success=post_$message");
    }
    exit();
    
} catch(Exception $e) {
    if ($return_page === 'view') {
        header("Location: view-post.php?id=$post_id&error=toggle_failed");
    } elseif ($return_page === 'edit') {
        header("Location: edit-post.php?id=$post_id&error=toggle_failed");
    } else {
        header("Location: dashboard.php?error=toggle_failed");
    }
    exit();
}
?>