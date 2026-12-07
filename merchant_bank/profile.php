<?php
// Start session and check login
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
// Include the centralized language configuration
require_once 'language.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'user_store.php';

// Start session for storing messages
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load user data from the database.
function loadUserData() {
    $data = loadAllUsersFromDatabase();
    if (isset($data[$_SESSION['user_id']])) {
        return $data[$_SESSION['user_id']];
    }
    // Default data if file doesn't exist or user not found
    return [
        'first_name' => 'Michael',
        'last_name' => 'Doe',
        'email' => 'michael.doe@merchantbank.com',
        'phone' => '+1 (765) 555-0123',
        'address' => '1 New York, NY 10017',
        'city' => 'New York',
        'state' => 'NY',
        'zip' => '10017',
        'country' => 'United States',
        'dob' => '1985-06-15',
        'occupation' => 'IMF Project Manager',
        'employee_id' => 'IMF-2026-0042',
        'account_type' => 'Premium Checking',
        'account_number' => '**** 8842',
        'profile_picture' => 'default-avatar.png',
        'joined_date' => '2024-01-15'
    ];
}

// Save the updated user record to the database.
function saveUserData($user_data) {
    $all_data = loadAllUsersFromDatabase();
    $all_data[$_SESSION['user_id']] = $user_data;
    saveAllUsersToDatabase($all_data);
}

// Load user data
$user_data = loadUserData();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile' || $action === 'update_picture') {
        $_SESSION['success_message'] = "Profile updates are managed by the bank administration team.";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }

    if ($action === 'update_profile') {
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $state = trim($_POST['state'] ?? '');
        $zip = trim($_POST['zip'] ?? '');
        $country = trim($_POST['country'] ?? '');
        $dob = trim($_POST['dob'] ?? '');
        $occupation = trim($_POST['occupation'] ?? '');
        
        $errors = array();
        
        if (empty($first_name)) {
            $errors[] = "First name is required.";
        } elseif (strlen($first_name) < 2) {
            $errors[] = "First name must be at least 2 characters.";
        }
        if (empty($last_name)) {
            $errors[] = "Last name is required.";
        } elseif (strlen($last_name) < 2) {
            $errors[] = "Last name must be at least 2 characters.";
        }
        if (empty($email)) {
            $errors[] = "Email address is required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Please enter a valid email address.";
        }
        if (!empty($phone) && !preg_match("/^[0-9\+\-\(\)\s]{10,20}$/", $phone)) {
            $errors[] = "Please enter a valid phone number.";
        }
        if (!empty($zip) && !preg_match("/^[0-9]{5}(-[0-9]{4})?$/", $zip)) {
            $errors[] = "Please enter a valid ZIP code (5 digits or 5+4 format).";
        }
        if (!empty($dob)) {
            $dob_date = DateTime::createFromFormat('Y-m-d', $dob);
            if (!$dob_date || $dob_date->format('Y-m-d') !== $dob) {
                $errors[] = "Please enter a valid date of birth.";
            } else {
                $age = date_diff($dob_date, new DateTime())->y;
                if ($age < 18) {
                    $errors[] = "You must be at least 18 years old.";
                } elseif ($age > 120) {
                    $errors[] = "Please enter a valid date of birth.";
                }
            }
        }
        
        if (empty($errors)) {
            // Update user data
            $user_data['first_name'] = $first_name;
            $user_data['last_name'] = $last_name;
            $user_data['email'] = $email;
            $user_data['phone'] = $phone;
            $user_data['address'] = $address;
            $user_data['city'] = $city;
            $user_data['state'] = $state;
            $user_data['zip'] = $zip;
            $user_data['country'] = $country;
            $user_data['dob'] = $dob;
            $user_data['occupation'] = $occupation;
            
            // Save to file
            saveUserData($user_data);
            
            // Update session
            $_SESSION['user_name'] = $first_name . ' ' . $last_name;
            
            $success_message = "✅ Profile updated successfully!";
            $_SESSION['success_message'] = $success_message;
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        } else {
            $_SESSION['error_messages'] = $errors;
            $_SESSION['form_data'] = $_POST;
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        }
    } elseif ($action === 'update_picture') {
        if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['profile_picture'];
            $file_name = $file['name'];
            $file_tmp = $file['tmp_name'];
            $file_size = $file['size'];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            
            $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $max_size = 5 * 1024 * 1024;
            
            if (!in_array($file_ext, $allowed_exts)) {
                $errors[] = "Only JPG, PNG, GIF, and WEBP files are allowed.";
            } elseif ($file_size > $max_size) {
                $errors[] = "File size must be less than 5MB.";
            } else {
                // Create uploads directory if it doesn't exist
                $upload_dir = 'uploads/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $new_filename = 'profile-' . time() . '.' . $file_ext;
                $upload_path = $upload_dir . $new_filename;
                
                if (move_uploaded_file($file_tmp, $upload_path)) {
                    // Delete old profile picture if it exists and is not default
                    $old_pic = $user_data['profile_picture'] ?? 'default-avatar.png';
                    if ($old_pic !== 'default-avatar.png' && file_exists($upload_dir . $old_pic)) {
                        unlink($upload_dir . $old_pic);
                    }
                    
                    $user_data['profile_picture'] = $new_filename;
                    saveUserData($user_data);
                    
                    $success_message = "✅ Profile picture updated successfully!";
                    $_SESSION['success_message'] = $success_message;
                } else {
                    $errors[] = "Failed to upload image. Please try again.";
                }
            }
        } else {
            $errors[] = "Please select a file to upload.";
        }
        
        if (!empty($errors)) {
            $_SESSION['error_messages'] = $errors;
        }
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    } elseif ($action === 'change_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        $errors = array();
        $stored_password = $user_data['password'] ?? '';

        if ($stored_password !== '') {
            if (empty($current_password)) {
                $errors[] = "Current password is required.";
            } elseif (strlen($current_password) < 6) {
                $errors[] = "Current password must be at least 6 characters.";
            } elseif ($current_password !== $stored_password) {
                $errors[] = "Current password is incorrect.";
            }
        }

        if (empty($new_password)) {
            $errors[] = "New password is required.";
        } elseif (strlen($new_password) < 8) {
            $errors[] = "New password must be at least 8 characters.";
        } elseif (!preg_match("/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$/", $new_password)) {
            $errors[] = "New password must contain at least one uppercase letter, one lowercase letter, and one number.";
        }
        if ($new_password !== $confirm_password) {
            $errors[] = "Passwords do not match.";
        }

        if (empty($errors)) {
            $user_data['password'] = $new_password;
            saveUserData($user_data);

            $success_message = "✅ Password changed successfully!";
            $_SESSION['success_message'] = $success_message;
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        } else {
            $_SESSION['error_messages'] = $errors;
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        }
    }
}

if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}

if (isset($_SESSION['error_messages'])) {
    $error_messages = $_SESSION['error_messages'];
    unset($_SESSION['error_messages']);
}

$form_data = $_SESSION['form_data'] ?? [];
unset($_SESSION['form_data']);

// ===== DARK MODE - SESSION BASED (RELIABLE) =====
if (!isset($_SESSION['dark_mode'])) {
    if (isset($_COOKIE['wgDark']) && $_COOKIE['wgDark'] === 'true') {
        $_SESSION['dark_mode'] = true;
    } else {
        $_SESSION['dark_mode'] = false;
    }
}
$dark_mode_class = $_SESSION['dark_mode'] ? 'dark-mode' : '';
// ===== END DARK MODE PHP CHECK =====

// Define toggle label for dark mode
$toggle_label = $_SESSION['dark_mode'] ? 'Dark' : 'Light';

// Helper function for translations with fallback
function t($key, $default = '') {
    global $t;
    return $t[$key] ?? $default;
}
?>
<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>" class="<?php echo $dark_mode_class; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Merchant Bank · <?php echo t('profile_title', 'Profile'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="footer-responsive.css">
    <link rel="stylesheet" href="topbar-responsive.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&display=swap" rel="stylesheet">
    
    <style>
        * { font-family: 'Inter', sans-serif; }
        body { background: #f0f4fa; min-height: 100vh; display: flex; flex-direction: column; transition: background 0.5s ease, color 0.5s ease; }
        
        /* TOP BAR */
        .top-bar .un-association {
            font-weight: 700;
            letter-spacing: 0.3px;
            color: #ffffff;
        }
        .top-bar .sdg-badge {
            background: #ffc107;
            color: #212529;
            padding: 0.2rem 0.6rem;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
        }
        body.dark-mode .top-bar .sdg-badge {
            background: #ffd43b;
            color: #121826;
        }
        .top-bar .motto-text-top {
            font-weight: 700;
            font-size: 1rem;
            color: #c9a84c;
            display: inline-block;
            letter-spacing: 0.5px;
        }
        .top-bar .support-phone {
            font-weight: 600;
            color: #ffffff;
        }
        .top-bar .support-email {
            color: rgba(255,255,255,0.8);
        }
        .top-bar .divider {
            color: rgba(255,255,255,0.4);
        }
        @media (min-width: 992px) {
            .top-bar .container > .d-flex { flex-wrap: nowrap !important; }
            .top-bar .container > .d-flex > div { flex-wrap: nowrap !important; }
        }
        
        .bg-un-deep { background-color: #0a2f5a; }
        .bg-un-blue { background-color: #1a5c9e; }
        .bg-un-sky { background-color: #e2edf7; }
        .bg-un-light { background-color: #f7faff; }
        .text-un-gold { color: #c9a84c; }
        .border-un-gold { border-color: #c9a84c; }
        .btn-un-primary { background: #1a5c9e; border: none; color: #fff; transition: all 0.3s ease; }
        .btn-un-primary:hover { background: #0f4a7a; transform: translateY(-2px); box-shadow: 0 8px 20px rgba(26,92,158,0.3); color: #fff; }
        .btn-un-outline { background: transparent; border: 2px solid #1a5c9e; color: #1a5c9e; transition: all 0.3s ease; }
        .btn-un-outline:hover { background: #1a5c9e; color: #fff; transform: translateY(-2px); }
        .btn-un-gold { background: #c9a84c; border: none; color: #0a2f5a; font-weight: 600; transition: all 0.3s ease; }
        .btn-un-gold:hover { background: #b3923a; transform: translateY(-2px); box-shadow: 0 8px 20px rgba(201,168,76,0.3); color: #0a2f5a; }
        .card-shadow { box-shadow: 0 10px 30px rgba(10, 47, 90, 0.08); border: none; border-radius: 24px; transition: transform 0.4s cubic-bezier(0.34, 1.56, 0.64, 1), background 0.5s ease; }
        .card-shadow:hover { transform: translateY(-4px); box-shadow: 0 20px 40px rgba(10, 47, 90, 0.12); }
        .un-emblem-sm { width: 36px; height: 36px; background: #1a5c9e; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-size: 18px; font-weight: 700; border: 2px solid #c9a84c; }
        .navbar-brand img { height: 44px; filter: drop-shadow(0 2px 4px rgba(0,0,0,0.1)); }
        .navbar-brand .bank-match { font-size: 1.5rem !important; font-weight: 700 !important; color: #c9a84c !important; background: transparent !important; -webkit-text-fill-color: #c9a84c !important; letter-spacing: 0; margin-left: 0; padding: 0; line-height: 1.2; }
        .language-selector select {
            border-radius: 40px; background: white; padding: 0.4rem 2.2rem 0.4rem 1.2rem;
            border: 1px solid #ced4da; font-weight: 500; color: #1a3b5e;
            appearance: none; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%231a5c9e' class='bi bi-chevron-down' viewBox='0 0 16 16'%3E%3Cpath fill-rule='evenodd' d='M1.646 4.646a.5.5 0 0 1 .708 0L8 10.293l5.646-5.647a.5.5 0 0 1 .708.708l-6 6a.5.5 0 0 1-.708 0l-6-6a.5.5 0 0 1 0-.708z'/%3E%3C/svg%3E");
            background-repeat: no-repeat; background-position: right 1rem center; background-size: 14px;
            transition: all 0.3s ease;
        }
        .language-selector select:focus { border-color: #c9a84c; box-shadow: 0 0 0 4px rgba(201,168,76,0.25); outline: none; }
        body.dark-mode .language-selector select { background-color: #2a3448; color: #e0e4ed; border-color: #4a5a7a; }
        body.dark-mode .language-selector select:focus { border-color: #c9a84c; box-shadow: 0 0 0 4px rgba(201,168,76,0.25); }
        .support-number { font-weight: 600; color: #1a5c9e; }
        .footer-un { border-top: 3px solid #c9a84c; background: #f0f4fa; }
        body.dark-mode .footer-un { background: #121826; }
        
        @keyframes fadeSlideUp { 0% { opacity: 0; transform: translateY(30px); } 100% { opacity: 1; transform: translateY(0); } }
        .animate-on-load { animation: fadeSlideUp 0.8s ease forwards; opacity: 0; }
        .animate-on-load-delay-1 { animation-delay: 0.1s; }
        .animate-on-load-delay-2 { animation-delay: 0.2s; }
        .animate-on-load-delay-3 { animation-delay: 0.3s; }
        .animate-on-load-delay-4 { animation-delay: 0.4s; }
        @keyframes float { 0%, 100% { transform: translateY(0px); } 50% { transform: translateY(-8px); } }
        .floating-badge { animation: float 3s ease-in-out infinite; }
        @keyframes shimmer { 0% { background-position: -200% center; } 100% { background-position: 200% center; } }
        .motto-text {
            font-weight: 800; font-size: 1.2rem;
            background: linear-gradient(90deg, #c9a84c, #f5d77b, #c9a84c);
            background-size: 200% auto;
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
            animation: shimmer 4s linear infinite;
            display: inline-block; letter-spacing: 0.5px;
        }

        .subtitle-text {
            color: #1a5c9e !important;
            font-weight: 500;
            font-size: 1.05rem;
        }
        body.dark-mode .subtitle-text {
            color: #7eb8e6 !important;
        }

        .profile-picture-container {
            position: relative;
            width: 150px;
            height: 150px;
            margin: 0 auto;
        }
        .profile-picture {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #c9a84c;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }
        .profile-picture:hover {
            transform: scale(1.02);
            box-shadow: 0 8px 30px rgba(201,168,76,0.3);
        }
        .profile-picture-upload {
            position: absolute;
            bottom: 5px;
            right: 5px;
            background: #1a5c9e;
            color: white;
            border: none;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }
        .profile-picture-upload:hover {
            background: #0f4a7a;
            transform: scale(1.1);
        }
        .profile-picture-upload input {
            position: absolute;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }
        .profile-details-panel {
            background: rgba(255, 255, 255, 0.55);
            border-color: rgba(10, 47, 90, 0.12);
        }
        body.dark-mode .profile-details-panel {
            background: rgba(30, 38, 56, 0.6);
            border-color: rgba(255, 255, 255, 0.12);
        }
        body.dark-mode .profile-picture {
            border-color: #c9a84c;
        }
        body.dark-mode .profile-picture-upload {
            background: #c9a84c;
            color: #121826;
        }
        body.dark-mode .profile-picture-upload:hover {
            background: #b3923a;
        }

        /* Dark mode */
        body.dark-mode { background: #121826; color: #e0e4ed; }
        body.dark-mode .bg-un-light { background: #1e2638; }
        body.dark-mode .card-shadow { background: #1e2638; color: #e0e4ed; box-shadow: 0 10px 30px rgba(0,0,0,0.4); }
        body.dark-mode .card-shadow:hover { box-shadow: 0 20px 40px rgba(0,0,0,0.6); }
        body.dark-mode .btn-un-outline { border-color: #c9a84c; color: #c9a84c; }
        body.dark-mode .btn-un-outline:hover { background: #c9a84c; color: #121826; }
        body.dark-mode .support-number { color: #c9a84c; }
        body.dark-mode .text-muted { color: #a8b2c9 !important; }
        body.dark-mode .form-control { background-color: #2a3448; color: #e0e4ed; border-color: #4a5a7a; }
        body.dark-mode .form-control:focus { background-color: #2a3448; color: #e0e4ed; border-color: #c9a84c; box-shadow: 0 0 0 3px rgba(201,168,76,0.1); }
        body.dark-mode .form-control::placeholder { color: #8a9bb5; }
        body.dark-mode .form-select { background-color: #2a3448; color: #e0e4ed; border-color: #4a5a7a; }
        body.dark-mode .form-select:focus { border-color: #c9a84c; box-shadow: 0 0 0 3px rgba(201,168,76,0.1); }
        body.dark-mode .nav-tabs .nav-link { color: #a8b2c9; }
        body.dark-mode .nav-tabs .nav-link.active { color: #e0e4ed; background-color: #2a3448; border-color: #4a5a7a #4a5a7a #2a3448; }
        body.dark-mode .nav-tabs .nav-link:hover { border-color: #4a5a7a; }
        
        /* LOGOUT BUTTON - Danger background, white text, white icon */
        .btn-logout {
            background: #dc3545 !important;
            color: #ffffff !important;
            border: none !important;
            padding: 0.35rem 1rem !important;
            border-radius: 20px !important;
            font-weight: 600 !important;
            font-size: 0.85rem !important;
            transition: all 0.3s ease !important;
        }
        .btn-logout:hover {
            background: #c82333 !important;
            color: #ffffff !important;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(220, 53, 69, 0.4);
        }
        .btn-logout i {
            color: #ffffff !important;
        }
        body.dark-mode .btn-logout {
            background: #dc3545 !important;
            color: #ffffff !important;
        }
        body.dark-mode .btn-logout:hover {
            background: #c82333 !important;
            color: #ffffff !important;
        }
        
        .toggle-switch { position: relative; width: 52px; height: 28px; background: #ced4da; border-radius: 30px; cursor: pointer; transition: background 0.4s ease; flex-shrink: 0; }
        .toggle-switch .slider { position: absolute; top: 3px; left: 3px; width: 22px; height: 22px; background: white; border-radius: 50%; transition: transform 0.4s cubic-bezier(0.34, 1.56, 0.64, 1), background 0.3s; box-shadow: 0 2px 4px rgba(0,0,0,0.2); }
        body.dark-mode .toggle-switch { background: #4a5a7a; }
        body.dark-mode .toggle-switch .slider { transform: translateX(24px); background: #c9a84c; }
        .toggle-label { font-size: 0.85rem; font-weight: 500; margin-right: 8px; transition: color 0.3s; }
        
        @media (max-width: 768px) {
            .profile-picture-container {
                width: 120px;
                height: 120px;
            }
            .profile-picture-upload {
                width: 35px;
                height: 35px;
                font-size: 0.9rem;
            }
        }
        @media (max-width: 576px) { 
            .navbar-brand .bank-match { font-size: 1.2rem !important; }
            .profile-picture-container {
                width: 100px;
                height: 100px;
            }
            .profile-picture-upload {
                width: 30px;
                height: 30px;
                font-size: 0.8rem;
            }
            .btn-logout { font-size: 0.7rem !important; padding: 0.2rem 0.6rem !important; }
        }
    </style>
</head>
<body>

    <!-- TOP BAR -->
    <div class="bg-un-deep py-2 text-white top-bar" style="border-bottom: 2px solid #c9a84c;">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="un-emblem-sm floating-badge">🌍</span>
                    <span class="un-association" data-i18n="un_association"><?php echo t('un_association', 'IMF · International Monetary Fund'); ?></span>
                    <span class="sdg-badge" data-i18n="sdg_partner"><?php echo t('sdg_partner', 'IMF Partner'); ?></span>
                    <span class="motto-text-top" data-i18n="banking_motto">✦ <?php echo t('banking_motto', 'Your future, our priority'); ?> ✦</span>
                </div>
            </div>
        </div>
    </div>

    <!-- NAVIGATION -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-un-blue py-2">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="index.php">
                <img src="merchant-bank-logo.svg?v=12" alt="Merchant Bank" width="44" height="44">
                <span class="fs-4 fw-bold ms-2">Merchant</span>
                <span class="bank-match ms-1">Bank</span>
            </a>
            <div class="d-flex align-items-center gap-2 ms-auto me-2">
                <span class="toggle-label text-white-50 d-none d-sm-inline" id="toggleLabel"><?php echo $toggle_label; ?></span>
                <div class="toggle-switch" id="darkModeToggle" role="button" aria-label="Toggle dark mode">
                    <span class="slider"></span>
                </div>
            </div>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-2">
                    <li class="nav-item"><a class="nav-link" href="index.php"><i class="bi bi-house-door-fill me-1"></i> <?php echo t('nav_dashboard', 'Dashboard'); ?></a></li>
                    <li class="nav-item"><a class="nav-link" href="transfer.php"><i class="bi bi-arrow-left-right me-1"></i> <?php echo t('nav_transfers', 'Transfers'); ?></a></li>
                    <li class="nav-item"><a class="nav-link" href="deposit.php"><i class="bi bi-cash-stack me-1"></i> <?php echo t('nav_deposit', 'Deposit'); ?></a></li>
                    <li class="nav-item"><a class="nav-link" href="history.php"><i class="bi bi-clock-history me-1"></i> <?php echo t('nav_history', 'History'); ?></a></li>
                    <li class="nav-item"><a class="nav-link active" href="profile.php"><i class="bi bi-person-circle me-1"></i> <?php echo t('nav_profile', 'Profile'); ?></a></li>
                    <li class="nav-item">
                        <a class="btn btn-logout" href="logout.php">
                            <i class="bi bi-box-arrow-right me-1"></i> <?php echo t('nav_logout', 'Logout'); ?>
                        </a>
                    </li>
                    <li class="nav-item language-selector ms-2">
                        <select id="languageSelect" class="form-select-sm" aria-label="Language translator">
                            <?php echo getLanguageOptions($current_lang, $available_languages); ?>
                        </select>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- MAIN CONTENT -->
    <main class="container my-4 flex-grow-1">
        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success alert-dismissible fade show animate-on-load" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i> <?php echo $success_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error_messages)): ?>
            <div class="alert alert-danger alert-dismissible fade show animate-on-load" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <strong>Please fix the following errors:</strong>
                <ul class="mb-0 mt-2">
                    <?php foreach ($error_messages as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Page Header -->
        <div class="row mb-4 animate-on-load">
            <div class="col-12">
                <h4 class="fw-bold"><i class="bi bi-person-circle text-un-gold me-2"></i> <span data-i18n="profile_title"><?php echo t('profile_title', 'Profile'); ?></span></h4>
                <p class="subtitle-text" data-i18n="profile_subtitle"><?php echo t('profile_subtitle', 'Manage your personal information and preferences'); ?></p>
            </div>
        </div>

        <div class="row g-4">
            <!-- Profile Picture & Quick Info -->
            <div class="col-lg-3 animate-on-load animate-on-load-delay-1">
                <div class="card card-shadow p-4 text-center">
                    <div class="profile-picture-container">
                        <?php 
                        $profile_pic = $user_data['profile_picture'] ?? 'default-avatar.png';
                        if ($profile_pic && file_exists('uploads/' . $profile_pic) && $profile_pic !== 'default-avatar.png') {
                            echo '<img src="uploads/' . $profile_pic . '" alt="Profile Picture" class="profile-picture">';
                        } else {
                            echo '<img src="https://ui-avatars.com/api/?name=' . urlencode(($user_data['first_name'] ?? 'User') . '+' . ($user_data['last_name'] ?? '')) . '&size=150&background=1a5c9e&color=ffffff&bold=true" alt="Profile Picture" class="profile-picture">';
                        }
                        ?>
                    </div>
                    
                    <h5 class="mt-3 mb-0"><?php echo ($user_data['first_name'] ?? '') . ' ' . ($user_data['last_name'] ?? ''); ?></h5>
                    <p class="text-muted small"><?php echo $user_data['occupation'] ?? 'N/A'; ?></p>
                    <hr>
                    <div class="text-start">
                        <div class="d-flex justify-content-between py-1">
                            <span class="text-muted small" data-i18n="employee_id"><?php echo t('employee_id', 'Employee ID'); ?></span>
                            <span class="fw-semibold"><?php echo $user_data['employee_id'] ?? 'N/A'; ?></span>
                        </div>
                        <div class="d-flex justify-content-between py-1">
                            <span class="text-muted small" data-i18n="account_type_profile"><?php echo t('account_type_profile', 'Account Type'); ?></span>
                            <span class="fw-semibold"><?php echo $user_data['account_type'] ?? 'Standard'; ?></span>
                        </div>
                        <div class="d-flex justify-content-between py-1">
                            <span class="text-muted small" data-i18n="account_number_profile"><?php echo t('account_number_profile', 'Account Number'); ?></span>
                            <span class="fw-semibold"><?php echo $user_data['account_number'] ?? '**** 0000'; ?></span>
                        </div>
                        <div class="d-flex justify-content-between py-1">
                            <span class="text-muted small" data-i18n="joined"><?php echo t('joined', 'Joined'); ?></span>
                            <span class="fw-semibold"><?php echo isset($user_data['joined_date']) ? date('M d, Y', strtotime($user_data['joined_date'])) : 'N/A'; ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Profile Edit Form -->
            <div class="col-lg-9 animate-on-load animate-on-load-delay-2">
                <div class="card card-shadow p-4">
                    <ul class="nav nav-tabs mb-4" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#profileTab" type="button" role="tab">
                                <i class="bi bi-person me-1"></i> <span data-i18n="profile_title"><?php echo t('profile_title', 'Profile'); ?></span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#preferencesTab" type="button" role="tab">
                                <i class="bi bi-gear me-1"></i> <span data-i18n="preferences"><?php echo t('preferences', 'Preferences'); ?></span>
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <!-- Profile Tab -->
                        <div class="tab-pane fade show active" id="profileTab" role="tabpanel">
                            <div class="border rounded-4 p-4 profile-details-panel">
                                <div class="alert alert-info mb-3" role="alert">
                                    <i class="bi bi-info-circle me-2"></i> Profile details and profile picture are managed by the bank administration team.
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <strong>First Name:</strong><br>
                                        <span class="text-muted"><?php echo htmlspecialchars($user_data['first_name'] ?? 'N/A'); ?></span>
                                    </div>
                                    <div class="col-md-6">
                                        <strong>Last Name:</strong><br>
                                        <span class="text-muted"><?php echo htmlspecialchars($user_data['last_name'] ?? 'N/A'); ?></span>
                                    </div>
                                    <div class="col-md-6">
                                        <strong>Email:</strong><br>
                                        <span class="text-muted"><?php echo htmlspecialchars($user_data['email'] ?? 'N/A'); ?></span>
                                    </div>
                                    <div class="col-md-6">
                                        <strong>Phone:</strong><br>
                                        <span class="text-muted"><?php echo htmlspecialchars($user_data['phone'] ?? 'N/A'); ?></span>
                                    </div>
                                    <div class="col-12">
                                        <strong>Address:</strong><br>
                                        <span class="text-muted"><?php echo htmlspecialchars(($user_data['address'] ?? '') . (!empty($user_data['city'] ?? '') ? ', ' . $user_data['city'] : '') . (!empty($user_data['state'] ?? '') ? ', ' . $user_data['state'] : '') . (!empty($user_data['zip'] ?? '') ? ' ' . $user_data['zip'] : '')); ?></span>
                                    </div>
                                    <div class="col-md-6">
                                        <strong>Country:</strong><br>
                                        <span class="text-muted"><?php echo htmlspecialchars($user_data['country'] ?? 'N/A'); ?></span>
                                    </div>
                                    <div class="col-md-6">
                                        <strong>Occupation:</strong><br>
                                        <span class="text-muted"><?php echo htmlspecialchars($user_data['occupation'] ?? 'N/A'); ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Preferences Tab -->
                        <div class="tab-pane fade" id="preferencesTab" role="tabpanel">
                            <h6 class="fw-bold mb-3" data-i18n="preferences"><i class="bi bi-gear text-un-gold me-2"></i> <?php echo t('preferences', 'Preferences'); ?></h6>
                            <div class="row g-4">
                                <div class="col-12">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="emailNotifications" checked>
                                        <label class="form-check-label fw-semibold" for="emailNotifications" data-i18n="email_notifications"><?php echo t('email_notifications', 'Email Notifications'); ?></label>
                                        <p class="text-muted small">Receive email updates about your account activity</p>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="smsAlerts">
                                        <label class="form-check-label fw-semibold" for="smsAlerts" data-i18n="sms_alerts"><?php echo t('sms_alerts', 'SMS Alerts'); ?></label>
                                        <p class="text-muted small">Receive SMS alerts for transactions and security events</p>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="unNewsletter" checked>
                                        <label class="form-check-label fw-semibold" for="unNewsletter" data-i18n="un_newsletter"><?php echo t('un_newsletter', 'IMF Newsletter'); ?></label>
                                        <p class="text-muted small">Receive updates on IMF projects and initiatives</p>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="darkModePreference">
                                        <label class="form-check-label fw-semibold" for="darkModePreference" data-i18n="default_dark_mode"><?php echo t('default_dark_mode', 'Default Dark Mode'); ?></label>
                                        <p class="text-muted small">Remember dark mode preference for future sessions</p>
                                    </div>
                                </div>
                                <div class="col-12 mt-3">
                                    <button class="btn btn-un-primary px-4" data-i18n="save_preferences"><i class="bi bi-save me-2"></i> <?php echo t('save_preferences', 'Save Preferences'); ?></button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- FOOTER -->
    <footer class="footer-un py-3 mt-4">
        <div class="container d-flex flex-wrap justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-2">
                <span class="un-emblem-sm">🌍</span>
                <span class="fw-bold text-un-deep" data-i18n="footer_bank"><?php echo t('footer_bank', 'Merchant Bank · IMF affiliated'); ?></span>
                <span class="badge bg-un-gold text-dark" data-i18n="established"><?php echo t('established', 'Est. 2026'); ?></span>
                <span class="motto-text ms-2 d-none d-md-inline" data-i18n="footer_motto"><?php echo t('footer_motto', '✦ Your future, our priority ✦'); ?></span>
            </div>
            <div class="text-muted small">
                <i class="bi bi-telephone-fill me-1"></i> <?php echo t('support_phone', '+1 (202) 555-0147'); ?>
                <span class="mx-2">|</span> 
                <i class="bi bi-envelope-fill me-1"></i> <?php echo t('support_email', 'merchantbankonline@aol.com'); ?>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function() {
            const langSelect = document.getElementById('languageSelect');
            if (langSelect) {
                langSelect.addEventListener('change', function(e) {
                    const url = new URL(window.location.href);
                    url.searchParams.set('lang', e.target.value);
                    window.location.href = url.toString();
                });
            }
            
            const toggle = document.getElementById('darkModeToggle');
            const toggleLabel = document.getElementById('toggleLabel');
            
            function setDarkMode(isDark) {
                document.body.classList.toggle('dark-mode', isDark);
                toggleLabel.textContent = isDark ? 'Dark' : 'Light';
                const expires = new Date();
                expires.setFullYear(expires.getFullYear() + 1);
                document.cookie = 'wgDark=' + (isDark ? 'true' : 'false') + '; expires=' + expires.toUTCString() + '; path=/';
                localStorage.setItem('wgDark', isDark ? 'true' : 'false');
                if (isDark !== window._darkModeInitialized) {
                    location.reload();
                }
            }
            
            let isDark = false;
            const cookies = document.cookie.split(';');
            for (let i = 0; i < cookies.length; i++) {
                const cookie = cookies[i].trim();
                if (cookie.indexOf('wgDark=') === 0) {
                    isDark = cookie.substring(7) === 'true';
                    break;
                }
            }
            if (!cookies.some(c => c.trim().indexOf('wgDark=') === 0)) {
                isDark = localStorage.getItem('wgDark') === 'true';
            }
            
            if (isDark) {
                document.documentElement.classList.add('dark-mode');
                document.body.classList.add('dark-mode');
                toggleLabel.textContent = 'Dark';
            }
            
            window._darkModeInitialized = isDark;
            
            toggle.addEventListener('click', function() {
                setDarkMode(!document.body.classList.contains('dark-mode'));
            });

            setTimeout(function() {
                const alerts = document.querySelectorAll('.alert');
                alerts.forEach(function(alert) {
                    const bsAlert = new bootstrap.Alert(alert);
                    setTimeout(function() {
                        bsAlert.close();
                    }, 5000);
                });
            }, 1000);
        })();
    </script>
</body>
</html>