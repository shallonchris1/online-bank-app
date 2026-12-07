<?php
session_start();

require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'user_store.php';
$users = loadAllUsersFromDatabase();

$error = '';

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    
    if (empty($username) || empty($password)) {
        $error = "Please enter both username and password.";
    } else {
        // Check if user exists in the data
        $user_found = false;
        $authenticated_user = null;
        foreach ($users as $id => $user) {
            if (!is_array($user)) {
                continue;
            }
            $user_name = trim((string) ($user['username'] ?? ''));
            $user_email = trim((string) ($user['email'] ?? ''));
            $is_matching_user = ($user_name !== '' && strcasecmp($user_name, $username) === 0)
                || ($user_email !== '' && strcasecmp($user_email, $username) === 0);

            if ($is_matching_user) {
                $user_found = true;
                $stored_password = (string) ($user['password'] ?? '');
                if ($stored_password === '') {
                    continue;
                }

                $password_info = password_get_info($stored_password);
                $password_matches = $password_info['algo'] !== null
                    ? password_verify($password, $stored_password)
                    : hash_equals($stored_password, $password);

                if ($password_matches) {
                    $authenticated_user = [$id, $user];
                    break;
                }
            }
        }

        if ($authenticated_user !== null) {
            [$id, $user] = $authenticated_user;
            session_regenerate_id(true);
            $_SESSION['user_id'] = $id;
            $_SESSION['user_name'] = trim((string) ($user['first_name'] ?? '') . ' ' . (string) ($user['last_name'] ?? ''));
            $_SESSION['user_email'] = (string) ($user['email'] ?? '');
            $_SESSION['user_username'] = (string) ($user['username'] ?? $user['email'] ?? '');
            $_SESSION['transfer_first_success_used'] = false;
            $_SESSION['transfer_success_count'] = 0;

            header("Location: index.php");
            exit();
        }

        if ($user_found) {
            $error = "Invalid username/email or password. Please try again.";
        } else {
            $error = "User not found. Please check your credentials.";
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Merchant Bank · Login</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        body {
            background-color: #10283e;
            background-image:
                linear-gradient(90deg, rgba(5, 20, 36, 0.94) 0%, rgba(7, 28, 48, 0.83) 44%, rgba(8, 31, 51, 0.42) 100%),
                linear-gradient(0deg, rgba(5, 19, 33, 0.82) 0%, transparent 46%),
                url("https://images.unsplash.com/photo-1511818966892-d7d671e672a2?auto=format&fit=crop&w=2400&q=85");
            background-position: center, center, center 48%;
            background-size: cover;
            background-attachment: fixed;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            margin: 0;
        }
        .login-card {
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
        .login-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 40px 100px rgba(0,0,0,0.6);
        }
        .login-card .logo {
            text-align: center;
            margin-bottom: 2rem;
        }
        .login-card .logo .logo-icon {
            width: 80px;
            height: 80px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 0.75rem;
        }
        .login-card .logo .logo-icon img { display: block; width: 100%; height: 100%; }
        .login-card .logo h2 {
            color: #ffffff;
            font-weight: 800;
            font-size: 1.8rem;
            letter-spacing: -0.5px;
            margin-bottom: 2px;
        }
        .login-card .logo h2 .bank-match {
            color: #c9a84c;
        }
        .login-card .logo .subtitle {
            color: rgba(255,255,255,0.6);
            font-weight: 500;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
        }
        .login-card .form-label {
            font-weight: 600;
            color: rgba(255,255,255,0.8);
            font-size: 0.9rem;
        }
        .login-card .form-control {
            border-radius: 14px;
            padding: 0.85rem 1.2rem;
            border: 2px solid rgba(255,255,255,0.1);
            background: rgba(255,255,255,0.06);
            color: #ffffff;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }
        .login-card .form-control:focus {
            border-color: #c9a84c;
            box-shadow: 0 0 0 4px rgba(201, 168, 76, 0.15);
            background: rgba(255,255,255,0.1);
            color: #ffffff;
        }
        .login-card .form-control::placeholder {
            color: rgba(255,255,255,0.3);
        }
        .login-card .input-group {
            position: relative;
        }
        .login-card .input-group .input-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: rgba(255,255,255,0.3);
            font-size: 1.1rem;
            z-index: 10;
        }
        .login-card .input-group .form-control {
            padding-left: 3rem;
        }
        .login-card .password-toggle {
            position: absolute;
            top: 50%;
            right: 0.75rem;
            transform: translateY(-50%);
            border: 0;
            padding: 0.35rem;
            background: transparent;
            color: rgba(255,255,255,0.55);
            line-height: 1;
            z-index: 10;
        }
        .login-card .password-toggle:hover,
        .login-card .password-toggle:focus-visible {
            color: #d8b65d;
        }
        .login-card .password-toggle:focus-visible {
            outline: 2px solid #d8b65d;
            outline-offset: 2px;
            border-radius: 4px;
        }
        .login-card .input-group .form-control.has-password-toggle {
            padding-right: 3rem;
        }
        .btn-login {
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
        .btn-login:hover {
            background: linear-gradient(135deg, #1a5c9e, #143b6e);
            color: #fff;
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(26, 92, 158, 0.4);
        }
        .btn-login:active {
            transform: scale(0.97);
        }
        .btn-login i {
            margin-right: 8px;
        }
        .login-card .alert {
            border-radius: 14px;
            border: none;
            padding: 0.85rem 1.2rem;
            background: rgba(220,53,69,0.15);
            color: #ff6b6b;
            border-left: 4px solid #dc3545;
        }
        .login-card .register-link {
            color: rgba(255,255,255,0.4);
            text-decoration: none;
            font-size: 0.85rem;
            transition: all 0.3s ease;
        }
        .login-card .register-link:hover {
            color: rgba(255,255,255,0.8);
        }
        .login-card .security-badge {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 1rem;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid rgba(255,255,255,0.05);
        }
        .login-card .security-badge span {
            color: rgba(255,255,255,0.3);
            font-size: 0.7rem;
        }
        .login-card .security-badge i {
            color: rgba(255,255,255,0.2);
        }
        @media (max-width: 576px) {
            body {
                padding: 12px;
            }
            .login-card {
                padding: 2.25rem 1.75rem;
                border-radius: 24px;
            }
            .login-card .logo .logo-icon {
                width: 74px;
                height: 74px;
            }
            .login-card .logo h2 {
                font-size: 1.65rem;
            }
            .login-card .form-control {
                padding: 0.9rem 1rem;
                padding-left: 2.8rem;
                font-size: 1rem;
            }
            .btn-login {
                padding: 0.9rem;
                font-size: 1.05rem;
            }
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="logo">
            <div class="logo-icon" role="img" aria-label="Merchant Bank logo">
                <img src="merchant-bank-logo.svg?v=12" alt="">
            </div>
            <h2>Merchant <span class="bank-match">Bank</span></h2>
            <p class="subtitle">Secure Login</p>
        </div>
        
        <?php if ($error): ?>
            <div class="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="mb-3">
                <label class="form-label fw-semibold"><i class="bi bi-person me-1"></i> Username or Email</label>
                <div class="input-group">
                    <input type="text" name="username" class="form-control" placeholder="Enter username or email" required autofocus>
                    <i class="bi bi-person input-icon"></i>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold"><i class="bi bi-lock me-1"></i> Password</label>
                <div class="input-group">
                    <input type="password" name="password" class="form-control has-password-toggle" id="loginPassword" placeholder="Enter password" required>
                    <i class="bi bi-lock input-icon"></i>
                    <button type="button" class="password-toggle" id="togglePassword" aria-label="Show password" aria-pressed="false" aria-controls="loginPassword">
                        <i class="bi bi-eye" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
            <button type="submit" class="btn-login">
                <i class="bi bi-box-arrow-in-right"></i> Sign In
            </button>
        </form>
        
        <div class="security-badge">
            <i class="bi bi-shield-check"></i>
            <span>Secure Banking · IMF Partner</span>
            <i class="bi bi-shield-check"></i>
        </div>
        
    </div>
    <script>
        const passwordInput = document.getElementById('loginPassword');
        const passwordToggle = document.getElementById('togglePassword');

        passwordToggle.addEventListener('click', function () {
            const isVisible = passwordInput.type === 'text';
            passwordInput.type = isVisible ? 'password' : 'text';
            passwordToggle.setAttribute('aria-pressed', String(!isVisible));
            passwordToggle.setAttribute('aria-label', isVisible ? 'Show password' : 'Hide password');
            passwordToggle.querySelector('i').className = isVisible ? 'bi bi-eye' : 'bi bi-eye-slash';
        });
    </script>
</body>
</html>