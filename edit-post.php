<?php
// edit-post.php
require_once 'database.php';
requireLogin();

// Check if post ID is provided
if (!isset($_GET['id'])) {
    header('Location: dashboard.php');
    exit();
}

$post_id = $_GET['id'];

// Get post details
$stmt = $pdo->prepare("
    SELECT p.*, u.username, u.role as author_role 
    FROM posts p 
    JOIN users u ON p.user_id = u.id 
    WHERE p.id = ?
");
$stmt->execute([$post_id]);
$post = $stmt->fetch();

// If post doesn't exist
if (!$post) {
    header('Location: dashboard.php?error=post_not_found');
    exit();
}

// Check if user can edit this post (Admin or Editor only)
if (!canEditPost($post['user_id'])) {
    header('Location: view-post.php?id=' . $post_id . '&error=unauthorized');
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $published = isset($_POST['published']) ? 1 : 0;
    
    if (empty($title) || empty($content)) {
        $error = "Title and content are required!";
    } else {
        $stmt = $pdo->prepare("UPDATE posts SET title = ?, content = ?, published = ?, updated_at = NOW() WHERE id = ?");
        if ($stmt->execute([$title, $content, $published, $post_id])) {
            header('Location: view-post.php?id=' . $post_id . '&success=updated');
            exit();
        } else {
            $error = "Failed to update post!";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Post</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f0f2f5; padding: 20px; }
        .container { max-width: 800px; margin: 0 auto; }
        
        .edit-card {
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        h1 { color: #333; margin-bottom: 20px; }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            color: #333;
            font-weight: bold;
        }
        
        input[type="text"], textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-family: inherit;
        }
        
        textarea {
            min-height: 200px;
        }
        
        .checkbox-group {
            margin-bottom: 20px;
        }
        
        button {
            background: #667eea;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }
        
        button:hover {
            background: #5a67d8;
        }
        
        .back-btn {
            display: inline-block;
            margin-bottom: 20px;
            color: #666;
            text-decoration: none;
        }
        
        .role-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 3px;
            font-size: 11px;
            margin-left: 5px;
        }
        
        .role-badge.admin { background: #ff4757; color: white; }
        .role-badge.editor { background: #26de81; color: white; }
        .role-badge.user { background: #667eea; color: white; }
        
        .info {
            background: #e3f2fd;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="view-post.php?id=<?php echo $post_id; ?>" class="back-btn">← Back to Post</a>
        
        <div class="edit-card">
            <h1>Edit Post</h1>
            
            <div class="info">
                <strong>Editing as:</strong> 
                <?php echo htmlspecialchars($_SESSION['username']); ?>
                <span class="role-badge <?php echo $_SESSION['user_role']; ?>">
                    <?php echo ucfirst($_SESSION['user_role']); ?>
                </span>
                <br>
                <small>Post by: <?php echo htmlspecialchars($post['username']); ?></small>
            </div>
            
            <?php if (isset($error)): ?>
                <div style="background: #ff4757; color: white; padding: 10px; border-radius: 5px; margin-bottom: 20px;">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label>Title</label>
                    <input type="text" name="title" value="<?php echo htmlspecialchars($post['title']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Content</label>
                    <textarea name="content" required><?php echo htmlspecialchars($post['content']); ?></textarea>
                </div>
                
                <div class="checkbox-group">
                    <label>
                        <input type="checkbox" name="published" <?php echo $post['published'] ? 'checked' : ''; ?>>
                        Published
                    </label>
                </div>
                
                <button type="submit">Update Post</button>
            </form>
        </div>
    </div>
</body>
</html>