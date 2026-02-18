<?php
// delete-post.php
require_once 'database.php';

// Check if user is logged in
requireLogin();

// Check if post ID is provided
if (!isset($_GET['id'])) {
    header('Location: dashboard.php');
    exit();
}

$post_id = $_GET['id'];

// Get post details
$stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ?");
$stmt->execute([$post_id]);
$post = $stmt->fetch();

// If post doesn't exist
if (!$post) {
    header('Location: dashboard.php?error=post_not_found');
    exit();
}

// Check if user can delete this post (ONLY ADMIN)
if (!canDeletePost($post['user_id'])) {
    // Not admin, redirect with error
    header('Location: view-post.php?id=' . $post_id . '&error=unauthorized');
    exit();
}

// Handle deletion confirmation
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['confirm']) && $_POST['confirm'] === 'yes') {
        
        try {
            // Start transaction
            $pdo->beginTransaction();
            
            // Delete related data
            $stmt = $pdo->prepare("DELETE FROM likes WHERE post_id = ?");
            $stmt->execute([$post_id]);
            
            $stmt = $pdo->prepare("DELETE FROM comments WHERE post_id = ?");
            $stmt->execute([$post_id]);
            
            $stmt = $pdo->prepare("DELETE FROM bookmarks WHERE post_id = ?");
            $stmt->execute([$post_id]);
            
            $stmt = $pdo->prepare("DELETE FROM notifications WHERE notifiable_id = ? AND notifiable_type = 'post'");
            $stmt->execute([$post_id]);
            
            // Finally delete the post
            $stmt = $pdo->prepare("DELETE FROM posts WHERE id = ?");
            $stmt->execute([$post_id]);
            
            // Commit transaction
            $pdo->commit();
            
            // Redirect with success
            header('Location: dashboard.php?success=post_deleted');
            exit();
            
        } catch (Exception $e) {
            // Rollback if something went wrong
            $pdo->rollBack();
            $error = "Failed to delete post: " . $e->getMessage();
        }
    } else {
        // User cancelled
        header('Location: view-post.php?id=' . $post_id);
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Post</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .delete-container {
            background: white;
            border-radius: 10px;
            padding: 40px;
            max-width: 500px;
            width: 100%;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        
        h1 {
            color: #333;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .warning-icon {
            font-size: 60px;
            text-align: center;
            margin-bottom: 20px;
        }
        
        .post-title {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
            border-left: 4px solid #ff4757;
        }
        
        .post-title h3 {
            color: #333;
            margin-bottom: 5px;
        }
        
        .warning-message {
            background: #fff3cd;
            border: 1px solid #ffeeba;
            color: #856404;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 25px;
        }
        
        .button-group {
            display: flex;
            gap: 15px;
            justify-content: center;
        }
        
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-danger {
            background: #ff4757;
            color: white;
        }
        
        .btn-danger:hover {
            background: #ff3838;
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: #f0f0f0;
            color: #666;
        }
        
        .btn-secondary:hover {
            background: #e0e0e0;
            transform: translateY(-2px);
        }
        
        .role-info {
            text-align: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #f0f0f0;
            color: #666;
        }
        
        .role-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: bold;
            margin-left: 5px;
        }
        
        .role-badge.admin {
            background: #ff4757;
            color: white;
        }
        
        .error {
            background: #ff4757;
            color: white;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="delete-container">
        <div class="warning-icon">⚠️</div>
        <h1>Delete Post</h1>
        
        <?php if (isset($error)): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="post-title">
            <h3><?php echo htmlspecialchars($post['title']); ?></h3>
            <p>Created: <?php echo date('F j, Y', strtotime($post['created_at'])); ?></p>
        </div>
        
        <div class="warning-message">
            <strong>Warning:</strong> This action cannot be undone! All likes, comments, and bookmarks for this post will also be deleted.
        </div>
        
        <form method="POST" class="button-group">
            <button type="submit" name="confirm" value="yes" class="btn btn-danger">
                Yes, Delete Permanently
            </button>
            <button type="submit" name="confirm" value="no" class="btn btn-secondary">
                Cancel
            </button>
        </form>
        
        <div class="role-info">
            Deleting as: 
            <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong>
            <span class="role-badge <?php echo $_SESSION['user_role']; ?>">
                <?php echo ucfirst($_SESSION['user_role']); ?>
            </span>
        </div>
    </div>
</body>
</html>