<?php
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$auth = new Auth($pdo);
if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user = $auth->getCurrentUser();

// Check if user data was retrieved successfully
if (!$user) {
    header('Location: logout.php');
    exit;
}

// Get channels with error handling
try {
    $stmt = $pdo->query("SELECT * FROM channels ORDER BY id");
    $channels = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $channels = [];
}

// Get voice rooms with error handling
try {
    $stmt = $pdo->query("SELECT * FROM voice_rooms WHERE is_active = TRUE");
    $voiceRooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $voiceRooms = [];
}

// Get online users with error handling
try {
    $stmt = $pdo->prepare("SELECT id, username, status FROM users WHERE (status = 'online' OR last_seen > DATE_SUB(NOW(), INTERVAL 5 MINUTE)) AND id != ?");
    $stmt->execute([$user['id']]);
    $onlineUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $onlineUsers = [];
}

// Update last active
try {
    $stmt = $pdo->prepare("UPDATE users SET last_seen = NOW(), status = 'online' WHERE id = ?");
    $stmt->execute([$user['id']]);
} catch (Exception $e) {
    // Silently fail
}

// Get recent DMs with error handling
$recentDMs = [];
try {
    $stmt = $pdo->prepare("
        SELECT DISTINCT 
            CASE 
                WHEN sender_id = ? THEN receiver_id
                ELSE sender_id
            END as other_user_id,
            u.username,
            MAX(pm.created_at) as last_message
        FROM private_messages pm
        JOIN users u ON u.id = CASE 
            WHEN sender_id = ? THEN receiver_id
            ELSE sender_id
        END
        WHERE (sender_id = ? OR receiver_id = ?)
        GROUP BY other_user_id
        ORDER BY last_message DESC
        LIMIT 5
    ");
    $stmt->execute([$user['id'], $user['id'], $user['id'], $user['id']]);
    $recentDMs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $recentDMs = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SyncTalk · Dashboard</title>
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }

        body {
            min-height: 100vh;
            background: radial-gradient(circle at 10% 30%, #1a2a6c, #b21f1f, #fdbb2d);
            background-size: 300% 300%;
            animation: gradientFlow 14s ease infinite;
            color: white;
        }

        @keyframes gradientFlow {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        /* App Container */
        .app-container {
            display: flex;
            height: 100vh;
            overflow: hidden;
        }

        /* Sidebar - Glass Morphism */
        .sidebar {
            width: 280px;
            background: rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border-right: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            flex-direction: column;
            transition: all 0.3s ease;
        }

        .sidebar-header {
            padding: 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar-header h2 {
            font-size: 1.5rem;
            font-weight: 700;
            background: linear-gradient(to right, #fff, #ffe6b0);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            margin-bottom: 1rem;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
            background: rgba(255, 255, 255, 0.05);
            padding: 0.8rem;
            border-radius: 1rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .avatar {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #fbbf24, #f59e0b);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.2rem;
            color: #1e1e2f;
            position: relative;
        }

        .status-dot {
            position: absolute;
            bottom: 2px;
            right: 2px;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #4ade80;
            border: 2px solid #1e1e2f;
            box-shadow: 0 0 8px #4ade80;
        }

        .user-details {
            flex: 1;
        }

        .username {
            display: block;
            font-weight: 600;
            font-size: 0.95rem;
            color: white;
        }

        .status-text {
            font-size: 0.7rem;
            color: rgba(255, 255, 255, 0.5);
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .status-text i {
            font-size: 0.5rem;
            color: #4ade80;
        }

        /* Sidebar Navigation */
        .sidebar-nav {
            flex: 1;
            padding: 1.5rem;
            overflow-y: auto;
        }

        .nav-section {
            margin-bottom: 1.8rem;
        }

        .nav-section h3 {
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: rgba(255, 255, 255, 0.5);
            margin-bottom: 0.8rem;
        }

        .channel-link, .voice-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.7rem 0.8rem;
            margin-bottom: 0.3rem;
            border-radius: 0.5rem;
            text-decoration: none;
            color: rgba(255, 255, 255, 0.7);
            transition: all 0.2s;
            font-size: 0.9rem;
        }

        .channel-link:hover, .voice-link:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
        }

        .channel-link i, .voice-link i {
            margin-right: 8px;
        }

        .participants {
            font-size: 0.7rem;
            color: rgba(255, 255, 255, 0.4);
        }

        .online-user {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 0.5rem 0.8rem;
            font-size: 0.85rem;
            color: rgba(255, 255, 255, 0.7);
            text-decoration: none;
            border-radius: 0.5rem;
            transition: all 0.2s;
        }

        .online-user:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
        }

        .online-user .status-dot-mini {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #4ade80;
        }

        /* Sidebar Footer */
        .sidebar-footer {
            padding: 1rem 1.5rem;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .logout-btn, .admin-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 0.7rem;
            border-radius: 2rem;
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 500;
            transition: all 0.2s;
        }

        .logout-btn {
            background: rgba(239, 68, 68, 0.2);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #f87171;
        }

        .logout-btn:hover {
            background: rgba(239, 68, 68, 0.3);
            transform: translateY(-2px);
        }

        .admin-btn {
            background: rgba(59, 130, 246, 0.2);
            border: 1px solid rgba(59, 130, 246, 0.3);
            color: #60a5fa;
        }

        .admin-btn:hover {
            background: rgba(59, 130, 246, 0.3);
            transform: translateY(-2px);
        }

        /* Main Content */
        .main-content {
            flex: 1;
            overflow-y: auto;
            padding: 2rem;
        }

        /* Welcome Screen */
        .welcome-screen {
            min-height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .welcome-content {
            text-align: center;
            max-width: 600px;
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border-radius: 2rem;
            padding: 3rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .welcome-content h1 {
            font-size: 2rem;
            margin-bottom: 1rem;
            background: linear-gradient(to right, #fff, #ffe6b0);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .welcome-content p {
            color: rgba(255, 255, 255, 0.7);
            margin-bottom: 2rem;
        }

        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-top: 1rem;
        }

        .action-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 1.5rem;
            padding: 1.5rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .action-card:hover {
            transform: translateY(-5px);
            background: rgba(255, 255, 255, 0.1);
            border-color: #ffd966;
        }

        .action-card .icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        .action-card h3 {
            font-size: 1.2rem;
            margin-bottom: 0.5rem;
            color: white;
        }

        .action-card p {
            font-size: 0.85rem;
            color: rgba(255, 255, 255, 0.6);
            margin: 0;
        }

        /* Recent DMs Section */
        .recent-dms {
            margin-top: 2rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 1rem;
            padding: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .recent-dms h3 {
            font-size: 1rem;
            margin-bottom: 1rem;
            color: #ffd966;
        }

        .dm-list {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .dm-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.8rem;
            background: rgba(255, 255, 255, 0.03);
            border-radius: 0.75rem;
            text-decoration: none;
            transition: all 0.2s;
        }

        .dm-item:hover {
            background: rgba(255, 255, 255, 0.1);
        }

        .dm-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .dm-avatar {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #fbbf24, #f59e0b);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: #1e1e2f;
        }

        .dm-name {
            color: white;
            font-weight: 500;
        }

        .dm-status {
            font-size: 0.7rem;
            color: rgba(255, 255, 255, 0.5);
        }

        .dm-time {
            font-size: 0.7rem;
            color: rgba(255, 255, 255, 0.4);
        }

        /* Scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
        }

        ::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.05);
        }

        ::-webkit-scrollbar-thumb {
            background: rgba(255, 215, 0, 0.3);
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #ffd966;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                width: 80px;
            }
            
            .sidebar-header h2,
            .user-details,
            .nav-section h3,
            .channel-link span:first-child,
            .voice-link span:first-child {
                display: none;
            }
            
            .channel-link, .voice-link {
                justify-content: center;
            }
            
            .channel-link i, .voice-link i {
                margin: 0;
                font-size: 1.2rem;
            }
            
            .quick-actions {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="app-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-comment-dots"></i> SyncTalk</h2>
                <div class="user-info">
                    <div class="avatar">
                        <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                        <span class="status-dot"></span>
                    </div>
                    <div class="user-details">
                        <span class="username"><?php echo htmlspecialchars($user['username']); ?></span>
                        <span class="status-text">
                            <i class="fas fa-circle"></i> Online
                        </span>
                    </div>
                </div>
            </div>
            
            <div class="sidebar-nav">
                <div class="nav-section">
                    <h3><i class="fas fa-hashtag"></i> Text Channels</h3>
                    <?php if (count($channels) > 0): ?>
                        <?php foreach ($channels as $channel): ?>
                            <?php if (isset($channel['type']) && $channel['type'] == 'text'): ?>
                                <a href="chat.php?channel=<?php echo $channel['id']; ?>" class="channel-link">
                                    <span><i class="fas fa-hashtag"></i> <?php echo htmlspecialchars($channel['name']); ?></span>
                                </a>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div style="color: rgba(255,255,255,0.5); font-size: 0.8rem; padding: 0.5rem;">No channels available</div>
                    <?php endif; ?>
                </div>
                
                <div class="nav-section">
                    <h3><i class="fas fa-microphone-alt"></i> Voice Channels</h3>
                    <?php if (count($voiceRooms) > 0): ?>
                        <?php foreach ($voiceRooms as $room): ?>
                            <a href="voice-chat.php?room=<?php echo $room['id']; ?>" class="voice-link">
                                <span><i class="fas fa-volume-up"></i> <?php echo htmlspecialchars($room['name']); ?></span>
                                <span class="participants"><?php echo isset($room['participants']) ? $room['participants'] : 0; ?> online</span>
                            </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div style="color: rgba(255,255,255,0.5); font-size: 0.8rem; padding: 0.5rem;">No voice channels available</div>
                    <?php endif; ?>
                </div>
                
                <div class="nav-section">
                    <h3><i class="fas fa-users"></i> Online (<?php echo count($onlineUsers); ?>)</h3>
                    <?php if (count($onlineUsers) > 0): ?>
                        <?php foreach ($onlineUsers as $online): ?>
                            <?php if (isset($online['id']) && $online['id'] != $user['id']): ?>
                                <a href="dm_users.php?user_id=<?php echo $online['id']; ?>" class="online-user">
                                    <span class="status-dot-mini"></span>
                                    <?php echo htmlspecialchars($online['username']); ?>
                                </a>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div style="color: rgba(255,255,255,0.5); font-size: 0.8rem; padding: 0.5rem;">No users online</div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="sidebar-footer">
                <a href="logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
                <?php if ($auth->isAdmin()): ?>
                    <a href="admin/index.php" class="admin-btn">
                        <i class="fas fa-shield-alt"></i> Admin Panel
                    </a>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <div class="welcome-screen">
                <div class="welcome-content">
                    <i class="fas fa-comment-dots" style="font-size: 4rem; color: #ffd966; margin-bottom: 1rem;"></i>
                    <h1>Welcome back, <?php echo htmlspecialchars($user['username']); ?>!</h1>
                    <p>Select a channel to start chatting or join a voice room</p>
                    
                    <div class="quick-actions">
                        <div class="action-card" onclick="location.href='chat.php?channel=1'">
                            <div class="icon">💬</div>
                            <h3>Text Chat</h3>
                            <p>Join text channels and start messaging</p>
                        </div>
                        <div class="action-card" onclick="location.href='voice-chat.php?room=1'">
                            <div class="icon">🎤</div>
                            <h3>Voice Chat</h3>
                            <p>Real-time voice conversations</p>
                        </div>
                        <div class="action-card" onclick="location.href='dm_users.php'">
                            <div class="icon">💌</div>
                            <h3>Direct Messages</h3>
                            <p>Private conversations with friends</p>
                        </div>
                    </div>
                    
                    <?php if (count($recentDMs) > 0): ?>
                    <div class="recent-dms">
                        <h3><i class="fas fa-clock"></i> Recent Conversations</h3>
                        <div class="dm-list">
                            <?php foreach ($recentDMs as $dm): ?>
                                <?php if (isset($dm['other_user_id'], $dm['username'])): ?>
                                    <a href="dm_users.php?user_id=<?php echo $dm['other_user_id']; ?>" class="dm-item">
                                        <div class="dm-info">
                                            <div class="dm-avatar">
                                                <?php echo strtoupper(substr($dm['username'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <div class="dm-name"><?php echo htmlspecialchars($dm['username']); ?></div>
                                                <div class="dm-status">Click to chat</div>
                                            </div>
                                        </div>
                                        <div class="dm-time">
                                            <?php echo isset($dm['last_message']) ? date('H:i', strtotime($dm['last_message'])) : 'New'; ?>
                                        </div>
                                    </a>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Auto-refresh online users every 30 seconds
        setInterval(function() {
            fetch('api/users.php?action=online')
                .then(response => response.json())
                .then(data => {
                    console.log('Online users updated:', data);
                })
                .catch(error => console.error('Error fetching online users:', error));
        }, 30000);
        
        // Update online status
        function updateStatus() {
            fetch('api/update_status.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ status: 'online' })
            }).catch(console.error);
        }
        
        updateStatus();
        setInterval(updateStatus, 60000); // Update every minute
    </script>
</body>
</html>