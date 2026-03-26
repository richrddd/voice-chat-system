<?php
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$auth = new Auth($pdo);
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];
    
    if (empty($username) || empty($password)) {
        $error = "Please enter username and password.";
    } else {
        $result = $auth->login($username, $password);
        if ($result['success']) {
            if ($result['role'] === 'admin') {
                header('Location: admin/index.php');
            } else {
                header('Location: dashboard.php');
            }
            exit;
        } else {
            $error = $result['message'];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SyncTalk LOGIN - Voice Chat System</title>
    <!-- Font Awesome 6 (free) for clean icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }

        /* smooth, animated gradient background — deeper & modern */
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

        /* glass‑morphism card — light, blur, premium feel */
        .login-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(16px) saturate(180%);
            -webkit-backdrop-filter: blur(16px) saturate(180%);
            border-radius: 2.5rem;
            padding: 3rem 2.5rem;
            width: 100%;
            max-width: 440px;
            box-shadow: 0 30px 60px -10px rgba(0, 0, 0, 0.5), 0 0 0 1px rgba(255, 255, 255, 0.1) inset;
            border: 1px solid rgba(255,255,255,0.2);
            transition: transform 0.3s ease;
            color: white;
        }

        .login-card:hover {
            transform: scale(1.01);
        }

        /* header area with icon + tagline */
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
            text-shadow: 0 2px 5px rgba(0,0,0,0.3);
        }

        .tagline {
            font-size: 1rem;
            font-weight: 300;
            margin-bottom: 2.2rem;
            opacity: 0.85;
            display: flex;
            align-items: center;
            gap: 8px;
            background: rgba(255,255,255,0.08);
            padding: 0.7rem 1.2rem;
            border-radius: 40px;
            backdrop-filter: blur(4px);
            border: 1px solid rgba(255,255,255,0.15);
        }

        .tagline i {
            font-size: 1.2rem;
            color: #ffe074;
        }

        /* input groups — icon + field */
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
            font-weight: 400;
        }

        .input-group input::placeholder {
            color: rgba(255,255,240,0.65);
            font-weight: 300;
            letter-spacing: 0.3px;
        }

        /* error message styled with icon */
        .error-message {
            background: rgba(220, 38, 38, 0.25);
            backdrop-filter: blur(4px);
            border-left: 5px solid #ffb3b3;
            border-radius: 1rem;
            padding: 0.8rem 1.2rem;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 0.8rem;
            font-size: 0.95rem;
            color: #fff0f0;
            border: 1px solid rgba(255,100,100,0.3);
            font-weight: 400;
        }

        .error-message i {
            font-size: 1.3rem;
            color: #ffb8b8;
        }

        /* success message styled */
        .success-message {
            background: rgba(76, 217, 100, 0.25);
            backdrop-filter: blur(4px);
            border-left: 5px solid #4cd964;
            border-radius: 1rem;
            padding: 0.8rem 1.2rem;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 0.8rem;
            font-size: 0.95rem;
            color: #e0ffe0;
            border: 1px solid rgba(76, 217, 100, 0.3);
        }

        /* modern button with gradient */
        .login-btn {
            width: 100%;
            padding: 1rem;
            border-radius: 3rem;
            border: none;
            background: linear-gradient(145deg, #fbbf24, #f59e0b);
            color: #1e1e2f;
            font-size: 1.25rem;
            font-weight: 700;
            letter-spacing: 0.5px;
            cursor: pointer;
            transition: all 0.25s;
            box-shadow: 0 15px 25px -8px rgba(245, 158, 11, 0.4);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 0.5rem;
            border: 1px solid rgba(255,255,255,0.3);
        }

        .login-btn i {
            font-size: 1.2rem;
            transition: transform 0.2s;
        }

        .login-btn:hover {
            background: linear-gradient(145deg, #fcd34d, #fbbf24);
            box-shadow: 0 20px 30px -6px #fbbf24;
            transform: translateY(-3px);
        }

        .login-btn:hover i {
            transform: translateX(5px);
        }

        /* Admin login button - NEW STYLE */
        .admin-login-section {
            margin-top: 1rem;
            text-align: center;
        }

        .admin-btn {
            width: 100%;
            padding: 0.9rem;
            border-radius: 3rem;
            border: none;
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            color: white;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.25s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            margin-top: 0.5rem;
        }

        .admin-btn i {
            font-size: 1.1rem;
            color: #ffd966;
        }

        .admin-btn:hover {
            background: rgba(255, 255, 255, 0.25);
            transform: translateY(-2px);
            border-color: rgba(255, 215, 0, 0.6);
        }

        /* Divider with OR text */
        .divider {
            display: flex;
            align-items: center;
            text-align: center;
            margin: 1.5rem 0 1rem;
            color: rgba(255, 255, 255, 0.5);
            font-size: 0.85rem;
        }

        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        }

        .divider::before {
            margin-right: 0.8rem;
        }

        .divider::after {
            margin-left: 0.8rem;
        }

        /* register link area */
        .register-section {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-top: 2rem;
            gap: 10px;
            font-weight: 300;
            background: rgba(0,0,0,0.2);
            padding: 0.9rem 1.2rem;
            border-radius: 3rem;
            backdrop-filter: blur(5px);
            border: 1px solid rgba(255,255,255,0.1);
        }

        .register-section span {
            color: rgba(255,255,255,0.8);
        }

        .register-link {
            color: #ffe484;
            text-decoration: none;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: 0.2s;
        }

        .register-link i {
            font-size: 0.9rem;
        }

        .register-link:hover {
            color: white;
            text-decoration: underline;
            text-underline-offset: 4px;
        }

        /* subtle additional detail */
        .footer-note {
            margin-top: 1.8rem;
            font-size: 0.75rem;
            text-align: center;
            opacity: 0.5;
            letter-spacing: 0.3px;
            border-top: 1px dashed rgba(255,255,255,0.2);
            padding-top: 1rem;
        }

        /* responsive touch */
        @media (max-width: 450px) {
            .login-card { padding: 2rem 1.5rem; }
            .brand h2 { font-size: 2rem; }
        }

        /* admin badge */
        .admin-badge {
            position: fixed;
            top: 20px;
            right: 20px;
            background: rgba(0,0,0,0.5);
            backdrop-filter: blur(10px);
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            color: #ffd966;
            cursor: pointer;
            transition: all 0.3s;
            z-index: 1000;
            font-family: monospace;
        }

        .admin-badge:hover {
            background: rgba(0,0,0,0.7);
            transform: scale(1.05);
        }
    </style>
</head>
<body>

<!-- Floating Admin Badge -->
<div class="admin-badge" onclick="scrollToAdmin()">
    <i class="fas fa-shield-alt"></i> Admin Access
</div>

<div class="login-card">
    <!-- brand with illustration -->
    <div class="brand">
        <i class="fas fa-comment-dots"></i>
        <h2>SyncTalk</h2>
    </div>

    <!-- clever tagline with emoji replacement via icon -->
    <div class="tagline">
        <i class="fa-regular fa-face-smile"></i>
        <span>because yelling across the room is outdated</span>
    </div>

    <!-- Display success message from registration -->
    <?php if (isset($_GET['registered'])): ?>
    <div class="success-message">
        <i class="fa-solid fa-check-circle"></i>
        <span>Registration successful! Please login.</span>
    </div>
    <?php endif; ?>

    <!-- Display actual error message from PHP -->
    <?php if($error != ""): ?>
    <div class="error-message">
        <i class="fa-solid fa-circle-exclamation"></i>
        <span><?php echo htmlspecialchars($error); ?></span>
    </div>
    <?php endif; ?>

    <!-- Regular User Login Form -->
    <form method="POST" action="" id="userLoginForm">
        <!-- username field with icon -->
        <div class="input-group">
            <i class="fas fa-user"></i>
            <input type="text" name="username" id="username" placeholder="Username or Email" required value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
        </div>

        <!-- password field with icon -->
        <div class="input-group">
            <i class="fas fa-lock"></i>
            <input type="password" name="password" id="password" placeholder="Password" required>
        </div>

        <!-- modern submit button -->
        <button type="submit" class="login-btn">
            <span>Log in as User</span>
            <i class="fas fa-arrow-right-to-bracket"></i>
        </button>
    </form>

    <!-- Divider -->
    <div class="divider">OR</div>

    <!-- Admin Login Section -->
    <div class="admin-login-section" id="adminSection">
        <button type="button" class="admin-btn" onclick="showAdminLogin()">
            <i class="fas fa-shield-alt"></i>
            <span>Login as Administrator</span>
            <i class="fas fa-arrow-right"></i>
        </button>
    </div>

    <!-- register link area with extra arrow -->
    <div class="register-section">
        <span>Don't have an account?</span>
        <a href="register.php" class="register-link">
            Register <i class="fas fa-chevron-right"></i>
        </a>
    </div>

    <!-- tiny micro-detail — just for atmosphere -->
    <div class="footer-note">
        <i class="fa-regular fa-message"></i> real‑time chat · voice calls · secure
    </div>
</div>

<script>
    function showAdminLogin() {
        // Create modal for admin login
        const modal = document.createElement('div');
        modal.style.position = 'fixed';
        modal.style.top = '0';
        modal.style.left = '0';
        modal.style.width = '100%';
        modal.style.height = '100%';
        modal.style.backgroundColor = 'rgba(0,0,0,0.7)';
        modal.style.backdropFilter = 'blur(8px)';
        modal.style.zIndex = '2000';
        modal.style.display = 'flex';
        modal.style.alignItems = 'center';
        modal.style.justifyContent = 'center';
        
        modal.innerHTML = `
            <div style="background: rgba(30,30,50,0.95); backdrop-filter: blur(20px); padding: 2rem; border-radius: 2rem; width: 90%; max-width: 400px; border: 1px solid rgba(255,215,0,0.3); box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                    <h3 style="color: #ffd966; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-shield-alt"></i> Admin Login
                    </h3>
                    <button onclick="this.closest('div').parentElement.remove()" style="background: none; border: none; color: white; font-size: 1.5rem; cursor: pointer; width: 30px; height: 30px; display: flex; align-items: center; justify-content: center;">&times;</button>
                </div>
                <form method="POST" action="" id="adminLoginForm">
                    <div style="margin-bottom: 1rem;">
                        <label style="color: white; display: block; margin-bottom: 0.5rem;">Admin Username</label>
                        <input type="text" name="username" id="admin_username" placeholder="Enter admin username" required style="width: 100%; padding: 0.8rem; border-radius: 2rem; border: 1px solid rgba(255,215,0,0.3); background: rgba(255,255,255,0.1); color: white; outline: none;">
                    </div>
                    <div style="margin-bottom: 1.5rem;">
                        <label style="color: white; display: block; margin-bottom: 0.5rem;">Admin Password</label>
                        <input type="password" name="password" id="admin_password" placeholder="Enter admin password" required style="width: 100%; padding: 0.8rem; border-radius: 2rem; border: 1px solid rgba(255,215,0,0.3); background: rgba(255,255,255,0.1); color: white; outline: none;">
                    </div>
                    <button type="submit" style="width: 100%; padding: 0.8rem; border-radius: 2rem; background: linear-gradient(145deg, #ffd966, #f59e0b); color: #1e1e2f; font-weight: bold; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 10px;">
                        <i class="fas fa-shield-alt"></i> Login as Admin
                    </button>
                </form>
                <div style="margin-top: 1rem; text-align: center;">
                    <small style="color: rgba(255,255,255,0.5);">Default admin: admin / admin123</small>
                </div>
            </div>
        `;
        
        document.body.appendChild(modal);
        
        // Handle admin form submission
        const adminForm = modal.querySelector('#adminLoginForm');
        adminForm.onsubmit = function(e) {
            e.preventDefault();
            const formData = new FormData(adminForm);
            
            // Submit to same page
            fetch('', {
                method: 'POST',
                body: formData
            }).then(response => response.text())
              .then(html => {
                  // Check if login was successful by looking for redirect
                  if(html.includes('admin/index.php') || html.includes('Location: admin')) {
                      window.location.href = 'admin/index.php';
                  } else if(html.includes('dashboard.php')) {
                      window.location.href = 'dashboard.php';
                  } else {
                      // Reload page to show error
                      window.location.reload();
                  }
              }).catch(() => {
                  // If fetch fails, just submit normally
                  adminForm.submit();
              });
        };
    }
    
    function scrollToAdmin() {
        document.getElementById('adminSection').scrollIntoView({ behavior: 'smooth' });
        const adminSection = document.getElementById('adminSection');
        adminSection.style.animation = 'pulse 0.5s ease';
        setTimeout(() => {
            adminSection.style.animation = '';
        }, 500);
    }
    
    // Add pulse animation
    const style = document.createElement('style');
    style.textContent = `
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }
    `;
    document.head.appendChild(style);
    <script src="https://cdn.socket.io/4.5.4/socket.io.min.js"></script>
    <script>
        // Pass PHP variables to JavaScript
        const roomId = '<?php echo $roomId; ?>';
        const username = '<?php echo htmlspecialchars($username); ?>';
        const signalingServerUrl = 'https://voice-chat-system.up.railway.app';
    </script>
    <script src="voice-chat.js"></script>
</script>

</body>
</html>