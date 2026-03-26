<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/admin-auth.php';

$auth = new Auth($pdo);
if (!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header('Location: ../login.php');
    exit;
}

// Handle user actions
if (isset($_POST['action'])) {
    if ($_POST['action'] == 'delete' && isset($_POST['user_id'])) {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role != 'admin'");
        $stmt->execute([$_POST['user_id']]);
    }
    
    if ($_POST['action'] == 'ban' && isset($_POST['user_id'])) {
        $stmt = $pdo->prepare("UPDATE users SET status = 'banned' WHERE id = ?");
        $stmt->execute([$_POST['user_id']]);
    }
}

// Get all users
$users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users - Admin Panel</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <div class="admin-container">
        <div class="admin-sidebar">
            <h2>⚙️ Admin Panel</h2>
            <nav>
                <a href="index.php">📊 Dashboard</a>
                <a href="users.php" class="active">👥 Users</a>
                <a href="channels.php">💬 Channels</a>
                <a href="settings.php">⚙️ Settings</a>
                <a href="../dashboard.php">🔙 Back to Site</a>
            </nav>
        </div>
        
        <div class="admin-content">
            <h1>Manage Users</h1>
            
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?php echo $user['id']; ?></td>
                        <td><?php echo htmlspecialchars($user['username']); ?></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td>
                            <span class="badge <?php echo $user['role']; ?>">
                                <?php echo $user['role']; ?>
                            </span>
                        </td>
                        <td>
                            <span class="status-dot <?php echo $user['status']; ?>"></span>
                            <?php echo $user['status']; ?>
                        </td>
                        <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                        <td>
                            <?php if ($user['role'] != 'admin'): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <button type="submit" name="action" value="delete" class="btn-danger" onclick="return confirm('Delete this user?')">Delete</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>