<?php
// Start session
session_start();

// ===== FIX: Clear any existing admin cookies and session state on login page =====
// This ensures the login page always shows fresh and doesn't inherit stale admin state.
if (isset($_COOKIE['admin_auth'])) {
    setcookie('admin_auth', '', time() - 3600, '/');
    setcookie('admin_user', '', time() - 3600, '/');
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

unset($_SESSION['admin_logged_in']);
unset($_SESSION['admin_username']);

// Admin session file (for compatibility with dashboard)
$admin_session_file = 'admin_session.txt';
if (file_exists($admin_session_file)) {
    @unlink($admin_session_file);
}
// ===== END FIX =====

// Require a real login attempt every time instead of auto-accepting a stale session file.
$error = '';

$admin_credentials_file = 'admin_credentials.json';
$expected_username = 'admin1';
$expected_password = 'ejis112';

if (file_exists($admin_credentials_file)) {
    $saved_credentials = json_decode(file_get_contents($admin_credentials_file), true);
    if (is_array($saved_credentials)) {
        $expected_username = trim($saved_credentials['username'] ?? $expected_username);
        $expected_password = trim($saved_credentials['password'] ?? $expected_password);
    }
}

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    
    if (empty($username) || empty($password)) {
        $error = "Please enter both username and password.";
    } elseif ($username === $expected_username && $password === $expected_password) {
        // Store login in file
        file_put_contents($admin_session_file, $username . '|' . time());
        
        // Set session
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username'] = $username;
        
        // ===== FIX: Set cookies that expire when browser closes =====
        setcookie('admin_auth', 'true', 0, '/');
        setcookie('admin_user', $username, 0, '/');
        // ===== END FIX =====
        
        header("Location: admin_dashboard.php");
        exit();
    } else {
        $error = "Invalid admin credentials. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Merchant Bank · Admin Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        
        body { 
            background: linear-gradient(135deg, #0a0f1a 0%, #1a2f4a 50%, #0a0f1a 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            margin: 0;
        }
        
        .admin-login-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border-radius: 32px;
            padding: 3rem 2.5rem;
            max-width: 440px;
            width: 100%;
            box-shadow: 0 30px 80px rgba(0,0,0,0.5);
            border: 1px solid rgba(255,255,255,0.08);
            transition: all 0.3s ease;
        }
        
        .admin-login-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 40px 100px rgba(0,0,0,0.6);
        }
        
        .admin-login-card .logo {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .admin-login-card .logo .logo-icon {
            width: 80px;
            height: 80px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 0.75rem;
        }
        .admin-login-card .logo .logo-icon img { display: block; width: 100%; height: 100%; }
        
        .admin-login-card .logo h2 {
            color: #ffffff;
            font-weight: 800;
            font-size: 1.8rem;
            letter-spacing: -0.5px;
            margin-bottom: 2px;
        }
        
        .admin-login-card .logo h2 .bank-match {
            color: #c9a84c;
        }
        
        .admin-login-card .logo .subtitle {
            color: rgba(255,255,255,0.6);
            font-weight: 500;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
        }
        
        .admin-login-card .logo .admin-badge {
            display: inline-block;
            background: rgba(220,53,69,0.2);
            color: #ff6b6b;
            font-size: 0.6rem;
            font-weight: 700;
            padding: 0.2rem 0.8rem;
            border-radius: 20px;
            margin-top: 4px;
            letter-spacing: 0.5px;
            border: 1px solid rgba(220,53,69,0.3);
        }
        
        .admin-login-card .form-label {
            font-weight: 600;
            color: rgba(255,255,255,0.8);
            font-size: 0.9rem;
        }
        
        .admin-login-card .form-control {
            border-radius: 14px;
            padding: 0.85rem 1.2rem;
            border: 2px solid rgba(255,255,255,0.1);
            background: rgba(255,255,255,0.06);
            color: #ffffff;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }
        
        .admin-login-card .form-control:focus {
            border-color: #c9a84c;
            box-shadow: 0 0 0 4px rgba(201, 168, 76, 0.15);
            background: rgba(255,255,255,0.1);
            color: #ffffff;
        }
        
        .admin-login-card .form-control::placeholder {
            color: rgba(255,255,255,0.3);
        }
        
        .admin-login-card .input-group {
            position: relative;
        }
        
        .admin-login-card .input-group .input-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: rgba(255,255,255,0.3);
            font-size: 1.1rem;
            z-index: 10;
        }
        
        .admin-login-card .input-group .form-control {
            padding-left: 3rem;
        }
        
        .admin-login-card .input-group .form-control:focus + .input-icon {
            color: #c9a84c;
        }
        
        .btn-admin-login {
            background: linear-gradient(135deg, #1a5c9e, #0a2f5a);
            border: none;
            color: #fff;
            padding: 0.85rem;
            font-weight: 700;
            font-size: 1.05rem;
            border-radius: 14px;
            width: 100%;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .btn-admin-login:hover {
            background: linear-gradient(135deg, #1a5c9e, #143b6e);
            color: #fff;
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(26, 92, 158, 0.4);
        }
        
        .btn-admin-login:active {
            transform: scale(0.97);
        }
        
        .btn-admin-login::after {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 60%);
            opacity: 0;
            transition: opacity 0.5s ease;
        }
        
        .btn-admin-login:hover::after {
            opacity: 1;
        }
        
        .btn-admin-login i {
            margin-right: 8px;
        }
        
        .admin-login-card .alert {
            border-radius: 14px;
            border: none;
            padding: 0.85rem 1.2rem;
            background: rgba(220,53,69,0.15);
            color: #ff6b6b;
            border-left: 4px solid #dc3545;
        }
        
        .admin-login-card .back-link {
            color: rgba(255,255,255,0.4);
            text-decoration: none;
            font-size: 0.85rem;
            transition: all 0.3s ease;
        }
        
        .admin-login-card .back-link:hover {
            color: rgba(255,255,255,0.8);
        }
        
        .admin-login-card .security-badge {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 1rem;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid rgba(255,255,255,0.05);
        }
        
        .admin-login-card .security-badge span {
            color: rgba(255,255,255,0.3);
            font-size: 0.7rem;
        }
        
        .admin-login-card .security-badge i {
            color: rgba(255,255,255,0.2);
        }
        
        @media (max-width: 576px) {
            .admin-login-card {
                padding: 2rem 1.5rem;
                border-radius: 24px;
            }
            
            .admin-login-card .logo .logo-icon {
                width: 65px;
                height: 65px;
            }
            
            .admin-login-card .logo h2 {
                font-size: 1.5rem;
            }
            
            .admin-login-card .form-control {
                padding: 0.7rem 1rem;
                padding-left: 2.8rem;
                font-size: 0.9rem;
            }
            
            .btn-admin-login {
                padding: 0.7rem;
                font-size: 0.95rem;
            }
        }
    </style>
</head>
<body>
    <div class="admin-login-card">
        <div class="logo">
            <div class="logo-icon" role="img" aria-label="Merchant Bank logo">
                <img src="merchant-bank-logo.svg?v=12" alt="">
            </div>
            <h2>Merchant <span class="bank-match">Bank</span></h2>
            <p class="subtitle">Admin Control Panel</p>
            <span class="admin-badge">🔐 ADMIN ACCESS</span>
        </div>
        
        <?php if ($error): ?>
            <div class="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="mb-3">
                <label class="form-label fw-semibold"><i class="bi bi-person me-1"></i> Admin Username</label>
                <div class="input-group">
                    <input type="text" name="username" class="form-control" placeholder="Enter admin username" required autofocus>
                    <i class="bi bi-person input-icon"></i>
                </div>
            </div>
            <div class="mt-4 mb-3">
                <label class="form-label fw-semibold"><i class="bi bi-lock me-1"></i> Admin Password</label>
                <div class="input-group">
                    <input type="password" name="password" class="form-control" placeholder="Enter admin password" required>
                    <i class="bi bi-lock input-icon"></i>
                </div>
            </div>
            <button type="submit" class="btn-admin-login">
                <i class="bi bi-box-arrow-in-right"></i> Admin Login
            </button>
        </form>
        
        <div class="security-badge">
            <i class="bi bi-shield-check"></i>
            <span>Secure Admin Access</span>
            <i class="bi bi-shield-check"></i>
        </div>
        
        <div class="text-center mt-3">
            <a href="login.php" class="back-link">
                <i class="bi bi-arrow-left me-1"></i> Back to User Login
            </a>
        </div>
    </div>
</body>
</html>