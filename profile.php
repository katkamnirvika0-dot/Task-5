<?php
// profile.php
require_once 'database.php';
requireLogin();

$profile_id = isset($_GET['id']) ? $_GET['id'] : $_SESSION['user_id'];

// Get user details
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$profile_id]);
$user = $stmt->fetch();

if (!$user) {
    header('Location: index.php');
    exit();
}

// Get followers count
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM follows WHERE following_id = ?");
$stmt->execute([$profile_id]);
$followers_count = $stmt->fetch()['count'];

// Get following count
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM follows WHERE follower_id = ?");
$stmt->execute([$profile_id]);
$following_count = $stmt->fetch()['count'];

// Check if current user follows this profile
$is_following = false;
if ($_SESSION['user_id'] != $profile_id) {
    $stmt = $pdo->prepare("SELECT id FROM follows WHERE follower_id = ? AND following_id = ?");
    $stmt->execute([$_SESSION['user_id'], $profile_id]);
    $is_following = $stmt->rowCount() > 0;
}

// Get followers list
$stmt = $pdo->prepare("
    SELECT u.id, u.username 
    FROM follows f 
    JOIN users u ON f.follower_id = u.id 
    WHERE f.following_id = ?
");
$stmt->execute([$profile_id]);
$followers = $stmt->fetchAll();

// Get following list
$stmt = $pdo->prepare("
    SELECT u.id, u.username 
    FROM follows f 
    JOIN users u ON f.following_id = u.id 
    WHERE f.follower_id = ?
");
$stmt->execute([$profile_id]);
$following = $stmt->fetchAll();

// Get user's posts
$stmt = $pdo->prepare("SELECT * FROM posts WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$profile_id]);
$posts = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title><?php echo htmlspecialchars($user['username']); ?>'s Profile</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f0f2f5; padding: 20px; }
        .container { max-width: 1000px; margin: 0 auto; }
        
        .profile-header {
            background: white;
            border-radius: 10px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .profile-info {
            display: flex;
            align-items: center;
            gap: 30px;
        }
        
        .avatar {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 40px;
            font-weight: bold;
        }
        
        .details h1 {
            color: #333;
            margin-bottom: 10px;
        }
        
        .details p {
            color: #666;
            margin-bottom: 5px;
        }
        
        .stats {
            display: flex;
            gap: 30px;
            margin: 20px 0;
        }
        
        .stat-box {
            text-align: center;
        }
        
        .stat-number {
            font-size: 24px;
            font-weight: bold;
            color: #667eea;
        }
        
        .stat-label {
            color: #666;
            font-size: 14px;
        }
        
        .follow-btn {
            background: #667eea;
            color: white;
            border: none;
            padding: 10px 30px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }
        
        .follow-btn.following {
            background: #26de81;
        }
        
        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 2px solid #ddd;
        }
        
        .tab {
            padding: 10px 20px;
            cursor: pointer;
            color: #666;
        }
        
        .tab.active {
            color: #667eea;
            border-bottom: 2px solid #667eea;
            font-weight: bold;
        }
        
        .tab-content {
            display: none;
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .tab-content.active {
            display: block;
        }
        
        .user-list {
            list-style: none;
        }
        
        .user-list li {
            padding: 10px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .user-list li:last-child {
            border-bottom: none;
        }
        
        .user-list a {
            color: #333;
            text-decoration: none;
            font-weight: 500;
        }
        
        .user-list a:hover {
            color: #667eea;
        }
        
        .posts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }
        
        .post-card {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
        }
        
        .post-card h3 {
            margin-bottom: 10px;
        }
        
        .post-card h3 a {
            color: #333;
            text-decoration: none;
        }
        
        .back-btn {
            display: inline-block;
            margin-bottom: 20px;
            color: #666;
            text-decoration: none;
        }
        
        .small-follow-btn {
            background: #667eea;
            color: white;
            border: none;
            padding: 5px 15px;
            border-radius: 3px;
            cursor: pointer;
            font-size: 12px;
        }
        
        .small-follow-btn.following {
            background: #26de81;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="javascript:history.back()" class="back-btn">← Back</a>
        
        <div class="profile-header">
            <div class="profile-info">
                <div class="avatar">
                    <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                </div>
                <div class="details">
                    <h1><?php echo htmlspecialchars($user['username']); ?></h1>
                    <p><?php echo htmlspecialchars($user['email']); ?></p>
                    <p>Role: <?php echo ucfirst($user['role']); ?></p>
                    
                    <div class="stats">
                        <div class="stat-box">
                            <div class="stat-number"><?php echo count($posts); ?></div>
                            <div class="stat-label">Posts</div>
                        </div>
                        <div class="stat-box" onclick="showTab('followers')" style="cursor: pointer;">
                            <div class="stat-number" id="followerCount"><?php echo $followers_count; ?></div>
                            <div class="stat-label">Followers</div>
                        </div>
                        <div class="stat-box" onclick="showTab('following')" style="cursor: pointer;">
                            <div class="stat-number"><?php echo $following_count; ?></div>
                            <div class="stat-label">Following</div>
                        </div>
                    </div>
                    
                    <?php if ($_SESSION['user_id'] != $profile_id): ?>
                        <button class="follow-btn <?php echo $is_following ? 'following' : ''; ?>" 
                                onclick="toggleProfileFollow(<?php echo $profile_id; ?>, this)"
                                id="profileFollowBtn">
                            <?php echo $is_following ? '✓ Following' : '+ Follow'; ?>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="tabs">
            <div class="tab active" onclick="showTab('posts')">Posts</div>
            <div class="tab" onclick="showTab('followers')">Followers</div>
            <div class="tab" onclick="showTab('following')">Following</div>
        </div>
        
        <!-- Posts Tab -->
        <div id="posts" class="tab-content active">
            <div class="posts-grid">
                <?php foreach ($posts as $post): ?>
                    <div class="post-card">
                        <h3><a href="view-post.php?id=<?php echo $post['id']; ?>"><?php echo htmlspecialchars($post['title']); ?></a></h3>
                        <p><?php echo substr(htmlspecialchars($post['content']), 0, 100); ?>...</p>
                        <small><?php echo date('M j, Y', strtotime($post['created_at'])); ?> • <?php echo $post['views']; ?> views</small>
                    </div>
                <?php endforeach; ?>
                
                <?php if (empty($posts)): ?>
                    <p>No posts yet.</p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Followers Tab -->
        <div id="followers" class="tab-content">
            <h3>Followers</h3>
            <?php if (empty($followers)): ?>
                <p>No followers yet.</p>
            <?php else: ?>
                <ul class="user-list">
                    <?php foreach ($followers as $follower): ?>
                        <li>
                            <a href="profile.php?id=<?php echo $follower['id']; ?>">
                                <?php echo htmlspecialchars($follower['username']); ?>
                            </a>
                            <?php if ($_SESSION['user_id'] != $follower['id']): ?>
                                <?php
                                $stmt = $pdo->prepare("SELECT id FROM follows WHERE follower_id = ? AND following_id = ?");
                                $stmt->execute([$_SESSION['user_id'], $follower['id']]);
                                $follows_this = $stmt->rowCount() > 0;
                                ?>
                                <button class="small-follow-btn <?php echo $follows_this ? 'following' : ''; ?>" 
                                        onclick="toggleSmallFollow(<?php echo $follower['id']; ?>, this)">
                                    <?php echo $follows_this ? 'Following' : 'Follow'; ?>
                                </button>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
        
        <!-- Following Tab -->
        <div id="following" class="tab-content">
            <h3>Following</h3>
            <?php if (empty($following)): ?>
                <p>Not following anyone yet.</p>
            <?php else: ?>
                <ul class="user-list">
                    <?php foreach ($following as $follow): ?>
                        <li>
                            <a href="profile.php?id=<?php echo $follow['id']; ?>">
                                <?php echo htmlspecialchars($follow['username']); ?>
                            </a>
                            <?php if ($_SESSION['user_id'] != $follow['id']): ?>
                                <button class="small-follow-btn following" 
                                        onclick="toggleSmallFollow(<?php echo $follow['id']; ?>, this)">
                                    Following
                                </button>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        function showTab(tabName) {
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            document.getElementById(tabName).classList.add('active');
            event.target.classList.add('active');
        }
        
        function toggleProfileFollow(authorId, button) {
            const originalText = button.textContent;
            button.textContent = '...';
            button.disabled = true;
            
            fetch('follow-handler.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'author_id=' + authorId
            })
            .then(response => response.json())
            .then(data => {
                button.disabled = false;
                
                if (data.error) {
                    alert(data.error);
                    button.textContent = originalText;
                    return;
                }
                
                if (data.action === 'followed') {
                    button.classList.add('following');
                    button.textContent = '✓ Following';
                } else {
                    button.classList.remove('following');
                    button.textContent = '+ Follow';
                }
                
                document.getElementById('followerCount').textContent = data.count;
            });
        }
        
        function toggleSmallFollow(userId, button) {
            const originalText = button.textContent;
            button.textContent = '...';
            button.disabled = true;
            
            fetch('follow-handler.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'author_id=' + userId
            })
            .then(response => response.json())
            .then(data => {
                button.disabled = false;
                
                if (data.error) {
                    alert(data.error);
                    button.textContent = originalText;
                    return;
                }
                
                if (data.action === 'followed') {
                    button.classList.add('following');
                    button.textContent = 'Following';
                } else {
                    button.classList.remove('following');
                    button.textContent = 'Follow';
                }
            });
        }
    </script>
</body>
</html>