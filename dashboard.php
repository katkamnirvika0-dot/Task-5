<?php
// dashboard.php - Yahan saare posts dikhenge
require_once 'database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get ALL posts with author info - SAB POSTS DIKHENGE
$stmt = $pdo->query("
    SELECT p.*, u.username 
    FROM posts p 
    JOIN users u ON p.user_id = u.id 
    ORDER BY p.created_at DESC
");
$posts = $stmt->fetchAll();

// Get user's posts count
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM posts WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$my_posts_count = $stmt->fetch()['count'];

// Get total posts count
$total_posts = count($posts);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - All Posts</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .dashboard-header {
            background: white;
            border-radius: 10px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .stats {
            display: flex;
            gap: 30px;
            margin: 20px 0;
        }
        
        .stat-box {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            flex: 1;
        }
        
        .stat-number {
            font-size: 32px;
            font-weight: bold;
            color: #667eea;
        }
        
        .stat-label {
            color: #666;
            margin-top: 5px;
        }
        
        .create-btn {
            display: inline-block;
            background: #26de81;
            color: white;
            padding: 12px 30px;
            border-radius: 5px;
            text-decoration: none;
            margin-bottom: 30px;
        }
        
        .create-btn:hover {
            background: #20ba6e;
        }
        
        .posts-table {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th {
            background: #f8f9fa;
            padding: 12px;
            text-align: left;
            border-bottom: 2px solid #dee2e6;
        }
        
        td {
            padding: 12px;
            border-bottom: 1px solid #dee2e6;
        }
        
        tr:hover {
            background: #f8f9fa;
        }
        
        .post-title {
            font-weight: 500;
            color: #333;
        }
        
        .post-title a {
            color: #333;
            text-decoration: none;
        }
        
        .post-title a:hover {
            color: #667eea;
        }
        
        .author-name {
            color: #667eea;
            font-weight: 500;
        }
        
        .status-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 12px;
        }
        
        .status-published {
            background: #d4edda;
            color: #155724;
        }
        
        .status-draft {
            background: #fff3cd;
            color: #856404;
        }
        
        .action-links a {
            margin-right: 10px;
            color: #667eea;
            text-decoration: none;
        }
        
        .action-links a:hover {
            text-decoration: underline;
        }
        
        .delete-link {
            color: #ff4757 !important;
        }
        
        .welcome-banner {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        
        .filter-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 2px solid #dee2e6;
            padding-bottom: 10px;
        }
        
        .filter-tab {
            padding: 8px 20px;
            cursor: pointer;
            border-radius: 5px;
        }
        
        .filter-tab.active {
            background: #667eea;
            color: white;
        }
        
        .empty-state {
            text-align: center;
            padding: 50px;
            color: #999;
        }
        
        .empty-state p {
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Navigation -->
        <nav>
            <div class="nav-links">
                <a href="index.php">Home</a>
                <a href="dashboard.php" style="font-weight: bold;">Dashboard</a>
                <a href="profile.php">Profile</a>
            </div>
            <div>
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                <a href="logout.php" style="margin-left: 15px;">Logout</a>
            </div>
        </nav>

        <!-- Welcome Banner -->
        <div class="welcome-banner">
            <h2>Dashboard</h2>
            <p>Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?>! Here are all the posts.</p>
        </div>

        <!-- Stats -->
        <div class="stats">
            <div class="stat-box">
                <div class="stat-number"><?php echo $total_posts; ?></div>
                <div class="stat-label">Total Posts</div>
            </div>
            <div class="stat-box">
                <div class="stat-number"><?php echo $my_posts_count; ?></div>
                <div class="stat-label">My Posts</div>
            </div>
            <div class="stat-box">
                <div class="stat-number"><?php echo count(array_filter($posts, function($p) { return $p['published']; })); ?></div>
                <div class="stat-label">Published</div>
            </div>
        </div>

        <!-- Create Post Button -->
        <a href="create-post.php" class="create-btn">+ Create New Post</a>

        <!-- All Posts Table -->
        <div class="posts-table">
            <h3 style="margin-bottom: 20px;">All Posts</h3>
            
            <?php if (empty($posts)): ?>
                <div class="empty-state">
                    <p>No posts yet.</p>
                    <a href="create-post.php" style="color: #667eea;">Create your first post →</a>
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Author</th>
                            <th>Date</th>
                            <th>Views</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($posts as $post): ?>
                            <tr>
                                <td class="post-title">
                                    <a href="view-post.php?id=<?php echo $post['id']; ?>">
                                        <?php echo htmlspecialchars($post['title']); ?>
                                    </a>
                                </td>
                                <td class="author-name">
                                    <?php echo htmlspecialchars($post['username']); ?>
                                </td>
                                <td>
                                    <?php echo date('M j, Y', strtotime($post['created_at'])); ?>
                                </td>
                                <td>
                                    <?php echo $post['views']; ?>
                                </td>
                                <td>
                                    <span class="status-badge <?php echo $post['published'] ? 'status-published' : 'status-draft'; ?>">
                                        <?php echo $post['published'] ? 'Published' : 'Draft'; ?>
                                    </span>
                                </td>
                                <td class="action-links">
                                    <a href="view-post.php?id=<?php echo $post['id']; ?>">View</a>
                                    
                                    <!-- Edit - Sirf Admin aur Editor ko dikhega -->
                                    <?php if ($_SESSION['user_role'] == 'admin' || $_SESSION['user_role'] == 'editor'): ?>
                                        <a href="edit-post.php?id=<?php echo $post['id']; ?>">Edit</a>
                                    <?php endif; ?>
                                    
                                    <!-- Delete - Sirf Admin ko dikhega -->
                                    <?php if ($_SESSION['user_role'] == 'admin'): ?>
                                        <a href="delete-post.php?id=<?php echo $post['id']; ?>" 
                                           class="delete-link" 
                                           onclick="return confirm('Delete this post?')">Delete</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <!-- Recent Activity -->
        <div style="margin-top: 30px; background: white; border-radius: 10px; padding: 20px;">
            <h3 style="margin-bottom: 15px;">Recent Activity</h3>
            <?php
            // Get recent comments
            $stmt = $pdo->query("
                SELECT c.*, u.username, p.title 
                FROM comments c 
                JOIN users u ON c.user_id = u.id 
                JOIN posts p ON c.post_id = p.id 
                ORDER BY c.created_at DESC 
                LIMIT 5
            ");
            $recent_comments = $stmt->fetchAll();
            ?>
            
            <?php if (!empty($recent_comments)): ?>
                <?php foreach ($recent_comments as $comment): ?>
                    <div style="padding: 10px; border-bottom: 1px solid #eee;">
                        <strong><?php echo htmlspecialchars($comment['username']); ?></strong> commented on 
                        <a href="view-post.php?id=<?php echo $comment['post_id']; ?>">
                            <?php echo htmlspecialchars($comment['title']); ?>
                        </a>
                        <div style="color: #666; font-size: 13px; margin-top: 5px;">
                            <?php echo substr(htmlspecialchars($comment['content']), 0, 50); ?>...
                        </div>
                        <div style="color: #999; font-size: 12px; margin-top: 5px;">
                            <?php echo date('M j, Y H:i', strtotime($comment['created_at'])); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="color: #999;">No recent activity</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>