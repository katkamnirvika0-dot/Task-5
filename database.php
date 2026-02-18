<?php
// database.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = '127.0.0.1';
$dbname = 'blog';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// ========== ROLE FUNCTIONS ==========

// Check if user is logged in
function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit();
    }
}

// Check if user is admin
function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

// Check if user is editor
function isEditor() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'editor';
}

// Check if user is editor or admin
function isEditorOrAdmin() {
    return isset($_SESSION['user_role']) && ($_SESSION['user_role'] === 'editor' || $_SESSION['user_role'] === 'admin');
}

// Check if user can create post
function canCreatePost() {
    return isset($_SESSION['user_id']);
}

// Check if user can edit a post
function canEditPost($post_user_id) {
    if (!isset($_SESSION['user_id'])) return false;
    
    // Admin can edit any post
    if (isAdmin()) return true;
    
    // Editor can edit any post
    if (isEditor()) return true;
    
    // User CANNOT edit any post (even their own)
    return false;
}

// Check if user can delete a post
function canDeletePost($post_user_id) {
    if (!isset($_SESSION['user_id'])) return false;
    
    // ONLY Admin can delete posts
    // Editor CANNOT delete posts
    // User CANNOT delete posts
    return isAdmin();
}

// Check if user can see edit button
function canSeeEditButton($post_user_id) {
    if (!isset($_SESSION['user_id'])) return false;
    
    // Admin and Editor can see edit button
    if (isAdmin() || isEditor()) return true;
    
    // User cannot see edit button
    return false;
}

// Check if user can see delete button
function canSeeDeleteButton($post_user_id) {
    if (!isset($_SESSION['user_id'])) return false;
    
    // ONLY Admin can see delete button
    return isAdmin();
}

// Check if user can edit a comment
function canEditComment($comment_user_id) {
    if (!isset($_SESSION['user_id'])) return false;
    
    // Admin can edit any comment
    if (isAdmin()) return true;
    
    // Editor can edit any comment
    if (isEditor()) return true;
    
    // User can only edit their own comments
    return $_SESSION['user_id'] == $comment_user_id;
}

// Check if user can delete a comment
function canDeleteComment($comment_user_id) {
    if (!isset($_SESSION['user_id'])) return false;
    
    // Admin can delete any comment
    if (isAdmin()) return true;
    
    // Editor can delete any comment
    if (isEditor()) return true;
    
    // User can only delete their own comments
    return $_SESSION['user_id'] == $comment_user_id;
}
?>