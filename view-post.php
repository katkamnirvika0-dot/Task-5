<?php
// view-post.php - COMPLETE with ALL buttons and notifications
require_once 'database.php';

if (!isset($_GET['id'])) {
    header('Location: index.php');
    exit();
}

$post_id = $_GET['id'];

// Update view count
$stmt = $pdo->prepare("UPDATE posts SET views = views + 1 WHERE id = ?");
$stmt->execute([$post_id]);

// Get post details
$stmt = $pdo->prepare("
    SELECT p.*, u.username, u.id as author_id, u.role as author_role 
    FROM posts p 
    JOIN users u ON p.user_id = u.id 
    WHERE p.id = ?
");
$stmt->execute([$post_id]);
$post = $stmt->fetch();

if (!$post) {
    header('Location: index.php');
    exit();
}

// ========== LIKE SYSTEM ==========
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM likes WHERE post_id = ?");
$stmt->execute([$post_id]);
$likes_count = $stmt->fetch()['count'];

$user_liked = false;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT id FROM likes WHERE user_id = ? AND post_id = ?");
    $stmt->execute([$_SESSION['user_id'], $post_id]);
    $user_liked = $stmt->rowCount() > 0;
}

// ========== BOOKMARK SYSTEM ==========
$user_bookmarked = false;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT id FROM bookmarks WHERE user_id = ? AND post_id = ?");
    $stmt->execute([$_SESSION['user_id'], $post_id]);
    $user_bookmarked = $stmt->rowCount() > 0;
}

// ========== FOLLOW SYSTEM ==========
$user_follows = false;
$follower_count = 0;

// Get follower count for author
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM follows WHERE following_id = ?");
$stmt->execute([$post['author_id']]);
$follower_count = $stmt->fetch()['count'];

// Check if current user follows author (if logged in and not viewing own post)
if (isset($_SESSION['user_id']) && $_SESSION['user_id'] != $post['author_id']) {
    $stmt = $pdo->prepare("SELECT id FROM follows WHERE follower_id = ? AND following_id = ?");
    $stmt->execute([$_SESSION['user_id'], $post['author_id']]);
    $user_follows = $stmt->rowCount() > 0;
}

// ========== COMMENTS SYSTEM ==========
$stmt = $pdo->prepare("
    SELECT c.*, u.username, u.role as user_role 
    FROM comments c 
    JOIN users u ON c.user_id = u.id 
    WHERE c.post_id = ? AND c.parent_id IS NULL 
    ORDER BY c.created_at DESC
");
$stmt->execute([$post_id]);
$comments = $stmt->fetchAll();

foreach ($comments as &$comment) {
    $stmt = $pdo->prepare("
        SELECT c.*, u.username, u.role as user_role 
        FROM comments c 
        JOIN users u ON c.user_id = u.id 
        WHERE c.parent_id = ? 
        ORDER BY c.created_at ASC
    ");
    $stmt->execute([$comment['id']]);
    $comment['replies'] = $stmt->fetchAll();
}

$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM comments WHERE post_id = ?");
$stmt->execute([$post_id]);
$comment_count = $stmt->fetch()['count'];

// ========== NOTIFICATION SYSTEM ==========
$unread_count = 0;
$recent_notifications = [];
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$_SESSION['user_id']]);
    $unread_count = $stmt->fetch()['count'];
    
    $stmt = $pdo->prepare("
        SELECT * FROM notifications 
        WHERE user_id = ? 
        ORDER BY created_at DESC 
        LIMIT 5
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $recent_notifications = $stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($post['title']); ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            background: #f0f2f5;
            padding: 20px;
        }
        
        .container {
            max-width: 900px;
            margin: 0 auto;
        }
        
        /* Navigation Bar */
        .navbar {
            background: white;
            padding: 15px 25px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .nav-links a {
            margin-right: 20px;
            color: #666;
            text-decoration: none;
        }
        
        .nav-links a:hover {
            color: #667eea;
        }
        
        .nav-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .username {
            color: #667eea;
            font-weight: bold;
        }
        
        /* Notification Bell */
        .notification-container {
            position: relative;
            display: inline-block;
        }
        
        .notification-bell {
            font-size: 22px;
            cursor: pointer;
            position: relative;
        }
        
        .notification-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background: #ff4757;
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 10px;
            min-width: 16px;
            text-align: center;
        }
        
        .notification-dropdown {
            position: absolute;
            top: 35px;
            right: 0;
            width: 300px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
            display: none;
            z-index: 1000;
        }
        
        .notification-dropdown.show {
            display: block;
        }
        
        .notification-header {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
            font-weight: bold;
            display: flex;
            justify-content: space-between;
        }
        
        .notification-header a {
            color: #667eea;
            font-size: 12px;
            text-decoration: none;
        }
        
        .notification-item {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        .notification-item:hover {
            background: #f8f9fa;
        }
        
        .notification-item.unread {
            background: #e3f2fd;
        }
        
        .notification-message {
            font-size: 13px;
            color: #333;
            margin-bottom: 3px;
        }
        
        .notification-time {
            font-size: 11px;
            color: #999;
        }
        
        .view-all {
            padding: 10px;
            text-align: center;
        }
        
        .view-all a {
            color: #667eea;
            text-decoration: none;
            font-size: 12px;
        }
        
        /* Toast Notifications */
        .toast {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 25px;
            border-radius: 5px;
            color: white;
            font-weight: bold;
            z-index: 9999;
            animation: slideIn 0.3s ease;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .toast.success { background: #26de81; }
        .toast.error { background: #ff4757; }
        .toast.info { background: #667eea; }
        
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        @keyframes slideOut {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }
        
        /* Back Button */
        .back-btn {
            display: inline-block;
            margin-bottom: 20px;
            color: #666;
            text-decoration: none;
        }
        
        .back-btn:hover {
            color: #667eea;
        }
        
        /* Post Card */
        .post-card {
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        h1 {
            color: #333;
            margin-bottom: 15px;
        }
        
        .post-meta {
            color: #666;
            font-size: 14px;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }
        
        .post-meta span {
            margin-right: 15px;
        }
        
        .role-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: bold;
            margin-left: 5px;
        }
        
        .role-badge.admin {
            background: #ff4757;
            color: white;
        }
        
        .role-badge.editor {
            background: #26de81;
            color: white;
        }
        
        .role-badge.user {
            background: #667eea;
            color: white;
        }
        
        .post-content {
            color: #444;
            line-height: 1.8;
            margin-bottom: 20px;
        }
        
        /* ACTION BUTTONS - LIKE, BOOKMARK, FOLLOW */
        .action-bar {
            display: flex;
            gap: 15px;
            margin: 20px 0;
            flex-wrap: wrap;
            padding: 15px 0;
            border-top: 1px solid #eee;
            border-bottom: 1px solid #eee;
        }
        
        .action-btn {
            background: #f0f2f5;
            border: none;
            padding: 12px 25px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }
        
        .action-btn:hover {
            background: #e0e2e5;
            transform: translateY(-2px);
        }
        
        .action-btn.liked {
            background: #ff4757;
            color: white;
        }
        
        .action-btn.liked:hover {
            background: #ff3838;
        }
        
        .action-btn.bookmarked {
            background: #ffa502;
            color: white;
        }
        
        .action-btn.bookmarked:hover {
            background: #ff9500;
        }
        
        .action-btn.following {
            background: #26de81;
            color: white;
        }
        
        .action-btn.following:hover {
            background: #20ba6e;
        }
        
        .count {
            font-weight: bold;
            margin-left: 5px;
        }
        
        /* Post Management Buttons */
        .post-management {
            display: flex;
            gap: 15px;
            margin: 20px 0;
        }
        
        .btn-edit, .btn-delete {
            padding: 10px 25px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 14px;
        }
        
        .btn-edit {
            background: #667eea;
            color: white;
        }
        
        .btn-delete {
            background: #ff4757;
            color: white;
        }
        
        /* Role Info */
        .role-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
        }
        
        /* Comments Section */
        .comments-section {
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .comment-form {
            margin-bottom: 30px;
        }
        
        .comment-form textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            margin-bottom: 10px;
            font-family: inherit;
        }
        
        .comment-form button {
            background: #667eea;
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 5px;
            cursor: pointer;
        }
        
        .comment {
            border-bottom: 1px solid #eee;
            padding: 15px 0;
        }
        
        .comment.reply {
            margin-left: 40px;
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
        }
        
        .comment-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
        }
        
        .comment-author {
            font-weight: bold;
            color: #333;
        }
        
        .comment-time {
            color: #999;
            font-size: 12px;
        }
        
        .comment-content {
            color: #666;
            margin-bottom: 10px;
        }
        
        .comment-actions button {
            background: none;
            border: none;
            color: #667eea;
            cursor: pointer;
            font-size: 12px;
            margin-right: 10px;
        }
        
        .reply-form {
            margin-top: 10px;
            display: none;
        }
        
        .reply-form.show {
            display: block;
        }
        
        .reply-form textarea {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 5px;
            margin-bottom: 5px;
        }
        
        .login-note {
            text-align: center;
            padding: 20px;
            color: #666;
        }
        
        .login-note a {
            color: #667eea;
            text-decoration: none;
        }
        
        /* Heart Animation */
        @keyframes heartBeat {
            0% { transform: scale(1); }
            50% { transform: scale(1.3); }
            100% { transform: scale(1); }
        }
        
        .heart-animation {
            animation: heartBeat 0.3s ease;
        }
        
        /* Loading Spinner */
        .spinner {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid rgba(0,0,0,0.1);
            border-radius: 50%;
            border-top-color: #667eea;
            animation: spin 1s ease-in-out infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Navigation Bar with Notification Bell -->
        <div class="navbar">
            <div class="nav-links">
                <a href="index.php">Home</a>
                <a href="dashboard.php">Dashboard</a>
                <a href="profile.php">Profile</a>
            </div>
            
            <div class="nav-right">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <span class="username"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    
                    <!-- Notification Bell -->
                    <div class="notification-container">
                        <div class="notification-bell" onclick="toggleNotifications()">
                            🔔
                            <?php if ($unread_count > 0): ?>
                                <span class="notification-badge"><?php echo $unread_count; ?></span>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Notification Dropdown -->
                        <div class="notification-dropdown" id="notificationDropdown">
                            <div class="notification-header">
                                <span>Notifications</span>
                                <?php if ($unread_count > 0): ?>
                                    <a href="#" onclick="markAllRead(event)">Mark all read</a>
                                <?php endif; ?>
                            </div>
                            
                            <?php if (empty($recent_notifications)): ?>
                                <div style="padding: 20px; text-align: center; color: #999;">
                                    No notifications
                                </div>
                            <?php else: ?>
                                <?php foreach ($recent_notifications as $notif): ?>
                                    <div class="notification-item <?php echo $notif['is_read'] ? '' : 'unread'; ?>" 
                                         onclick="markNotification(<?php echo $notif['id']; ?>)">
                                        <div class="notification-message">
                                            <?php 
                                            $icon = '';
                                            switch($notif['type']) {
                                                case 'like': $icon = '❤️ '; break;
                                                case 'comment': $icon = '💬 '; break;
                                                case 'reply': $icon = '↩️ '; break;
                                                case 'follow': $icon = '👥 '; break;
                                            }
                                            echo $icon . htmlspecialchars($notif['message']); 
                                            ?>
                                        </div>
                                        <div class="notification-time">
                                            <?php
                                            $time = strtotime($notif['created_at']);
                                            $now = time();
                                            $diff = $now - $time;
                                            
                                            if ($diff < 60) echo 'Just now';
                                            elseif ($diff < 3600) echo floor($diff/60) . ' min ago';
                                            elseif ($diff < 86400) echo floor($diff/3600) . ' hours ago';
                                            else echo date('M j', $time);
                                            ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                                
                                <div class="view-all">
                                    <a href="notifications.php">View all notifications</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <a href="logout.php">Logout</a>
                <?php else: ?>
                    <a href="login.php">Login</a>
                    <a href="register.php">Register</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Back Button -->
        <a href="javascript:history.back()" class="back-btn">← Back</a>
        
        <!-- Post Card -->
        <div class="post-card">
            <h1><?php echo htmlspecialchars($post['title']); ?></h1>
            
            <div class="post-meta">
                <span>By: <?php echo htmlspecialchars($post['username']); ?>
                    <span class="role-badge <?php echo $post['author_role']; ?>">
                        <?php echo ucfirst($post['author_role']); ?>
                    </span>
                </span>
                <span>📅 <?php echo date('M j, Y', strtotime($post['created_at'])); ?></span>
                <?php if ($post['updated_at']): ?>
                    <span>✏️ Updated: <?php echo date('M j, Y', strtotime($post['updated_at'])); ?></span>
                <?php endif; ?>
                <span>👁️ <?php echo $post['views']; ?> views</span>
            </div>
            
            <div class="post-content">
                <?php echo nl2br(htmlspecialchars($post['content'])); ?>
            </div>
            
            <!-- ACTION BUTTONS - LIKE, BOOKMARK, FOLLOW (for ALL logged in users) -->
            <?php if (isset($_SESSION['user_id'])): ?>
                <div class="action-bar">
                    <!-- LIKE BUTTON - Available to ALL users -->
                    <button class="action-btn <?php echo $user_liked ? 'liked' : ''; ?>" 
                            onclick="toggleLike(<?php echo $post_id; ?>, this)"
                            id="likeBtn">
                        <span class="heart">❤️</span>
                        <span class="count"><?php echo $likes_count; ?></span>
                        <span>Like</span>
                    </button>
                    
                    <!-- BOOKMARK BUTTON - Available to ALL users -->
                    <button class="action-btn <?php echo $user_bookmarked ? 'bookmarked' : ''; ?>" 
                            onclick="toggleBookmark(<?php echo $post_id; ?>, this)"
                            id="bookmarkBtn">
                        <span>🔖</span>
                        <span>Bookmark</span>
                    </button>
                    
                    <!-- FOLLOW BUTTON - Available to ALL users (if not own post) -->
                    <?php if ($_SESSION['user_id'] != $post['author_id']): ?>
                        <button class="action-btn <?php echo $user_follows ? 'following' : ''; ?>" 
                                onclick="toggleFollow(<?php echo $post['author_id']; ?>, this)"
                                id="followBtn">
                            <span>👥</span>
                            <span class="follow-text"><?php echo $user_follows ? 'Following' : 'Follow'; ?></span>
                            <span class="count"><?php echo $follower_count; ?></span>
                        </button>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
            <!-- EDIT/DELETE BUTTONS (based on role) -->
            <div class="post-management">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php if (isAdmin() || isEditor()): ?>
                        <a href="edit-post.php?id=<?php echo $post_id; ?>" class="btn-edit">✏️ Edit Post</a>
                    <?php endif; ?>
                    
                    <?php if (isAdmin()): ?>
                        <a href="delete-post.php?id=<?php echo $post_id; ?>" class="btn-delete" 
                           onclick="return confirm('Are you sure you want to delete this post?')">🗑️ Delete Post</a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            
            <!-- Role Info -->
            <?php if (isset($_SESSION['user_id'])): ?>
                <div class="role-info">
                    <strong>Logged in as:</strong> 
                    <?php echo htmlspecialchars($_SESSION['username']); ?>
                    <span class="role-badge <?php echo $_SESSION['user_role']; ?>">
                        <?php echo ucfirst($_SESSION['user_role']); ?>
                    </span>
                    <span style="margin-left: 15px; color: #666;">
                        <?php
                        if (isAdmin()) echo "👑 You have full access";
                        elseif (isEditor()) echo "✏️ You can edit all posts";
                        else echo "👤 You can like, bookmark, follow and comment";
                        ?>
                    </span>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Comments Section -->
        <div class="comments-section">
            <h3>Comments (<?php echo $comment_count; ?>)</h3>
            
            <?php if (isset($_SESSION['user_id'])): ?>
                <div class="comment-form">
                    <textarea id="comment" rows="3" placeholder="Write a comment..."></textarea>
                    <button onclick="addComment(<?php echo $post_id; ?>)">Post Comment</button>
                </div>
            <?php else: ?>
                <div class="login-note">
                    <a href="login.php">Login</a> to like, bookmark, follow and comment
                </div>
            <?php endif; ?>
            
            <div id="commentsList">
                <?php foreach ($comments as $comment): ?>
                    <div class="comment" id="comment-<?php echo $comment['id']; ?>">
                        <div class="comment-header">
                            <span class="comment-author">
                                <?php echo htmlspecialchars($comment['username']); ?>
                                <span class="role-badge <?php echo $comment['user_role']; ?>">
                                    <?php echo ucfirst($comment['user_role']); ?>
                                </span>
                            </span>
                            <span class="comment-time">
                                <?php echo date('M j, Y H:i', strtotime($comment['created_at'])); ?>
                            </span>
                        </div>
                        
                        <div class="comment-content">
                            <?php echo nl2br(htmlspecialchars($comment['content'])); ?>
                        </div>
                        
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <div class="comment-actions">
                                <button onclick="showReplyForm(<?php echo $comment['id']; ?>)">Reply</button>
                                
                                <?php if ($_SESSION['user_id'] == $comment['user_id'] || isAdmin() || isEditor()): ?>
                                    <button onclick="editComment(<?php echo $comment['id']; ?>)">Edit</button>
                                <?php endif; ?>
                                
                                <?php if ($_SESSION['user_id'] == $comment['user_id'] || isAdmin() || isEditor()): ?>
                                    <button onclick="deleteComment(<?php echo $comment['id']; ?>)" style="color: #ff4757;">Delete</button>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Reply Form -->
                        <div class="reply-form" id="reply-form-<?php echo $comment['id']; ?>">
                            <textarea id="reply-content-<?php echo $comment['id']; ?>" placeholder="Write your reply..."></textarea>
                            <button onclick="addReply(<?php echo $post_id; ?>, <?php echo $comment['id']; ?>)">Post Reply</button>
                            <button onclick="hideReplyForm(<?php echo $comment['id']; ?>)">Cancel</button>
                        </div>
                        
                        <!-- Replies -->
                        <?php foreach ($comment['replies'] as $reply): ?>
                            <div class="comment reply" id="comment-<?php echo $reply['id']; ?>">
                                <div class="comment-header">
                                    <span class="comment-author">
                                        <?php echo htmlspecialchars($reply['username']); ?>
                                        <span class="role-badge <?php echo $reply['user_role']; ?>">
                                            <?php echo ucfirst($reply['user_role']); ?>
                                        </span>
                                    </span>
                                    <span class="comment-time">
                                        <?php echo date('M j, Y H:i', strtotime($reply['created_at'])); ?>
                                    </span>
                                </div>
                                
                                <div class="comment-content">
                                    <?php echo nl2br(htmlspecialchars($reply['content'])); ?>
                                </div>
                                
                                <?php if (isset($_SESSION['user_id']) && ($_SESSION['user_id'] == $reply['user_id'] || isAdmin() || isEditor())): ?>
                                    <div class="comment-actions">
                                        <button onclick="editComment(<?php echo $reply['id']; ?>)">Edit</button>
                                        <button onclick="deleteComment(<?php echo $reply['id']; ?>)" style="color: #ff4757;">Delete</button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
                
                <?php if (empty($comments)): ?>
                    <p style="text-align: center; color: #999; padding: 20px;">No comments yet. Be the first to comment!</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        // ========== TOAST NOTIFICATION FUNCTION ==========
        function showToast(message, type = 'info') {
            const toast = document.createElement('div');
            toast.className = `toast ${type}`;
            toast.textContent = message;
            document.body.appendChild(toast);
            
            setTimeout(() => {
                toast.style.animation = 'slideOut 0.3s ease';
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }
        
        // ========== NOTIFICATION FUNCTIONS ==========
        function toggleNotifications() {
            document.getElementById('notificationDropdown').classList.toggle('show');
        }
        
        function markNotification(id) {
            fetch('mark-notification.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'id=' + id
            }).then(() => {
                window.location.href = 'notifications.php';
            });
        }
        
        function markAllRead(event) {
            event.preventDefault();
            fetch('mark-all-notifications.php', {
                method: 'POST'
            }).then(() => {
                location.reload();
            });
        }
        
        // Close notifications when clicking outside
        document.addEventListener('click', function(event) {
            const dropdown = document.getElementById('notificationDropdown');
            const bell = document.querySelector('.notification-bell');
            
            if (dropdown && bell && !dropdown.contains(event.target) && !bell.contains(event.target)) {
                dropdown.classList.remove('show');
            }
        });
        
        // ========== LIKE FUNCTION ==========
        function toggleLike(postId, btn) {
            // Show loading
            const originalText = btn.innerHTML;
            btn.innerHTML = '<span class="spinner"></span> Loading...';
            btn.disabled = true;
            
            fetch('like-handler.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'post_id=' + postId
            })
            .then(response => response.json())
            .then(data => {
                // Restore button
                btn.innerHTML = originalText;
                btn.disabled = false;
                
                // Add heart animation
                const heart = btn.querySelector('.heart');
                heart.classList.add('heart-animation');
                setTimeout(() => heart.classList.remove('heart-animation'), 300);
                
                // Update button state
                if (data.action === 'liked') {
                    btn.classList.add('liked');
                    showToast('❤️ ' + data.message, 'success');
                } else {
                    btn.classList.remove('liked');
                    showToast('💔 ' + data.message, 'info');
                }
                
                // Update count
                btn.querySelector('.count').textContent = data.count;
            })
            .catch(error => {
                btn.innerHTML = originalText;
                btn.disabled = false;
                showToast('Something went wrong!', 'error');
            });
        }
        
        // ========== BOOKMARK FUNCTION ==========
        function toggleBookmark(postId, btn) {
            const originalText = btn.innerHTML;
            btn.innerHTML = '<span class="spinner"></span> Loading...';
            btn.disabled = true;
            
            fetch('bookmark-handler.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'post_id=' + postId
            })
            .then(response => response.json())
            .then(data => {
                btn.innerHTML = originalText;
                btn.disabled = false;
                
                if (data.action === 'bookmarked') {
                    btn.classList.add('bookmarked');
                    showToast('🔖 ' + data.message, 'success');
                } else {
                    btn.classList.remove('bookmarked');
                    showToast('📌 ' + data.message, 'info');
                }
            })
            .catch(error => {
                btn.innerHTML = originalText;
                btn.disabled = false;
                showToast('Something went wrong!', 'error');
            });
        }
        
        // ========== FOLLOW FUNCTION ==========
        function toggleFollow(authorId, btn) {
            const originalText = btn.innerHTML;
            btn.innerHTML = '<span class="spinner"></span> Loading...';
            btn.disabled = true;
            
            fetch('follow-handler.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'author_id=' + authorId
            })
            .then(response => response.json())
            .then(data => {
                btn.innerHTML = originalText;
                btn.disabled = false;
                
                const followText = btn.querySelector('.follow-text');
                const countSpan = btn.querySelector('.count');
                
                if (data.action === 'followed') {
                    btn.classList.add('following');
                    followText.textContent = 'Following';
                    showToast('👥 ' + data.message, 'success');
                } else {
                    btn.classList.remove('following');
                    followText.textContent = 'Follow';
                    showToast('👋 ' + data.message, 'info');
                }
                
                countSpan.textContent = data.count;
            })
            .catch(error => {
                btn.innerHTML = originalText;
                btn.disabled = false;
                showToast('Something went wrong!', 'error');
            });
        }
        
        // ========== COMMENT FUNCTIONS ==========
        function addComment(postId) {
            let content = document.getElementById('comment').value;
            if (!content.trim()) {
                showToast('Please write something', 'error');
                return;
            }
            
            fetch('comment-handler.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=add&post_id=' + postId + '&content=' + encodeURIComponent(content)
            }).then(() => {
                showToast('💬 Comment added!', 'success');
                setTimeout(() => location.reload(), 1000);
            });
        }
        
        function addReply(postId, parentId) {
            let content = document.getElementById('reply-content-' + parentId).value;
            if (!content.trim()) {
                showToast('Please write something', 'error');
                return;
            }
            
            fetch('comment-handler.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=add&post_id=' + postId + '&parent_id=' + parentId + '&content=' + encodeURIComponent(content)
            }).then(() => {
                showToast('↩️ Reply added!', 'success');
                setTimeout(() => location.reload(), 1000);
            });
        }
        
        function showReplyForm(id) {
            document.getElementById('reply-form-' + id).classList.add('show');
        }
        
        function hideReplyForm(id) {
            document.getElementById('reply-form-' + id).classList.remove('show');
        }
        
        function editComment(id) {
            let content = prompt('Edit your comment:', document.getElementById('comment-content-' + id)?.textContent);
            if (content) {
                fetch('comment-handler.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'action=edit&comment_id=' + id + '&content=' + encodeURIComponent(content)
                }).then(() => {
                    showToast('✏️ Comment updated!', 'success');
                    setTimeout(() => location.reload(), 1000);
                });
            }
        }
        
        function deleteComment(id) {
            if (confirm('Are you sure you want to delete this comment?')) {
                fetch('comment-handler.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'action=delete&comment_id=' + id
                }).then(() => {
                    showToast('🗑️ Comment deleted!', 'info');
                    setTimeout(() => location.reload(), 1000);
                });
            }
        }
    </script>
</body>
</html>