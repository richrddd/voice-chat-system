<?php
session_start();
// Simple demo - in production, use proper user authentication
if (!isset($_SESSION['username'])) {
    $_SESSION['username'] = 'User_' . rand(1000, 9999);
}
$username = $_SESSION['username'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voice Chat System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🎙️ Voice Chat System</h1>
            <div class="user-info">
                <span>Welcome, <?php echo htmlspecialchars($username); ?></span>
            </div>
        </div>
        
        <div class="main-content">
            <div class="chat-rooms">
                <h2>Available Rooms</h2>
                <div class="rooms-list">
                    <div class="room-card" onclick="joinRoom('general')">
                        <div class="room-icon">💬</div>
                        <h3>General Chat</h3>
                        <p>Join general voice discussion</p>
                        <button class="join-btn">Join Room</button>
                    </div>
                    
                    <div class="room-card" onclick="joinRoom('gaming')">
                        <div class="room-icon">🎮</div>
                        <h3>Gaming</h3>
                        <p>Chat with gamers</p>
                        <button class="join-btn">Join Room</button>
                    </div>
                    
                    <div class="room-card" onclick="joinRoom('music')">
                        <div class="room-icon">🎵</div>
                        <h3>Music</h3>
                        <p>Music lovers unite</p>
                        <button class="join-btn">Join Room</button>
                    </div>
                    
                    <div class="room-card" onclick="joinRoom('tech')">
                        <div class="room-icon">💻</div>
                        <h3>Technology</h3>
                        <p>Tech discussions</p>
                        <button class="join-btn">Join Room</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function joinRoom(roomId) {
            window.location.href = `voice-chat.php?room=${roomId}&username=<?php echo urlencode($username); ?>`;
        }
    </script>
</body>
</html>