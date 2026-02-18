<?php
// notifications.php
require_once 'database.php';
requireLogin();

// Mark single notification
if (isset($_GET['mark'])) {
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    $stmt->execute([$_GET['mark'], $_SESSION['user_id']]);
    header('Location: notifications.php');
    exit();
}

// Mark all as read
if (isset($_GET['mark_all'])) {
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    header('Location: notifications.php');
    exit();
}

// Get all notifications
$stmt = $pdo->prepare("
    SELECT * FROM notifications 
    WHERE user_id = ? 
    ORDER BY created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$notifications = $stmt->fetchAll();

// Get unread count
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
$stmt->execute([$_SESSION['user_id']]);
$unread_count = $stmt->fetch()['count'];
?>

<!DOCTYPE html>
<html>
<head>
    <title>Notifications</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f0f2f5; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; }
        
        .header {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h2 {
            color: #333;
        }
        
        .header-actions a {
            color: #667eea;
            text-decoration: none;
            margin-left: 15px;
        }
        
        .notification-list {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .notification-item {
            padding: 15px 20px;
            border-bottom: 1px solid #eee;
            display: flex;
            align-items: center;
            gap: 15px;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        .notification-item:hover {
            background: #f8f9fa;
        }
        
        .notification-item.unread {
            background: #e3f2fd;
        }
        
        .notification-icon {
            font-size: 24px;
        }
        
        .notification-content {
            flex: 1;
        }
        
        .notification-message {
            color: #333;
            margin-bottom: 5px;
        }
        
        .notification-time {
            color: #999;
            font-size: 12px;
        }
        
        .empty-state {
            text-align: center;
            padding: 50px;
            color: #999;
        }
        
        .back-btn {
            display: inline-block;
            margin-bottom: 20px;
            color: #666;
            text-decoration: none;
        }
        
        .back-btn:hover {
            color: #667eea;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="javascript:history.back()" class="back-btn">← Back</a>
        
        <div class="header">
            <h2>Notifications <?php echo $unread_count > 0 ? "($unread_count unread)" : ''; ?></h2>
            <div class="header-actions">
                <?php if ($unread_count > 0): ?>
                    <a href="?mark_all=1">Mark all as read</a>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="notification-list">
            <?php if (empty($notifications)): ?>
                <div class="empty-state">
                    <p>No notifications yet</p>
                    <p style="font-size: 14px; margin-top: 10px;">When someone likes your post, comments, or follows you, you'll see it here.</p>
                </div>
            <?php else: ?>
                <?php foreach ($notifications as $notif): ?>
                    <div class="notification-item <?php echo $notif['is_read'] ? '' : 'unread'; ?>" 
                         onclick="window.location.href='?mark=<?php echo $notif['id']; ?>'">
                        <div class="notification-icon">
                            <?php
                            switch($notif['type']) {
                                case 'like': echo '❤️'; break;
                                case 'comment': echo '💬'; break;
                                case 'reply': echo '↩️'; break;
                                case 'follow': echo '👥'; break;
                                default: echo '📢';
                            }
                            ?>
                        </div>
                        <div class="notification-content">
                            <div class="notification-message">
                                <?php echo htmlspecialchars($notif['message']); ?>
                            </div>
                            <div class="notification-time">
                                <?php
                                $time = strtotime($notif['created_at']);
                                $now = time();
                                $diff = $now - $time;
                                
                                if ($diff < 60) echo 'Just now';
                                elseif ($diff < 3600) echo floor($diff/60) . ' minutes ago';
                                elseif ($diff < 86400) echo floor($diff/3600) . ' hours ago';
                                elseif ($diff < 604800) echo floor($diff/86400) . ' days ago';
                                else echo date('M j, Y', $time);
                                ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>