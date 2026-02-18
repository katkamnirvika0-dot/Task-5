<?php
session_start();

// Database connection
$host = '127.0.0.1';
$dbname = 'blog';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// ========== ADMIN STATISTICS ==========
$totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalPosts = $pdo->query("SELECT COUNT(*) FROM posts")->fetchColumn();
$totalPublished = $pdo->query("SELECT COUNT(*) FROM posts WHERE published = 1")->fetchColumn();
$totalDrafts = $pdo->query("SELECT COUNT(*) FROM posts WHERE published = 0")->fetchColumn();

// ========== SEARCH & PAGINATION FOR USERS ==========
$search = isset($_GET['search']) ? htmlspecialchars(trim($_GET['search'])) : '';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Build user query
$userQuery = "SELECT * FROM users WHERE 1=1";
$countQuery = "SELECT COUNT(*) FROM users WHERE 1=1";

if ($search) {
    $userQuery .= " AND (username LIKE :search OR email LIKE :search)";
    $countQuery .= " AND (username LIKE :search OR email LIKE :search)";
}

$userQuery .= " ORDER BY created_at DESC LIMIT :limit OFFSET :offset";

// ========== EXECUTE USER QUERY ==========
$stmt = $pdo->prepare($userQuery);

if ($search) {
    $stmt->bindValue(':search', "%$search%");
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();
$users = $stmt->fetchAll();

// ========== COUNT TOTAL USERS ==========
$stmt = $pdo->prepare($countQuery);
if ($search) {
    $stmt->bindValue(':search', "%$search%");
}
$stmt->execute();
$totalUsersCount = $stmt->fetchColumn();
$totalUserPages = ceil($totalUsersCount / $limit);

// ========== RECENT POSTS ==========
$recentPosts = $pdo->query("
    SELECT p.*, u.username 
    FROM posts p 
    JOIN users u ON p.user_id = u.id 
    ORDER BY p.created_at DESC 
    LIMIT 5
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }
        
        body {
            background: #f5f5f5;
            min-height: 100vh;
        }
        
        .navbar {
            background: white;
            padding: 20px 40px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            font-size: 24px;
            font-weight: bold;
            color: #333;
            text-decoration: none;
        }
        
        .nav-links {
            display: flex;
            gap: 20px;
            align-items: center;
        }
        
        .nav-links a {
            color: #666;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 4px;
            transition: all 0.3s;
        }
        
        .nav-links a:hover {
            background: #f0f0f0;
            color: #333;
        }
        
        .btn-logout {
            background: #dc3545;
            color: white !important;
        }
        
        .container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
        }
        
        .admin-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        
        .admin-header h1 {
            color: white;
            margin-bottom: 10px;
        }
        
        .admin-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        
        .admin-stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            text-align: center;
            border-top: 4px solid #667eea;
        }
        
        .admin-stat-card h3 {
            color: #666;
            font-size: 14px;
            margin-bottom: 10px;
            text-transform: uppercase;
        }
        
        .admin-stat-number {
            font-size: 36px;
            font-weight: bold;
            color: #333;
        }
        
        .admin-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            border-bottom: 2px solid #eee;
            padding-bottom: 10px;
        }
        
        .admin-tab {
            padding: 10px 25px;
            background: #f8f9fa;
            border-radius: 5px;
            text-decoration: none;
            color: #666;
            font-weight: bold;
        }
        
        .admin-tab.active {
            background: #667eea;
            color: white;
        }
        
        .user-table {
            width: 100%;
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 40px;
        }
        
        .user-table th {
            background: #f8f9fa;
            padding: 15px;
            text-align: left;
            font-weight: bold;
            color: #333;
            border-bottom: 2px solid #eee;
        }
        
        .user-table td {
            padding: 15px;
            border-bottom: 1px solid #eee;
        }
        
        .user-table tr:hover {
            background: #f8f9fa;
        }
        
        .role-badge {
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .role-admin {
            background: #d4edda;
            color: #155724;
        }
        
        .role-user {
            background: #fff3cd;
            color: #856404;
        }
        
        .admin-actions {
            display: flex;
            gap: 10px;
        }
        
        .admin-btn-small {
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 12px;
            text-decoration: none;
        }
        
        .btn-edit-user {
            background: #17a2b8;
            color: white;
        }
        
        .btn-delete-user {
            background: #dc3545;
            color: white;
        }
        
        .search-container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .search-form {
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .search-input {
            flex: 1;
            min-width: 300px;
            padding: 12px 20px;
            border: 2px solid #ddd;
            border-radius: 30px;
            font-size: 16px;
        }
        
        .search-input:focus {
            border-color: #667eea;
            outline: none;
        }
        
        .btn-search {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 30px;
            border-radius: 30px;
            border: none;
            cursor: pointer;
            font-weight: 600;
        }
        
        .btn-clear {
            background: #6c757d;
            color: white;
            padding: 12px 20px;
            border-radius: 30px;
            text-decoration: none;
            font-size: 14px;
        }
        
        .recent-posts {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-top: 40px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .recent-posts h3 {
            margin-bottom: 20px;
            color: #333;
        }
        
        .post-item {
            padding: 15px;
            border-bottom: 1px solid #eee;
        }
        
        .post-item:last-child {
            border-bottom: none;
        }
        
        .post-item h4 {
            color: #333;
            margin-bottom: 5px;
        }
        
        .post-item p {
            color: #666;
            font-size: 14px;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin: 40px 0;
            flex-wrap: wrap;
        }
        
        .page-link {
            padding: 10px 18px;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            text-decoration: none;
            color: #667eea;
            font-weight: 600;
        }
        
        .page-link:hover {
            background: #f8f9fa;
            border-color: #667eea;
        }
        
        .page-link.active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        
        .footer {
            text-align: center;
            margin-top: 50px;
            padding-top: 20px;
            border-top: 1px solid #eee;
            color: #666;
        }
        
        @media (max-width: 768px) {
            .navbar {
                flex-direction: column;
                gap: 20px;
            }
            
            .search-input {
                min-width: 100%;
            }
            
            .user-table {
                display: block;
                overflow-x: auto;
            }
            
            .admin-tabs {
                flex-wrap: wrap;
            }
            
            .admin-tab {
                flex: 1;
                text-align: center;
                min-width: 120px;
            }
        }
    </style>
</head>
<body>
    <!-- NAVBAR -->
    <nav class="navbar">
        <a href="index.php" class="logo">Admin Panel</a>
        <div class="nav-links">
            <a href="index.php">Home</a>
            <a href="dashboard.php">Dashboard</a>
            <a href="admin.php">Admin</a>
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>
    </nav>
    
    <!-- MAIN CONTENT -->
    <div class="container">
        <!-- ADMIN HEADER -->
        <div class="admin-header">
            <h1><i>⚙️</i> Admin Panel</h1>
            <p>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?> (Administrator)</p>
            <div style="margin-top: 20px;">
                <a href="dashboard.php" class="btn-logout" style="background: #6c757d; padding: 10px 20px; border-radius: 6px; color: white; text-decoration: none;">
                    ← Back to Dashboard
                </a>
            </div>
        </div>

        <!-- ADMIN STATS -->
        <div class="admin-stats">
            <div class="admin-stat-card">
                <h3>Total Users</h3>
                <div class="admin-stat-number"><?php echo $totalUsers; ?></div>
            </div>
            <div class="admin-stat-card">
                <h3>Total Posts</h3>
                <div class="admin-stat-number"><?php echo $totalPosts; ?></div>
            </div>
            <div class="admin-stat-card">
                <h3>Published</h3>
                <div class="admin-stat-number"><?php echo $totalPublished; ?></div>
            </div>
            <div class="admin-stat-card">
                <h3>Drafts</h3>
                <div class="admin-stat-number"><?php echo $totalDrafts; ?></div>
            </div>
        </div>

        <!-- ADMIN TABS -->
        <div class="admin-tabs">
            <a href="admin.php" class="admin-tab active">Users Management</a>
            <a href="#" class="admin-tab">Posts Management</a>
            <a href="#" class="admin-tab">System Settings</a>
            <a href="#" class="admin-tab">Activity Logs</a>
        </div>

        <!-- SEARCH BAR -->
        <div class="search-container">
            <form method="GET" action="admin.php" class="search-form">
                <input type="text" name="search" placeholder="Search users by username or email..." 
                       value="<?php echo htmlspecialchars($search); ?>" class="search-input">
                <button type="submit" class="btn-search">
                    <i>🔍</i> Search Users
                </button>
                <?php if($search): ?>
                    <a href="admin.php" class="btn-clear">Clear Search</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- USERS TABLE -->
        <h2 style="color: #333; margin-bottom: 20px;">Users Management (<?php echo $totalUsersCount; ?> users)</h2>

        <table class="user-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Joined</th>
                    <th>Posts</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($users as $user): 
                    // Get user's post count
                    $postCountStmt = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE user_id = ?");
                    $postCountStmt->execute([$user['id']]);
                    $userPostCount = $postCountStmt->fetchColumn();
                ?>
                    <tr>
                        <td>#<?php echo $user['id']; ?></td>
                        <td>
                            <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                            <?php if($user['id'] == $_SESSION['user_id']): ?>
                                <span style="color: #667eea; font-size: 0.8em;">(You)</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td>
                            <span class="role-badge role-<?php echo $user['role']; ?>">
                                <?php echo ucfirst($user['role']); ?>
                            </span>
                        </td>
                        <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                        <td><?php echo $userPostCount; ?></td>
                        <td>
                            <div class="admin-actions">
                                <a href="edit-user.php?id=<?php echo $user['id']; ?>" class="admin-btn-small btn-edit-user">
                                    <i>✏️</i> Edit
                                </a>
                                <?php if($user['id'] != $_SESSION['user_id']): ?>
                                    <a href="delete-user.php?id=<?php echo $user['id']; ?>" 
                                       class="admin-btn-small btn-delete-user"
                                       onclick="return confirm('Delete user <?php echo addslashes($user['username']); ?>? This will also delete all their posts.');">
                                        <i>🗑️</i> Delete
                                    </a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- PAGINATION -->
        <?php if($totalUserPages > 1): ?>
        <div class="pagination">
            <?php if($page > 1): ?>
                <a href="?page=<?php echo $page-1; ?>&search=<?php echo urlencode($search); ?>" 
                   class="page-link">← Previous</a>
            <?php endif; ?>
            
            <?php for($i = 1; $i <= $totalUserPages; $i++): ?>
                <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>" 
                   class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>
            
            <?php if($page < $totalUserPages): ?>
                <a href="?page=<?php echo $page+1; ?>&search=<?php echo urlencode($search); ?>" 
                   class="page-link">Next →</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- RECENT POSTS -->
        <div class="recent-posts">
            <h3><i>📰</i> Recent Posts</h3>
            <div>
                <?php foreach($recentPosts as $post): ?>
                    <div class="post-item">
                        <h4><?php echo htmlspecialchars($post['title']); ?></h4>
                        <p>By <?php echo htmlspecialchars($post['username']); ?> • 
                           <?php echo date('M d, Y', strtotime($post['created_at'])); ?> • 
                           <span style="padding: 2px 8px; border-radius: 10px; font-size: 12px; background: <?php echo $post['published'] ? '#d4edda' : '#fff3cd'; ?>; color: <?php echo $post['published'] ? '#155724' : '#856404'; ?>;">
                               <?php echo $post['published'] ? 'Published' : 'Draft'; ?>
                           </span>
                        </p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- FOOTER -->
        <div class="footer">
            <p>Admin Panel • Task 5 Integrated Project • All features active</p>
            <p style="margin-top: 10px; font-size: 14px;">Logged in as Administrator • <?php echo date('Y-m-d H:i:s'); ?></p>
        </div>
    </div>
</body>
</html>