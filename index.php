<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/admin-auth.php';

$auth = new Auth($pdo);
if (!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header('Location: ../login.php');
    exit;
}

// Get statistics
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
$totalUsers = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM messages WHERE DATE(created_at) = CURDATE()");
$todayMessages = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE status = 'online'");
$onlineUsers = $stmt->fetch()['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - VoiceChat</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <div class="admin-container">
        <div class="admin-sidebar">
            <h2>⚙️ Admin Panel</h2>
            <nav>
                <a href="index.php" class="active">📊 Dashboard</a>
                <a href="users.php">👥 Users</a>
                <a href="channels.php">💬 Channels</a>
                <a href="settings.php">⚙️ Settings</a>
                <a href="../dashboard.php">🔙 Back to Site</a>
            </nav>
        </div>
        
        <div class="admin-content">
            <h1>Dashboard</h1>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">👥</div>
                    <div class="stat-info">
                        <h3><?php echo $totalUsers; ?></h3>
                        <p>Total Users</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">💬</div>
                    <div class="stat-info">
                        <h3><?php echo $todayMessages; ?></h3>
                        <p>Messages Today</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">🟢</div>
                    <div class="stat-info">
                        <h3><?php echo $onlineUsers; ?></h3>
                        <p>Online Now</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">🎤</div>
                    <div class="stat-info">
                        <h3>3</h3>
                        <p>Voice Rooms</p>
                    </div>
                </div>
            </div>
            
            <div class="recent-activity">
                <h2>Recent Activity</h2>
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Action</th>
                            <th>Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $stmt = $pdo->query("
                            SELECT m.*, u.username 
                            FROM messages m 
                            JOIN users u ON m.user_id = u.id 
                            ORDER BY m.created_at DESC 
                            LIMIT 10
                        ");
                        while ($row = $stmt->fetch()):
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['username']); ?></td>
                            <td>Sent a message</td>
                            <td><?php echo date('H:i', strtotime($row['created_at'])); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>