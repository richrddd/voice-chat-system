<?php
session_start();
$roomId = isset($_GET['room']) ? htmlspecialchars($_GET['room']) : 'general';
$username = isset($_GET['username']) ? htmlspecialchars($_GET['username']) : $_SESSION['username'] ?? 'Guest';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voice Chat - <?php echo $roomId; ?> Room</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container voice-chat-container">
        <div class="voice-header">
            <button class="back-btn" onclick="window.location.href='index.php'">← Back to Rooms</button>
            <h1>🎤 Voice Chat Room: <?php echo ucfirst($roomId); ?></h1>
            <div class="participants">
                <span id="participantCount">0</span> participants
            </div>
        </div>
        
        <div class="voice-main">
            <div class="voice-controls">
                <button id="muteBtn" class="control-btn">
                    <span class="icon">🎤</span>
                    <span>Mute</span>
                </button>
                <button id="leaveBtn" class="control-btn leave-btn">
                    <span class="icon">🚪</span>
                    <span>Leave</span>
                </button>
            </div>
            
            <div class="voice-status">
                <div class="status-indicator" id="statusIndicator">
                    <div class="pulse"></div>
                    <span>Connecting...</span>
                </div>
            </div>
            
            <div class="participants-list">
                <h3>Participants</h3>
                <ul id="participantsList">
                    <li>You (<?php echo htmlspecialchars($username); ?>)</li>
                </ul>
            </div>
        </div>
        
        <div class="debug-info" id="debugInfo" style="display: none;"></div>
    </div>
    
    <script src="https://cdn.socket.io/4.5.4/socket.io.min.js"></script>
    <script>
        // Pass PHP variables to JavaScript
        const roomId = '<?php echo $roomId; ?>';
        const username = '<?php echo htmlspecialchars($username); ?>';
        const signalingServerUrl = 'https://your-backend-url.onrender.com'; // Update this after deployment
    </script>
    <script src="voice-chat.js"></script>
</body>
</html>