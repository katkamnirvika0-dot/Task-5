<?php
// index.php - Home page showing all blog posts
require_once 'database.php';

// Get all published posts with author information and interaction counts
$stmt = $pdo->query("
    SELECT 
        p.*, 
        u.username,
        u.id as author_id,
        (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as likes_count,
        (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comments_count
    FROM posts p
    JOIN users u ON p.user_id = u.id
    WHERE p.published = 1
    ORDER BY p.created_at DESC
");
$posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Blog - Home</title>
    <style>
        /* Modern CSS Reset */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            line-height: 1.6;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        /* Header Styles */
        header {
            background: white;
            border-radius: 20px;
            padding: 30px 40px;
            margin-bottom: 40px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            animation: slideDown 0.5s ease;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        header h1 {
            font-size: 42px;
            color: #333;
            margin-bottom: 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            display: inline-block;
        }

        header p {
            color: #666;
            font-size: 18px;
        }

        header a {
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s ease;
        }

        header a:hover {
            color: #764ba2;
            text-decoration: underline;
        }

        /* Posts Grid */
        .posts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 30px;
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        /* Post Card Styles */
        .post-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            height: 100%;
            position: relative;
            overflow: hidden;
        }

        .post-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, #667eea, #764ba2);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .post-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
        }

        .post-card:hover::before {
            transform: scaleX(1);
        }

        .post-title {
            font-size: 24px;
            margin-bottom: 15px;
            line-height: 1.4;
        }

        .post-title a {
            color: #333;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .post-title a:hover {
            color: #667eea;
        }

        /* Post Meta Information */
        .post-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f0f0f0;
            font-size: 14px;
        }

        .post-meta span {
            display: flex;
            align-items: center;
            gap: 5px;
            color: #666;
            background: #f8f9fa;
            padding: 5px 12px;
            border-radius: 50px;
        }

        .author-name {
            font-weight: 600;
            color: #667eea !important;
        }

        /* Post Content Preview */
        .post-content-preview {
            color: #666;
            margin-bottom: 20px;
            flex-grow: 1;
            line-height: 1.8;
            font-size: 16px;
        }

        /* Interaction Stats */
        .post-stats {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
            padding: 15px 0;
            border-top: 2px solid #f0f0f0;
            border-bottom: 2px solid #f0f0f0;
        }

        .stat-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #666;
            font-size: 15px;
        }

        .stat-item i {
            font-size: 20px;
        }

        .stat-item.likes {
            color: #ff4757;
        }

        .stat-item.comments {
            color: #667eea;
        }

        .stat-item.views {
            color: #26de81;
        }

        /* Read More Button */
        .read-more {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            color: white;
            text-decoration: none;
            font-weight: 600;
            font-size: 16px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 12px 25px;
            border-radius: 50px;
            transition: all 0.3s ease;
            align-self: flex-start;
            margin-top: auto;
        }

        .read-more:hover {
            transform: translateX(10px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }

        .read-more i {
            transition: transform 0.3s ease;
        }

        .read-more:hover i {
            transform: translateX(5px);
        }

        /* Empty State */
        .no-posts {
            text-align: center;
            padding: 60px 40px;
            background: white;
            border-radius: 20px;
            color: #666;
            font-size: 18px;
            grid-column: 1 / -1;
        }

        .no-posts i {
            font-size: 48px;
            color: #667eea;
            margin-bottom: 20px;
            display: block;
        }

        /* Welcome Banner for Logged-in Users */
        .welcome-banner {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .welcome-banner p {
            font-size: 18px;
            margin: 0;
        }

        .welcome-banner .username {
            font-weight: bold;
            font-size: 20px;
        }

        .welcome-banner .actions {
            display: flex;
            gap: 15px;
        }

        .welcome-banner .btn {
            background: white;
            color: #667eea;
            padding: 8px 20px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .welcome-banner .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .container {
                padding: 20px;
            }

            header {
                padding: 20px;
            }

            header h1 {
                font-size: 32px;
            }

            .posts-grid {
                grid-template-columns: 1fr;
            }

            .post-card {
                padding: 20px;
            }

            .welcome-banner {
                flex-direction: column;
                text-align: center;
            }

            .post-meta {
                gap: 10px;
            }
        }

        /* Loading Animation */
        .loading {
            text-align: center;
            padding: 40px;
            color: white;
            font-size: 18px;
        }

        .loading::after {
            content: '';
            display: inline-block;
            width: 20px;
            height: 20px;
            margin-left: 10px;
            border: 3px solid white;
            border-top-color: transparent;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header Section -->
        <header>
            <h1>📝 My Blog</h1>
            
            <?php if (isset($_SESSION['user_id'])): ?>
                <!-- Welcome banner for logged-in users -->
                <div class="welcome-banner">
                    <p>
                        👋 Welcome back, <span class="username"><?php echo htmlspecialchars($_SESSION['username']); ?></span>!
                    </p>
                    <div class="actions">
                        <a href="dashboard.php" class="btn">📊 Dashboard</a>
                        <a href="profile.php" class="btn">👤 Profile</a>
                        <?php if (isset($_SESSION['is_admin']) && $_SESSION['is_admin']): ?>
                            <a href="admin.php" class="btn">⚙️ Admin</a>
                        <?php endif; ?>
                        <a href="create-post.php" class="btn">✨ New Post</a>
                        <a href="logout.php" class="btn" style="background: #ff4757; color: white;">🚪 Logout</a>
                    </div>
                </div>
            <?php else: ?>
                <!-- Login/Register links for guests -->
                <p>
                    👋 Welcome to My Blog! 
                    <a href="login.php">Login</a> or 
                    <a href="register.php">Register</a> to interact with posts.
                </p>
            <?php endif; ?>
        </header>

        <!-- Main Content -->
        <main>
            <?php if (empty($posts)): ?>
                <!-- No posts yet -->
                <div class="no-posts">
                    <i>📭</i>
                    <h2>No posts yet</h2>
                    <p>Be the first to create a post!</p>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <a href="create-post.php" style="display: inline-block; margin-top: 20px; color: #667eea; text-decoration: none; font-weight: bold;">Create your first post →</a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <!-- Posts Grid -->
                <div class="posts-grid">
                    <?php foreach ($posts as $post): ?>
                        <article class="post-card">
                            <!-- Post Title -->
                            <h2 class="post-title">
                                <a href="view-post.php?id=<?php echo $post['id']; ?>">
                                    <?php echo htmlspecialchars($post['title']); ?>
                                </a>
                            </h2>
                            
                            <!-- Post Meta Information -->
                            <div class="post-meta">
                                <span class="author-name">
                                    👤 <a href="profile.php?id=<?php echo $post['author_id']; ?>" style="color: #667eea; text-decoration: none;">
                                        <?php echo htmlspecialchars($post['username']); ?>
                                    </a>
                                </span>
                                <span>
                                    📅 <?php echo date('M d, Y', strtotime($post['created_at'])); ?>
                                </span>
                                <?php if ($post['updated_at'] && $post['updated_at'] != $post['created_at']): ?>
                                    <span>
                                        ✏️ Updated: <?php echo date('M d, Y', strtotime($post['updated_at'])); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Post Content Preview -->
                            <div class="post-content-preview">
                                <?php 
                                // Show first 200 characters of content
                                $preview = strip_tags($post['content']);
                                if (strlen($preview) > 200) {
                                    $preview = substr($preview, 0, 200) . '...';
                                }
                                echo nl2br(htmlspecialchars($preview));
                                ?>
                            </div>
                            
                            <!-- Interaction Statistics -->
                            <div class="post-stats">
                                <span class="stat-item likes">
                                    ❤️ <?php echo number_format($post['likes_count']); ?> likes
                                </span>
                                <span class="stat-item comments">
                                    💬 <?php echo number_format($post['comments_count']); ?> comments
                                </span>
                                <span class="stat-item views">
                                    👁️ <?php echo number_format($post['views']); ?> views
                                </span>
                            </div>
                            
                            <!-- Read More Button -->
                            <a href="view-post.php?id=<?php echo $post['id']; ?>" class="read-more">
                                Read Full Post 
                                <i>→</i>
                            </a>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </main>

        <!-- Footer -->
        <footer style="text-align: center; margin-top: 50px; color: white; opacity: 0.8;">
            <p>&copy; <?php echo date('Y'); ?> My Blog. All rights reserved.</p>
        </footer>
    </div>

    <!-- JavaScript for interactive features -->
    <script>
        // Smooth scroll to top when page loads
        window.onload = function() {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        };

        // Add loading animation for post clicks
        document.querySelectorAll('.read-more').forEach(link => {
            link.addEventListener('click', function(e) {
                this.innerHTML = 'Loading... <i>⟳</i>';
            });
        });

        // Dynamic greeting based on time of day
        const hour = new Date().getHours();
        const welcomeBanner = document.querySelector('.welcome-banner p');
        if (welcomeBanner) {
            let greeting = 'Good evening';
            if (hour < 12) greeting = 'Good morning';
            else if (hour < 18) greeting = 'Good afternoon';
            
            welcomeBanner.innerHTML = `👋 ${greeting}, <span class="username"><?php echo isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : ''; ?></span>!`;
        }
    </script>
</body>
</html>