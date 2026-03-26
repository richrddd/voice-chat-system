<?php
function sanitize($input) {
    return htmlspecialchars(strip_tags(trim($input)));
}

function getMessages($channel_id, $limit = 50) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT m.*, u.username, u.avatar 
        FROM messages m 
        JOIN users u ON m.user_id = u.id 
        WHERE m.channel_id = ? 
        ORDER BY m.created_at DESC 
        LIMIT ?
    ");
    $stmt->execute([$channel_id, $limit]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function sendMessage($channel_id, $user_id, $message) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO messages (channel_id, user_id, message) VALUES (?, ?, ?)");
    return $stmt->execute([$channel_id, $user_id, $message]);
}

function getChannels() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM channels ORDER BY id");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getVoiceRooms() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM voice_rooms WHERE is_active = TRUE");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function updateUserStatus($user_id, $status) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE users SET status = ?, last_seen = NOW() WHERE id = ?");
    return $stmt->execute([$status, $user_id]);
}

function getOnlineUsers() {
    global $pdo;
    $stmt = $pdo->prepare("SELECT id, username, status FROM users WHERE status = 'online' OR last_seen > DATE_SUB(NOW(), INTERVAL 5 MINUTE)");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getUserById($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getChannelById($channel_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM channels WHERE id = ?");
    $stmt->execute([$channel_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}
?>