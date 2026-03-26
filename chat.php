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
$channel_id = isset($_GET['channel']) ? (int)$_GET['channel'] : 1;
$channels = getChannels();
$messages = getMessages($channel_id);

// Get current channel info
$stmt = $pdo->prepare("SELECT * FROM channels WHERE id = ?");
$stmt->execute([$channel_id]);
$currentChannel = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($currentChannel['name']); ?> - VoiceChat</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="app-container">
        <!-- Sidebar (same as dashboard) -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>🎙️ VoiceChat</h2>
                <div class="user-info">
                    <img src="assets/avatars/<?php echo $user['avatar']; ?>" class="avatar">
                    <div class="user-details">
                        <span class="username"><?php echo htmlspecialchars($user['username']); ?></span>
                        <span class="status <?php echo $user['status']; ?>">● <?php echo $user['status']; ?></span>
                    </div>
                </div>
            </div>
            
            <div class="sidebar-nav">
                <div class="nav-section">
                    <h3>Text Channels</h3>
                    <?php foreach ($channels as $channel): ?>
                        <?php if ($channel['type'] == 'text'): ?>
                            <a href="chat.php?channel=<?php echo $channel['id']; ?>" class="channel-link <?php echo $channel['id'] == $channel_id ? 'active' : ''; ?>">
                                # <?php echo htmlspecialchars($channel['name']); ?>
                            </a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <div class="sidebar-footer">
                <a href="logout.php" class="logout-btn">🚪 Logout</a>
                <?php if ($auth->isAdmin()): ?>
                    <a href="admin/index.php" class="admin-btn">⚙️ Admin Panel</a>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Chat Area -->
        <div class="chat-area">
            <div class="chat-header">
                <h2># <?php echo htmlspecialchars($currentChannel['name']); ?></h2>
                <p><?php echo htmlspecialchars($currentChannel['description']); ?></p>
            </div>
            
            <div class="messages-container" id="messagesContainer">
                <?php foreach(array_reverse($messages) as $message): ?>
                    <div class="message">
                        <img src="assets/avatars/<?php echo $message['avatar']; ?>" class="message-avatar">
                        <div class="message-content">
                            <div class="message-header">
                                <span class="message-author"><?php echo htmlspecialchars($message['username']); ?></span>
                                <span class="message-time"><?php echo date('H:i', strtotime($message['created_at'])); ?></span>
                            </div>
                            <div class="message-text"><?php echo nl2br(htmlspecialchars($message['message'])); ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div class="message-input-container">
                <form id="messageForm">
                    <input type="hidden" name="channel_id" value="<?php echo $channel_id; ?>">
                    <textarea id="messageInput" placeholder="Type your message..." rows="1"></textarea>
                    <button type="submit" class="send-btn">Send</button>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.socket.io/4.5.4/socket.io.min.js"></script>
    <script>
        const channelId = <?php echo $channel_id; ?>;
        const userId = <?php echo $user['id']; ?>;
        const username = '<?php echo htmlspecialchars($user['username']); ?>';
        const signalingServerUrl = 'https://your-backend-url.up.railway.app'; // Update this
        
        let socket = io(signalingServerUrl);
        
        // Join channel room
        socket.emit('join-channel', channelId, userId, username);
        
        // Handle incoming messages
        socket.on('new-message', (data) => {
            if (data.channel_id === channelId) {
                appendMessage(data);
            }
        });
        
        // Send message
        document.getElementById('messageForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const messageInput = document.getElementById('messageInput');
            const message = messageInput.value.trim();
            
            if (message) {
                const data = {
                    channel_id: channelId,
                    user_id: userId,
                    username: username,
                    message: message
                };
                
                // Send via socket
                socket.emit('send-message', data);
                
                // Save to database via AJAX
                await fetch('api/messages.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify(data)
                });
                
                messageInput.value = '';
                messageInput.style.height = 'auto';
            }
        });
        
        function appendMessage(data) {
            const messagesContainer = document.getElementById('messagesContainer');
            const messageDiv = document.createElement('div');
            messageDiv.className = 'message';
            messageDiv.innerHTML = `
                <img src="assets/avatars/default.png" class="message-avatar">
                <div class="message-content">
                    <div class="message-header">
                        <span class="message-author">${escapeHtml(data.username)}</span>
                        <span class="message-time">Just now</span>
                    </div>
                    <div class="message-text">${escapeHtml(data.message)}</div>
                </div>
            `;
            messagesContainer.appendChild(messageDiv);
            messagesContainer.scrollTop = messagesContainer.scrollHeight;
        }
        
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        // Auto-resize textarea
        document.getElementById('messageInput').addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = (this.scrollHeight) + 'px';
        });
        
        // Scroll to bottom
        const messagesContainer = document.getElementById('messagesContainer');
        messagesContainer.scrollTop = messagesContainer.scrollHeight;
    </script>
</body>
</html>