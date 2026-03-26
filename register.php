<?php
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$auth = new Auth($pdo);
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username']);
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (empty($username) || empty($email) || empty($password)) {
        $error = "All fields are required.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match";
    } else {
        $result = $auth->register($username, $email, $password);
        if ($result['success']) {
            header('Location: login.php?registered=1');
            exit;
        }
        $error = $result['message'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SyncTalk REGISTER - Voice Chat System</title>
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
            display: flex;
            align-items: center;
            justify-content: center;
            background: radial-gradient(circle at 10% 30%, #1a2a6c, #b21f1f, #fdbb2d);
            background-size: 300% 300%;
            animation: gradientFlow 14s ease infinite;
            padding: 1rem;
        }

        @keyframes gradientFlow {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        .register-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(16px) saturate(180%);
            border-radius: 2.5rem;
            padding: 3rem 2.5rem;
            width: 100%;
            max-width: 480px;
            box-shadow: 0 30px 60px -10px rgba(0, 0, 0, 0.5), 0 0 0 1px rgba(255, 255, 255, 0.1) inset;
            border: 1px solid rgba(255,255,255,0.2);
            transition: transform 0.3s ease;
            color: white;
        }

        .register-card:hover {
            transform: scale(1.01);
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 1.8rem;
        }

        .brand i {
            font-size: 3rem;
            filter: drop-shadow(0 8px 12px rgba(0,0,0,0.4));
            background: linear-gradient(145deg, #fff6, #ffffff);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .brand h2 {
            font-size: 2.4rem;
            font-weight: 700;
            letter-spacing: -0.5px;
            background: linear-gradient(to right, #fff, #ffe6b0);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .input-group {
            display: flex;
            align-items: center;
            background: rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(6px);
            border-radius: 3rem;
            margin-bottom: 1.3rem;
            padding: 0.1rem 1.2rem;
            border: 1px solid rgba(255,255,255,0.2);
            transition: all 0.2s;
        }

        .input-group:focus-within {
            border-color: #ffd966;
            box-shadow: 0 0 0 3px rgba(255, 215, 0, 0.3);
            background: rgba(0, 0, 0, 0.45);
        }

        .input-group i {
            color: #ffecb3;
            font-size: 1.2rem;
            width: 2rem;
            text-align: center;
        }

        .input-group input {
            width: 100%;
            background: transparent;
            border: none;
            padding: 1rem 0.8rem 1rem 0.2rem;
            font-size: 1rem;
            color: white;
            outline: none;
        }

        .input-group input::placeholder {
            color: rgba(255,255,240,0.65);
        }

        .error-message {
            background: rgba(220, 38, 38, 0.25);
            border-left: 5px solid #ffb3b3;
            border-radius: 1rem;
            padding: 0.8rem 1.2rem;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }

        .register-btn {
            width: 100%;
            padding: 1rem;
            border-radius: 3rem;
            border: none;
            background: linear-gradient(145deg, #fbbf24, #f59e0b);
            color: #1e1e2f;
            font-size: 1.25rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.25s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 0.5rem;
        }

        .register-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 20px 30px -6px #fbbf24;
        }

        .login-section {
            text-align: center;
            margin-top: 1.5rem;
        }

        .login-link {
            color: #ffe484;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .footer-note {
            margin-top: 1.5rem;
            font-size: 0.75rem;
            text-align: center;
            opacity: 0.5;
            border-top: 1px dashed rgba(255,255,255,0.2);
            padding-top: 1rem;
        }
    </style>
</head>
<body>
    <div class="register-card">
        <div class="brand">
            <i class="fas fa-user-plus"></i>
            <h2>Create Account</h2>
        </div>

        <?php if($error): ?>
        <div class="error-message">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span><?php echo htmlspecialchars($error); ?></span>
        </div>
        <?php endif; ?>

        <form method="POST">
            <div class="input-group">
                <i class="fas fa-user"></i>
                <input type="text" name="username" placeholder="Username" required>
            </div>
            
            <div class="input-group">
                <i class="fas fa-envelope"></i>
                <input type="email" name="email" placeholder="Email" required>
            </div>
            
            <div class="input-group">
                <i class="fas fa-lock"></i>
                <input type="password" name="password" placeholder="Password" required>
            </div>
            
            <div class="input-group">
                <i class="fas fa-check-circle"></i>
                <input type="password" name="confirm_password" placeholder="Confirm Password" required>
            </div>
            
            <button type="submit" class="register-btn">
                <span>Register</span>
                <i class="fas fa-arrow-right"></i>
            </button>
        </form>
        
        <div class="login-section">
            <span>Already have an account? </span>
            <a href="login.php" class="login-link">Login here <i class="fas fa-chevron-right"></i></a>
        </div>
        
        <div class="footer-note">
            <i class="fa-regular fa-message"></i> join the community · free voice chat
        </div>
    </div>
</body>
</html>