<?php
// Start session and check admin login
if (session_status() === PHP_SESSION_NONE) session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin_login.php");
    exit();
}

// Include the centralized language configuration
require_once 'language.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'user_store.php';
$all_users = [];

// Load all users
function loadAllUsers() {
    return loadAllUsersFromDatabase();
}

// Save all users
function saveAllUsers($users) {
    saveAllUsersToDatabase($users);
}

// Load all users
$all_users = loadAllUsers();

// Same configured reference rates used by the currency exchange page (currency units per USD).
$funding_exchange_rates = [
    'USD' => 1.0000,
    'EUR' => 0.9200,
    'GBP' => 0.7800,
    'JPY' => 149.5000,
    'CNY' => 7.2500,
    'CHF' => 0.8800,
    'CAD' => 1.3700,
    'AUD' => 1.5200,
    'NGN' => 1650.0000,
    'ZAR' => 18.5000,
    'INR' => 83.5000,
    'BRL' => 5.4000,
    'AED' => 3.6700,
    'SGD' => 1.3400,
    'NZD' => 1.6400,
    'MXN' => 17.2000,
    'SEK' => 10.5000,
    'NOK' => 10.8000,
    'DKK' => 6.8500,
    'TRY' => 32.0000,
    'SAR' => 3.7500,
    'EGP' => 48.5000,
    'KES' => 155.0000,
    'GHS' => 15.2000,
    'TZS' => 2550.0000
];
$funding_currency_names = [
    'USD' => 'US Dollar', 'EUR' => 'Euro', 'GBP' => 'British Pound',
    'JPY' => 'Japanese Yen', 'CNY' => 'Chinese Yuan', 'CHF' => 'Swiss Franc',
    'CAD' => 'Canadian Dollar', 'AUD' => 'Australian Dollar', 'NGN' => 'Nigerian Naira',
    'ZAR' => 'South African Rand', 'INR' => 'Indian Rupee', 'BRL' => 'Brazilian Real',
    'AED' => 'UAE Dirham', 'SGD' => 'Singapore Dollar', 'NZD' => 'New Zealand Dollar',
    'MXN' => 'Mexican Peso', 'SEK' => 'Swedish Krona', 'NOK' => 'Norwegian Krone',
    'DKK' => 'Danish Krone', 'TRY' => 'Turkish Lira', 'SAR' => 'Saudi Riyal',
    'EGP' => 'Egyptian Pound', 'KES' => 'Kenyan Shilling', 'GHS' => 'Ghanaian Cedi',
    'TZS' => 'Tanzanian Shilling'
];
$funding_currency_symbols = [
    'USD' => '$', 'EUR' => '€', 'GBP' => '£', 'JPY' => '¥', 'CNY' => '¥',
    'CHF' => 'Fr', 'CAD' => 'C$', 'AUD' => 'A$', 'NGN' => '₦', 'ZAR' => 'R',
    'INR' => '₹', 'BRL' => 'R$', 'AED' => 'د.إ', 'SGD' => 'S$', 'NZD' => 'NZ$',
    'MXN' => 'MX$', 'SEK' => 'kr', 'NOK' => 'kr', 'DKK' => 'kr', 'TRY' => '₺',
    'SAR' => '﷼', 'EGP' => 'E£', 'KES' => 'KSh', 'GHS' => '₵', 'TZS' => 'TSh'
];

$admin_credentials_file = 'admin_credentials.json';
$admin_credentials = [
    'username' => 'admin1',
    'password' => 'ejis112'
];

if (file_exists($admin_credentials_file)) {
    $saved_admin_credentials = json_decode(file_get_contents($admin_credentials_file), true);
    if (is_array($saved_admin_credentials)) {
        $admin_credentials['username'] = trim($saved_admin_credentials['username'] ?? $admin_credentials['username']);
        $admin_credentials['password'] = trim($saved_admin_credentials['password'] ?? $admin_credentials['password']);
    }
}

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'set_transfer_restriction') {
        $user_id = intval($_POST['user_id'] ?? 0);
        $restriction_value = $_POST['transfer_restricted'] ?? '';

        if ($user_id > 0 && isset($all_users[$user_id]) && in_array($restriction_value, ['0', '1'], true)) {
            $all_users[$user_id]['transfer_restricted'] = $restriction_value === '1';
            saveAllUsers($all_users);
            $user_name = trim(($all_users[$user_id]['first_name'] ?? '') . ' ' . ($all_users[$user_id]['last_name'] ?? ''));
            $_SESSION['success_message'] = $restriction_value === '1'
                ? "✅ Transfer access restricted for " . htmlspecialchars($user_name, ENT_QUOTES, 'UTF-8') . "."
                : "✅ Transfer access restored for " . htmlspecialchars($user_name, ENT_QUOTES, 'UTF-8') . ".";
        } else {
            $_SESSION['error_messages'] = ["Unable to update transfer access for the selected user."];
        }

        header("Location: " . $_SERVER['PHP_SELF'] . '#usersTab');
        exit();
    }

    // Create new user
    elseif ($action === 'create_user') {
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $state = trim($_POST['state'] ?? '');
        $zip = trim($_POST['zip'] ?? '');
        $country = trim($_POST['country'] ?? '');
        $dob = trim($_POST['dob'] ?? '');
        $occupation = trim($_POST['occupation'] ?? '');
        $account_type = trim($_POST['account_type'] ?? 'Standard Checking');
        $initial_balance = floatval($_POST['initial_balance'] ?? 0);
        $password = trim($_POST['password'] ?? 'password123');
        
        $errors = [];
        
        if (empty($first_name)) $errors[] = "First name is required.";
        if (empty($last_name)) $errors[] = "Last name is required.";
        if (empty($email)) $errors[] = "Email is required.";
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format.";
        if (empty($username)) $errors[] = "Username is required.";
        
        // Check if email or username already exists
        foreach ($all_users as $user) {
            if (strcasecmp(trim((string) ($user['email'] ?? '')), $email) === 0) {
                $errors[] = "Email already exists.";
                break;
            }
            if (isset($user['username']) && strcasecmp(trim((string) $user['username']), $username) === 0) {
                $errors[] = "Username already exists.";
                break;
            }
        }
        
        if (empty($errors)) {
            // Generate new user ID
            $existing_ids = array_map('intval', array_keys($all_users));
            $new_id = $existing_ids ? max($existing_ids) + 1 : 1;
            
            // Create account number
            $account_number = '**** ' . rand(1000, 9999);
            
            $all_users[$new_id] = [
                'first_name' => $first_name,
                'last_name' => $last_name,
                'email' => $email,
                'username' => $username,
                'phone' => $phone,
                'address' => $address,
                'city' => $city,
                'state' => $state,
                'zip' => $zip,
                'country' => $country,
                'dob' => $dob,
                'occupation' => $occupation,
                'employee_id' => 'IMF-' . date('Y') . '-' . str_pad($new_id, 4, '0', STR_PAD_LEFT),
                'account_type' => $account_type,
                'account_number' => $account_number,
                'profile_picture' => 'default-avatar.png',
                'bio' => 'IMF Global Partner',
                'joined_date' => date('Y-m-d'),
                'balance' => $initial_balance,
                'password' => $password
            ];
            
            saveAllUsers($all_users);
            $success_message = "✅ User created successfully! User ID: " . $new_id . " | Username: " . $username;
            $_SESSION['success_message'] = $success_message;
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        } else {
            $_SESSION['error_messages'] = $errors;
            $_SESSION['form_data'] = $_POST;
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        }
    }
    
    // Fund user account
    elseif ($action === 'fund_user') {
        $user_id = intval($_POST['user_id'] ?? 0);
        $amount_input = trim((string) ($_POST['amount'] ?? ''));
        $amount = is_numeric($amount_input) ? (float) $amount_input : 0;
        $currency = strtoupper(trim((string) ($_POST['currency'] ?? 'USD')));
        $description = trim($_POST['description'] ?? 'Admin funding');
        $currency_is_valid = isset($funding_exchange_rates[$currency]);
        $usd_amount = $currency_is_valid ? $amount / $funding_exchange_rates[$currency] : 0;

        $errors = [];

        if ($user_id <= 0) $errors[] = "Please select a user.";
        if (!$currency_is_valid) $errors[] = "Please select a valid currency.";
        if (!is_finite($amount) || $amount <= 0) $errors[] = "Amount must be greater than 0.";
        if ($currency_is_valid && is_finite($usd_amount) && $usd_amount > 1000000) {
            $errors[] = "Converted funding amount cannot exceed $1,000,000.00 USD.";
        }
        if (!isset($all_users[$user_id])) $errors[] = "User not found.";

        if (empty($errors)) {
            $usd_amount = round($usd_amount, 2);
            $all_users[$user_id]['balance'] = (float) ($all_users[$user_id]['balance'] ?? 0) + $usd_amount;
            $all_users[$user_id]['display_currency'] = $currency;
            saveAllUsers($all_users);
            $success_message = "✅ " . $funding_currency_symbols[$currency] . number_format($amount, 2) . " " . $currency
                . " (" . number_format($usd_amount, 2) . " USD) added to "
                . $all_users[$user_id]['first_name'] . " " . $all_users[$user_id]['last_name'] . "'s account.";
            $_SESSION['success_message'] = $success_message;
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        } else {
            $_SESSION['error_messages'] = $errors;
            $_SESSION['form_data'] = $_POST;
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        }
    }

    // Update the currency used to display the user's full dashboard balance.
    elseif ($action === 'update_display_currency') {
        $user_id = intval($_POST['user_id'] ?? 0);
        $currency = strtoupper(trim((string) ($_POST['currency'] ?? '')));
        $errors = [];

        if ($user_id <= 0 || !isset($all_users[$user_id])) {
            $errors[] = "Please select a valid user.";
        }
        if (!isset($funding_exchange_rates[$currency])) {
            $errors[] = "Please select a valid currency.";
        }

        if (empty($errors)) {
            $all_users[$user_id]['display_currency'] = $currency;
            saveAllUsers($all_users);
            $_SESSION['success_message'] = "✅ Dashboard balance currency updated to "
                . $funding_currency_names[$currency] . " (" . $currency . ") for "
                . $all_users[$user_id]['first_name'] . " " . $all_users[$user_id]['last_name'] . ".";
            header("Location: " . $_SERVER['PHP_SELF'] . '#fundTab');
            exit();
        }

        $_SESSION['error_messages'] = $errors;
        $_SESSION['form_data'] = $_POST;
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
    
    // Update user profile
    elseif ($action === 'update_user') {
        $user_id = intval($_POST['user_id'] ?? 0);
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $state = trim($_POST['state'] ?? '');
        $zip = trim($_POST['zip'] ?? '');
        $country = trim($_POST['country'] ?? '');
        $dob = trim($_POST['dob'] ?? '');
        $occupation = trim($_POST['occupation'] ?? '');
        $account_type = trim($_POST['account_type'] ?? 'Standard Checking');
        $balance = floatval($_POST['balance'] ?? 0);
        $password = trim($_POST['password'] ?? '');
        
        $errors = [];

        if (isset($_FILES['profile_picture']) && is_array($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES['profile_picture'];
            if ($file['error'] === UPLOAD_ERR_OK) {
                $file_name = $file['name'];
                $file_tmp = $file['tmp_name'];
                $file_size = intval($file['size'] ?? 0);
                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                $max_size = 5 * 1024 * 1024;

                if (!in_array($file_ext, $allowed_exts)) {
                    $errors[] = "Only JPG, PNG, GIF, and WEBP files are allowed for the profile picture.";
                } elseif ($file_size > $max_size) {
                    $errors[] = "Profile picture must be smaller than 5MB.";
                } else {
                    $upload_dir = 'uploads/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }

                    $new_filename = 'profile-' . time() . '-' . bin2hex(random_bytes(4)) . '.' . $file_ext;
                    $upload_path = $upload_dir . $new_filename;

                    if (move_uploaded_file($file_tmp, $upload_path)) {
                        $old_pic = $all_users[$user_id]['profile_picture'] ?? 'default-avatar.png';
                        if ($old_pic !== 'default-avatar.png' && $old_pic && file_exists($upload_dir . $old_pic)) {
                            @unlink($upload_dir . $old_pic);
                        }
                        $all_users[$user_id]['profile_picture'] = $new_filename;
                    } else {
                        $errors[] = "Failed to upload the profile picture.";
                    }
                }
            } else {
                $errors[] = "The profile picture upload failed.";
            }
        }
        
        if ($user_id <= 0 || !isset($all_users[$user_id])) {
            $errors[] = "User not found.";
        }
        if (empty($first_name)) $errors[] = "First name is required.";
        if (empty($last_name)) $errors[] = "Last name is required.";
        if (empty($email)) $errors[] = "Email is required.";
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format.";
        if (empty($username)) $errors[] = "Username is required.";
        
        // Check if email or username already exists for other users
        foreach ($all_users as $id => $user) {
            if ($id != $user_id) {
                if ($user['email'] === $email) {
                    $errors[] = "Email already exists for another user.";
                    break;
                }
                if (isset($user['username']) && $user['username'] === $username) {
                    $errors[] = "Username already exists for another user.";
                    break;
                }
            }
        }
        
        if (empty($errors)) {
            $all_users[$user_id]['first_name'] = $first_name;
            $all_users[$user_id]['last_name'] = $last_name;
            $all_users[$user_id]['email'] = $email;
            $all_users[$user_id]['username'] = $username;
            $all_users[$user_id]['phone'] = $phone;
            $all_users[$user_id]['address'] = $address;
            $all_users[$user_id]['city'] = $city;
            $all_users[$user_id]['state'] = $state;
            $all_users[$user_id]['zip'] = $zip;
            $all_users[$user_id]['country'] = $country;
            $all_users[$user_id]['dob'] = $dob;
            $all_users[$user_id]['occupation'] = $occupation;
            $all_users[$user_id]['account_type'] = $account_type;
            $all_users[$user_id]['balance'] = $balance;

            if ($password !== '') {
                $all_users[$user_id]['password'] = $password;
            }

            saveAllUsers($all_users);
            $success_message = "✅ User profile updated successfully!";
            $_SESSION['success_message'] = $success_message;
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        } else {
            $_SESSION['error_messages'] = $errors;
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        }
    }
    
    // Delete user
    elseif ($action === 'delete_user') {
        $user_id = intval($_POST['user_id'] ?? 0);
        
        if ($user_id > 0 && isset($all_users[$user_id]) && $user_id != 1) {
            unset($all_users[$user_id]);
            saveAllUsers($all_users);
            $success_message = "✅ User deleted successfully!";
            $_SESSION['success_message'] = $success_message;
        } else {
            $_SESSION['error_messages'] = ["Cannot delete this user."];
        }
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }

    // Update admin login credentials
    elseif ($action === 'update_admin_credentials') {
        $new_username = trim($_POST['admin_username'] ?? '');
        $new_password = trim($_POST['admin_password'] ?? '');

        $errors = [];

        if ($new_username === '') {
            $errors[] = "Admin username is required.";
        }
        if ($new_password === '') {
            $errors[] = "Admin password is required.";
        }

        if (empty($errors)) {
            $admin_credentials['username'] = $new_username;
            $admin_credentials['password'] = $new_password;
            file_put_contents($admin_credentials_file, json_encode($admin_credentials, JSON_PRETTY_PRINT));
            $_SESSION['success_message'] = "✅ Admin login details updated successfully.";
        } else {
            $_SESSION['error_messages'] = $errors;
        }

        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
}

// Check for session messages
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

// Get edit user data if requested
$edit_user = null;
if (isset($_GET['edit']) && isset($all_users[intval($_GET['edit'])])) {
    $edit_user = $all_users[intval($_GET['edit'])];
    $edit_user['id'] = intval($_GET['edit']);
}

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

// Calculate total stats
$total_users = count($all_users);
$total_balance = 0;
foreach ($all_users as $user) {
    $total_balance += $user['balance'] ?? 0;
}
$avg_balance = $total_users > 0 ? $total_balance / $total_users : 0;

// Determine toggle label
$toggle_label = $_SESSION['dark_mode'] ? 'Dark' : 'Light';
?>
<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>" class="<?php echo $dark_mode_class; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Merchant Bank · Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&display=swap" rel="stylesheet">
    
    <style>
        * { font-family: 'Inter', sans-serif; }
        body { 
            background: #f0f4fa;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            transition: background 0.5s ease, color 0.5s ease;
        }
        
        /* Light mode styles */
        .admin-wrapper {
            flex: 1;
        }
        
        .admin-sidebar {
            background: #ffffff;
            min-height: calc(100vh - 0px);
            border-right: 1px solid #e8edf5;
            padding: 1.5rem 0;
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
            transition: background 0.5s ease, border-color 0.5s ease;
        }
        
        .admin-sidebar .admin-brand {
            text-align: center;
            padding: 0 1.5rem 1.5rem;
            border-bottom: 1px solid #e8edf5;
            margin-bottom: 1.5rem;
        }
        
        .admin-sidebar .admin-brand .logo-icon {
            width: 55px;
            height: 55px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 0.5rem;
        }
        .admin-sidebar .admin-brand .logo-icon img { display: block; width: 100%; height: 100%; }
        
        .admin-sidebar .admin-brand .brand-bank-name {
            display: block;
            color: #0a2f5a;
            font-size: 0.85rem;
            font-weight: 700;
            letter-spacing: 0.02em;
            margin-bottom: 0.15rem;
        }

        .admin-sidebar .admin-brand h5 {
            color: #0a2f5a;
            font-weight: 700;
            margin: 0;
            font-size: 1rem;
        }
        
        .admin-sidebar .admin-brand > span {
            color: #6c757d;
            font-size: 0.7rem;
        }

        .admin-mobile-toggle {
            margin: 0 1rem 1rem;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            border-radius: 10px;
            border: 1px solid #e8edf5;
            background: #f8faff;
            color: #0a2f5a;
            font-weight: 600;
            font-size: 0.85rem;
            padding: 0.55rem 0.9rem;
        }

        .admin-mobile-toggle:hover {
            background: #f0f4fa;
            color: #0a2f5a;
        }
        
        .admin-sidebar .nav-item {
            margin: 0 0.75rem;
        }
        
        .admin-sidebar .nav-link {
            color: #6c757d;
            padding: 0.6rem 1rem;
            border-radius: 10px;
            transition: all 0.3s ease;
            font-weight: 500;
            font-size: 0.85rem;
        }
        
        .admin-sidebar .nav-link:hover {
            color: #0a2f5a;
            background: #f0f4fa;
        }
        
        .admin-sidebar .nav-link.active {
            color: #0a2f5a;
            background: rgba(201,168,76,0.1);
            border-left: 3px solid #c9a84c;
        }
        
        .admin-sidebar .nav-link i {
            margin-right: 10px;
            width: 18px;
            text-align: center;
        }
        
        .admin-sidebar .nav-link .badge {
            background: #dc3545;
            color: white;
            font-size: 0.55rem;
            padding: 0.15rem 0.45rem;
            border-radius: 10px;
            margin-left: 5px;
        }
        
        .admin-sidebar .sidebar-footer {
            padding: 0 1.5rem;
            border-top: 1px solid #e8edf5;
            padding-top: 1rem;
            margin: 0 0.75rem;
            position: absolute;
            bottom: 1.5rem;
            left: 0;
            right: 0;
        }
        
        .admin-sidebar .sidebar-footer .btn-logout-admin {
            color: #6c757d;
            text-decoration: none;
            font-size: 0.8rem;
            transition: all 0.3s ease;
            display: block;
            padding: 0.3rem 0;
        }
        
        .admin-sidebar .sidebar-footer .btn-logout-admin:hover {
            color: #0a2f5a;
        }
        
        /* Main content */
        .admin-content {
            padding: 1.5rem 2rem;
        }
        
        .admin-content .page-title {
            color: #0a2f5a;
            font-weight: 700;
            font-size: 1.5rem;
            margin-bottom: 0.25rem;
        }
        
        .admin-content .page-subtitle {
            color: #6c757d;
            font-size: 0.9rem;
            margin-bottom: 1.2rem;
        }
        
        .admin-content .stat-card {
            background: #ffffff;
            border: 1px solid #e8edf5;
            border-radius: 12px;
            padding: 0.8rem 1rem;
            text-align: center;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }
        
        .admin-content .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.06);
        }
        
        .admin-content .stat-card .stat-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: #0a2f5a;
        }
        
        .admin-content .stat-card .stat-label {
            color: #6c757d;
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        .admin-content .stat-card .stat-icon {
            font-size: 1.3rem;
            color: #c9a84c;
            opacity: 0.5;
            margin-bottom: 0.3rem;
        }
        
        .admin-content .card {
            background: #ffffff;
            border: 1px solid #e8edf5;
            border-radius: 12px;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }
        
        .admin-content .card .card-header {
            background: transparent;
            border-bottom: 1px solid #e8edf5;
            padding: 0.8rem 1.2rem;
            color: #0a2f5a;
            font-weight: 600;
            font-size: 0.95rem;
        }
        
        .admin-content .card .card-body {
            padding: 1.2rem;
        }
        
        .admin-content .form-label {
            color: #0a2f5a;
            font-weight: 500;
            font-size: 0.85rem;
        }
        
        .admin-content .form-control,
        .admin-content .form-select {
            background: #ffffff;
            border: 1px solid #e8edf5;
            color: #0a2f5a;
            border-radius: 10px;
            padding: 0.6rem 1rem;
            transition: all 0.3s ease;
            font-size: 0.9rem;
        }
        
        .admin-content .form-control:focus,
        .admin-content .form-select:focus {
            border-color: #c9a84c;
            box-shadow: 0 0 0 3px rgba(201,168,76,0.12);
            color: #0a2f5a;
        }
        
        .admin-content .form-control::placeholder {
            color: #adb5bd;
        }
        
        .admin-content .table {
            color: #0a2f5a;
        }
        
        .admin-content .table thead th {
            border-bottom: 1px solid #e8edf5;
            color: #6c757d;
            font-weight: 600;
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 0.6rem 1rem;
        }
        
        .admin-content .table tbody td {
            border-bottom: 1px solid #e8edf5;
            padding: 0.6rem 1rem;
            vertical-align: middle;
            font-size: 0.9rem;
        }
        
        .admin-content .table tbody tr:hover {
            background: #f8faff;
        }
        
        .admin-content .btn-admin-primary {
            background: linear-gradient(135deg, #1a5c9e, #0a2f5a);
            border: none;
            color: #fff;
            padding: 0.6rem 1.2rem;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }
        
        .admin-content .btn-admin-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(26,92,158,0.3);
            color: #fff;
        }
        
        .admin-content .btn-admin-gold {
            background: linear-gradient(135deg, #c9a84c, #b3923a);
            border: none;
            color: #0a2f5a;
            padding: 0.6rem 1.2rem;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }
        
        .admin-content .btn-admin-gold:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(201,168,76,0.3);
            color: #0a2f5a;
        }
        
        .admin-content .btn-admin-outline {
            background: transparent;
            border: 1px solid #e8edf5;
            color: #6c757d;
            padding: 0.6rem 1.2rem;
            border-radius: 10px;
            font-weight: 500;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }
        
        .admin-content .btn-admin-outline:hover {
            background: #f8faff;
            color: #0a2f5a;
        }
        
        .admin-content .btn-admin-danger {
            background: #fce4ec;
            border: none;
            color: #dc3545;
            padding: 0.25rem 0.6rem;
            border-radius: 6px;
            font-size: 0.75rem;
            transition: all 0.3s ease;
        }
        
        .admin-content .btn-admin-danger:hover {
            background: #fce4ec;
            color: #c82333;
        }
        
        .admin-content .btn-admin-sm {
            background: #f0f4fa;
            border: none;
            color: #6c757d;
            padding: 0.2rem 0.5rem;
            border-radius: 6px;
            font-size: 0.75rem;
            transition: all 0.3s ease;
        }
        
        .admin-content .btn-admin-sm:hover {
            background: #e8edf5;
            color: #0a2f5a;
        }
        
        .admin-content .badge-admin {
            background: rgba(201,168,76,0.15);
            color: #c9a84c;
            padding: 0.2rem 0.7rem;
            border-radius: 20px;
            font-size: 0.65rem;
            font-weight: 600;
        }
        
        .admin-content .badge-admin-danger {
            background: rgba(220,53,69,0.1);
            color: #dc3545;
            padding: 0.2rem 0.7rem;
            border-radius: 20px;
            font-size: 0.65rem;
            font-weight: 600;
        }
        
        .admin-content .badge-admin-success {
            background: rgba(40,167,69,0.1);
            color: #28a745;
            padding: 0.2rem 0.7rem;
            border-radius: 20px;
            font-size: 0.65rem;
            font-weight: 600;
        }
        
        .admin-content .nav-tabs {
            border-bottom: 1px solid #e8edf5;
        }
        
        .admin-content .nav-tabs .nav-link {
            color: #6c757d;
            border: none;
            padding: 0.6rem 1.2rem;
            font-weight: 500;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }
        
        .admin-content .nav-tabs .nav-link:hover {
            color: #0a2f5a;
        }
        
        .admin-content .nav-tabs .nav-link.active {
            color: #0a2f5a;
            background: transparent;
            border-bottom: 2px solid #c9a84c;
        }
        
        .admin-content .tab-pane {
            padding-top: 1.2rem;
        }
        
        .admin-content .alert {
            background: #ffffff;
            border: 1px solid #e8edf5;
            color: #0a2f5a;
            border-radius: 10px;
            font-size: 0.9rem;
        }
        
        .admin-content .alert-success {
            border-color: rgba(40,167,69,0.2);
            color: #28a745;
        }
        
        .admin-content .alert-danger {
            border-color: rgba(220,53,69,0.2);
            color: #dc3545;
        }
        
        /* Dark mode */
        body.dark-mode {
            background: #121826;
        }
        
        body.dark-mode .admin-sidebar {
            background: #1e2638;
            border-right: 1px solid #2a3448;
        }
        
        body.dark-mode .admin-sidebar .admin-brand {
            border-bottom: 1px solid #2a3448;
        }
        
        body.dark-mode .admin-sidebar .admin-brand h5 {
            color: #e0e4ed;
        }
        
        body.dark-mode .admin-sidebar .admin-brand span {
            color: #a8b2c9;
        }

        body.dark-mode .admin-mobile-toggle {
            background: #2a3448;
            border-color: #3a4a5a;
            color: #e0e4ed;
        }
        
        body.dark-mode .admin-sidebar .nav-link {
            color: #a8b2c9;
        }
        
        body.dark-mode .admin-sidebar .nav-link:hover {
            color: #e0e4ed;
            background: #252f44;
        }
        
        body.dark-mode .admin-sidebar .nav-link.active {
            color: #e0e4ed;
            background: rgba(201,168,76,0.1);
        }
        
        body.dark-mode .admin-sidebar .sidebar-footer {
            border-top: 1px solid #2a3448;
        }
        
        body.dark-mode .admin-sidebar .sidebar-footer .btn-logout-admin {
            color: #a8b2c9;
        }
        
        body.dark-mode .admin-sidebar .sidebar-footer .btn-logout-admin:hover {
            color: #e0e4ed;
        }
        
        body.dark-mode .admin-content .page-title {
            color: #e0e4ed;
        }
        
        body.dark-mode .admin-content .page-subtitle {
            color: #a8b2c9;
        }
        
        body.dark-mode .admin-content .stat-card {
            background: #1e2638;
            border-color: #2a3448;
        }
        
        body.dark-mode .admin-content .stat-card .stat-value {
            color: #e0e4ed;
        }
        
        body.dark-mode .admin-content .stat-card .stat-label {
            color: #a8b2c9;
        }
        
        body.dark-mode .admin-content .card {
            background: #1e2638;
            border-color: #2a3448;
        }
        
        body.dark-mode .admin-content .card .card-header {
            border-bottom: 1px solid #2a3448;
            color: #e0e4ed;
        }
        
        body.dark-mode .admin-content .form-label {
            color: #a8b2c9;
        }
        
        body.dark-mode .admin-content .form-control,
        body.dark-mode .admin-content .form-select {
            background: #2a3448;
            border-color: #3a4a5a;
            color: #e0e4ed;
        }
        
        body.dark-mode .admin-content .form-control:focus,
        body.dark-mode .admin-content .form-select:focus {
            background: #2a3448;
            border-color: #c9a84c;
            color: #e0e4ed;
        }
        
        body.dark-mode .admin-content .form-control::placeholder {
            color: #6a7a8a;
        }
        
        body.dark-mode .admin-content .table {
            color: #e0e4ed;
        }
        
        body.dark-mode .admin-content .table thead th {
            border-bottom: 1px solid #2a3448;
            color: #a8b2c9;
        }
        
        body.dark-mode .admin-content .table tbody td {
            border-bottom: 1px solid #2a3448;
        }
        
        body.dark-mode .admin-content .table tbody tr:hover {
            background: #252f44;
        }
        
        body.dark-mode .admin-content .btn-admin-outline {
            border-color: #2a3448;
            color: #a8b2c9;
        }
        
        body.dark-mode .admin-content .btn-admin-outline:hover {
            background: #2a3448;
            color: #e0e4ed;
        }
        
        body.dark-mode .admin-content .btn-admin-sm {
            background: #2a3448;
            color: #a8b2c9;
        }
        
        body.dark-mode .admin-content .btn-admin-sm:hover {
            background: #3a4a5a;
            color: #e0e4ed;
        }
        
        body.dark-mode .admin-content .btn-admin-danger {
            background: #2a1a1a;
            color: #ff6b6b;
        }
        
        body.dark-mode .admin-content .badge-admin {
            background: rgba(201,168,76,0.15);
            color: #c9a84c;
        }
        
        body.dark-mode .admin-content .badge-admin-danger {
            background: rgba(220,53,69,0.15);
            color: #ff6b6b;
        }
        
        body.dark-mode .admin-content .badge-admin-success {
            background: rgba(40,167,69,0.15);
            color: #51cf66;
        }
        
        body.dark-mode .admin-content .nav-tabs {
            border-bottom: 1px solid #2a3448;
        }
        
        body.dark-mode .admin-content .nav-tabs .nav-link {
            color: #a8b2c9;
        }
        
        body.dark-mode .admin-content .nav-tabs .nav-link:hover {
            color: #e0e4ed;
        }
        
        body.dark-mode .admin-content .nav-tabs .nav-link.active {
            color: #e0e4ed;
        }
        
        body.dark-mode .admin-content .alert {
            background: #1e2638;
            border-color: #2a3448;
            color: #e0e4ed;
        }
        
        body.dark-mode .admin-content .alert-success {
            border-color: rgba(40,167,69,0.2);
            color: #51cf66;
        }
        
        body.dark-mode .admin-content .alert-danger {
            border-color: rgba(220,53,69,0.2);
            color: #ff6b6b;
        }

        /* --- Make Recent Users visible in dark mode --- */
        body.dark-mode .admin-content .card-body .fw-semibold {
            color: #e0e4ed !important;
        }
        body.dark-mode .admin-content .card-body small,
        body.dark-mode .admin-content .card-body p {
            color: #a8b2c9 !important;
        }
        body.dark-mode .admin-content .card-body .border-bottom {
            border-color: #2a3448 !important;
        }
        /* ------------------------------------------------- */
        
        /* Toggle switch */
        .toggle-switch { 
            position: relative; 
            width: 44px; 
            height: 24px; 
            background: #ced4da; 
            border-radius: 30px; 
            cursor: pointer; 
            transition: background 0.4s ease; 
            flex-shrink: 0; 
        }
        .toggle-switch .slider { 
            position: absolute; 
            top: 2px; 
            left: 2px; 
            width: 20px; 
            height: 20px; 
            background: white; 
            border-radius: 50%; 
            transition: transform 0.4s cubic-bezier(0.34, 1.56, 0.64, 1), background 0.3s; 
            box-shadow: 0 2px 4px rgba(0,0,0,0.2); 
        }
        body.dark-mode .toggle-switch { background: #4a5a7a; }
        body.dark-mode .toggle-switch .slider { transform: translateX(20px); background: #c9a84c; }
        .toggle-label { 
            font-size: 0.75rem; 
            font-weight: 500; 
            margin-right: 6px; 
            transition: color 0.3s; 
            color: #6c757d;
        }
        body.dark-mode .toggle-label {
            color: #a8b2c9;
        }
        
        @media (max-width: 768px) {
            .admin-sidebar {
                min-height: auto;
                border-right: none;
                border-bottom: 1px solid #e8edf5;
                height: auto;
                position: relative;
            }
            .admin-mobile-toggle {
                display: inline-flex;
            }
            body.dark-mode .admin-sidebar {
                border-bottom: 1px solid #2a3448;
            }
            .admin-sidebar .sidebar-footer {
                position: relative;
                bottom: auto;
                margin-top: 1rem;
            }
            .admin-content {
                padding: 1rem;
            }
            .admin-content .page-title {
                font-size: 1.2rem;
            }
            .admin-content .stat-card .stat-value {
                font-size: 1.2rem;
            }
            .admin-content .stat-card {
                padding: 0.6rem 0.8rem;
            }
        }
        @media (min-width: 768px) {
            .admin-mobile-toggle {
                display: none !important;
            }
        }

        @media (max-width: 576px) {
            .admin-content .stat-card .stat-value {
                font-size: 1rem;
            }
            .admin-content .stat-card .stat-icon {
                font-size: 1rem;
            }
        }
    </style>
</head>
<body>

    <div class="container-fluid p-0">
        <div class="row g-0 admin-wrapper">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 admin-sidebar">
                <div class="admin-brand">
                    <div class="logo-icon" role="img" aria-label="Merchant Bank logo">
                        <img src="merchant-bank-logo.svg?v=12" alt="">
                    </div>
                    <span class="brand-bank-name">Merchant Bank</span>
                    <h5>Admin Panel</h5>
                </div>

                <button class="admin-mobile-toggle d-md-none" type="button" data-bs-toggle="collapse" data-bs-target="#adminSidebarNav" aria-expanded="false" aria-controls="adminSidebarNav">
                    <i class="bi bi-list"></i> Menu
                </button>
                
                <div id="adminSidebarNav" class="collapse d-md-block">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" data-bs-toggle="tab" data-bs-target="#dashboardTab" href="#">
                                <i class="bi bi-speedometer2"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-bs-toggle="tab" data-bs-target="#createTab" href="#">
                                <i class="bi bi-person-plus"></i> Create User
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-bs-toggle="tab" data-bs-target="#fundTab" href="#">
                                <i class="bi bi-cash-coin"></i> Fund Account
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-bs-toggle="tab" data-bs-target="#usersTab" href="#">
                                <i class="bi bi-people"></i> All Users
                                <span class="badge"><?php echo $total_users; ?></span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#adminLoginSettings" id="editAdminLink">
                                <i class="bi bi-pencil"></i> Edit Admin
                            </a>
                        </li>
                    </ul>
                    
                    <div class="sidebar-footer">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="toggle-label" id="toggleLabel"><?php echo $toggle_label; ?></span>
                            <div class="toggle-switch" id="darkModeToggle" role="button" aria-label="Toggle dark mode">
                                <span class="slider"></span>
                            </div>
                        </div>
                        <a href="index.php" class="btn-logout-admin">
                            <i class="bi bi-arrow-left me-2"></i> Back to Website
                        </a>
                        <a href="admin_logout.php" class="btn-logout-admin mt-1">
                            <i class="bi bi-box-arrow-right me-2"></i> Admin Logout
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 admin-content">
                <!-- Success/Error Messages -->
                <?php if (!empty($success_message)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle-fill me-2"></i> <?php echo $success_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($error_messages)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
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

                <div class="tab-content">
                    <!-- Dashboard Tab -->
                    <div class="tab-pane fade show active" id="dashboardTab" role="tabpanel">
                        <h2 class="page-title">👋 Welcome, Admin</h2>
                        <p class="page-subtitle">Here's what's happening with your bank today</p>
                        
                        <div class="row g-2 mb-3">
                            <div class="col-md-3 col-6">
                                <div class="stat-card">
                                    <div class="stat-icon"><i class="bi bi-people"></i></div>
                                    <div class="stat-value"><?php echo $total_users; ?></div>
                                    <div class="stat-label">Total Users</div>
                                </div>
                            </div>
                            <div class="col-md-3 col-6">
                                <div class="stat-card">
                                    <div class="stat-icon"><i class="bi bi-wallet2"></i></div>
                                    <div class="stat-value">$<?php echo number_format($total_balance, 0); ?></div>
                                    <div class="stat-label">Total Balance</div>
                                </div>
                            </div>
                            <div class="col-md-3 col-6">
                                <div class="stat-card">
                                    <div class="stat-icon"><i class="bi bi-graph-up"></i></div>
                                    <div class="stat-value">$<?php echo number_format($avg_balance, 0); ?></div>
                                    <div class="stat-label">Average Balance</div>
                                </div>
                            </div>
                            <div class="col-md-3 col-6">
                                <div class="stat-card">
                                    <div class="stat-icon"><i class="bi bi-clock-history"></i></div>
                                    <div class="stat-value"><?php echo date('d M Y'); ?></div>
                                    <div class="stat-label">Today's Date</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row g-2">
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">Quick Actions</div>
                                    <div class="card-body">
                                        <div class="d-grid gap-2">
                                            <button class="btn btn-admin-primary btn-sm" onclick="document.querySelector('[data-bs-target=\'#createTab\']').click();">
                                                <i class="bi bi-person-plus me-2"></i> Create New User
                                            </button>
                                            <button class="btn btn-admin-gold btn-sm" onclick="document.querySelector('[data-bs-target=\'#fundTab\']').click();">
                                                <i class="bi bi-cash-coin me-2"></i> Fund Account
                                            </button>
                                            <button class="btn btn-admin-outline btn-sm" onclick="document.querySelector('[data-bs-target=\'#usersTab\']').click();">
                                                <i class="bi bi-people me-2"></i> View All Users
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">Recent Users</div>
                                    <div class="card-body">
                                        <?php 
                                        $recent_users = array_slice($all_users, -3, 3, true);
                                        if (count($recent_users) > 0): 
                                        ?>
                                            <?php foreach ($recent_users as $id => $user): ?>
                                                <div class="d-flex justify-content-between align-items-center border-bottom border-light border-opacity-10 py-2">
                                                    <div>
                                                        <div class="fw-semibold" style="color: #0a2f5a;"><?php echo $user['first_name'] . ' ' . $user['last_name']; ?></div>
                                                        <small style="color: #6c757d;"><?php echo $user['email']; ?></small>
                                                    </div>
                                                    <span class="badge-admin">$<?php echo number_format($user['balance'] ?? 0, 2); ?></span>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <p style="color: #6c757d;">No users yet.</p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card mt-3 d-none" id="adminLoginSettingsCard">
                            <div class="card-header">Edit Admin</div>
                            <div class="card-body">
                                <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" class="row g-2">
                                    <input type="hidden" name="action" value="update_admin_credentials">
                                    <div class="col-md-6">
                                        <label class="form-label">Admin Username</label>
                                        <input type="text" name="admin_username" class="form-control form-control-sm" value="<?php echo htmlspecialchars($admin_credentials['username']); ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Admin Password</label>
                                        <input type="text" name="admin_password" class="form-control form-control-sm" value="<?php echo htmlspecialchars($admin_credentials['password']); ?>" required>
                                    </div>
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-admin-gold btn-sm">
                                            <i class="bi bi-shield-lock me-2"></i> Save Admin Credentials
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>

                    </div>
                    
                    <!-- Create User Tab -->
                    <div class="tab-pane fade" id="createTab" role="tabpanel">
                        <h2 class="page-title"><i class="bi bi-person-plus text-un-gold me-2"></i> Create New User</h2>
                        <p class="page-subtitle">Add a new customer to the bank</p>
                        
                        <div class="card">
                            <div class="card-body">
                                <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" class="row g-2">
                                    <input type="hidden" name="action" value="create_user">
                                    
                                    <div class="col-md-6">
                                        <label class="form-label">First Name <span class="text-danger">*</span></label>
                                        <input type="text" name="first_name" class="form-control form-control-sm" value="<?php echo htmlspecialchars($form_data['first_name'] ?? ''); ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Last Name <span class="text-danger">*</span></label>
                                        <input type="text" name="last_name" class="form-control form-control-sm" value="<?php echo htmlspecialchars($form_data['last_name'] ?? ''); ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Username <span class="text-danger">*</span></label>
                                        <input type="text" name="username" class="form-control form-control-sm" value="<?php echo htmlspecialchars($form_data['username'] ?? ''); ?>" placeholder="e.g., john.doe" required>
                                        <small style="color: #6c757d; font-size: 0.7rem;">Used for login</small>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Email <span class="text-danger">*</span></label>
                                        <input type="email" name="email" class="form-control form-control-sm" value="<?php echo htmlspecialchars($form_data['email'] ?? ''); ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Password <span class="text-danger">*</span></label>
                                        <input type="text" name="password" class="form-control form-control-sm" value="<?php echo htmlspecialchars($form_data['password'] ?? 'password123'); ?>" required>
                                        <small style="color: #6c757d; font-size: 0.7rem;">Default: password123</small>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Phone</label>
                                        <input type="tel" name="phone" class="form-control form-control-sm" value="<?php echo htmlspecialchars($form_data['phone'] ?? ''); ?>" placeholder="+1 (555) 123-4567">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Date of Birth</label>
                                        <input type="date" name="dob" class="form-control form-control-sm" value="<?php echo htmlspecialchars($form_data['dob'] ?? ''); ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Occupation</label>
                                        <input type="text" name="occupation" class="form-control form-control-sm" value="<?php echo htmlspecialchars($form_data['occupation'] ?? ''); ?>">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Address</label>
                                        <input type="text" name="address" class="form-control form-control-sm" value="<?php echo htmlspecialchars($form_data['address'] ?? ''); ?>" placeholder="Street address">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">City</label>
                                        <input type="text" name="city" class="form-control form-control-sm" value="<?php echo htmlspecialchars($form_data['city'] ?? ''); ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">State</label>
                                        <input type="text" name="state" class="form-control form-control-sm" value="<?php echo htmlspecialchars($form_data['state'] ?? ''); ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">ZIP</label>
                                        <input type="text" name="zip" class="form-control form-control-sm" value="<?php echo htmlspecialchars($form_data['zip'] ?? ''); ?>" placeholder="10001">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Country</label>
                                        <select name="country" class="form-select form-select-sm">
                                            <option value="United States">United States</option>
                                            <option value="United Kingdom">United Kingdom</option>
                                            <option value="Canada">Canada</option>
                                            <option value="Nigeria">Nigeria</option>
                                            <option value="Kenya">Kenya</option>
                                            <option value="South Africa">South Africa</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Account Type</label>
                                        <select name="account_type" class="form-select form-select-sm">
                                            <option value="Standard Checking">Standard Checking</option>
                                            <option value="Premium Checking">Premium Checking</option>
                                            <option value="Savings">Savings</option>
                                            <option value="Business">Business</option>
                                            <option value="IMF Partner">IMF Partner</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Initial Balance</label>
                                        <input type="number" name="initial_balance" class="form-control form-control-sm" value="<?php echo htmlspecialchars($form_data['initial_balance'] ?? '0'); ?>" step="0.01" min="0">
                                    </div>
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-admin-primary btn-sm">
                                            <i class="bi bi-person-plus me-2"></i> Create User
                                        </button>
                                        <button type="reset" class="btn btn-admin-outline btn-sm">Reset</button>
                                    </div>
                                </form>
                            </div>
                        </div>

                    </div>
                    
                    <!-- Fund Account Tab -->
                    <div class="tab-pane fade" id="fundTab" role="tabpanel">
                        <h2 class="page-title"><i class="bi bi-cash-coin text-un-gold me-2"></i> Fund User Account</h2>
                        <p class="page-subtitle">Add funds to any user's account instantly</p>
                        
                        <div class="card">
                            <div class="card-body">
                                <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" class="row g-2">
                                    <input type="hidden" name="action" value="fund_user">
                                    
                                    <div class="col-md-6">
                                        <label class="form-label">Select User <span class="text-danger">*</span></label>
                                        <select name="user_id" class="form-select form-select-sm" required>
                                            <option value="">Select a user...</option>
                                            <?php foreach ($all_users as $id => $user): ?>
                                                <option value="<?php echo $id; ?>">
                                                    <?php echo $id . ' - ' . $user['first_name'] . ' ' . $user['last_name'] . ' (Balance: $' . number_format($user['balance'] ?? 0, 2) . ')'; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="fundAmount">Amount <span class="text-danger">*</span></label>
                                        <input type="number" id="fundAmount" name="amount" class="form-control form-control-sm" placeholder="0.00" min="0.01" step="0.01" value="<?php echo htmlspecialchars($form_data['amount'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
                                        <small style="color: #6c757d; font-size: 0.7rem;">Maximum credited amount: $1,000,000.00 USD</small>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="fundCurrency">Currency <span class="text-danger">*</span></label>
                                        <select id="fundCurrency" name="currency" class="form-select form-select-sm" required>
                                            <?php foreach ($funding_currency_names as $code => $name): ?>
                                                <option value="<?php echo htmlspecialchars($code, ENT_QUOTES, 'UTF-8'); ?>" <?php echo (($form_data['currency'] ?? 'USD') === $code) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($code . ' — ' . $name, ENT_QUOTES, 'UTF-8'); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <small class="text-muted" id="fundingConversionPreview" aria-live="polite">The entered amount will be converted to USD before it is added to the account, using the configured exchange rates.</small>
                                        <small class="d-block text-muted">This funding currency will also become the currency shown for the user's full dashboard balance.</small>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Description</label>
                                        <input type="text" name="description" class="form-control form-control-sm" value="<?php echo htmlspecialchars($form_data['description'] ?? 'Admin funding', ENT_QUOTES, 'UTF-8'); ?>" placeholder="Reason for funding">
                                    </div>
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-admin-gold btn-sm">
                                            <i class="bi bi-cash-coin me-2"></i> Fund Account
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                        <div class="card mt-4">
                            <div class="card-body">
                                <h5 class="fw-bold mb-1">Set Dashboard Balance Currency</h5>
                                <p class="text-muted small mb-3">Choose a user, then select a currency. The user's entire balance will be converted and displayed in that currency.</p>
                                <form id="displayCurrencyForm" method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" class="row g-2 align-items-end">
                                    <input type="hidden" name="action" value="update_display_currency">
                                    <div class="col-md-6">
                                        <label class="form-label" for="displayCurrencyUser">Select User <span class="text-danger">*</span></label>
                                        <select id="displayCurrencyUser" name="user_id" class="form-select form-select-sm" required>
                                            <option value="">Select a user...</option>
                                            <?php foreach ($all_users as $id => $user): ?>
                                                <option value="<?php echo htmlspecialchars((string) $id, ENT_QUOTES, 'UTF-8'); ?>" <?php echo (($form_data['user_id'] ?? '') == $id) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($id . ' - ' . $user['first_name'] . ' ' . $user['last_name'] . ' (Current: ' . ($user['display_currency'] ?? 'USD') . ')', ENT_QUOTES, 'UTF-8'); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="displayCurrency">Display Currency <span class="text-danger">*</span></label>
                                        <select id="displayCurrency" name="currency" class="form-select form-select-sm" required>
                                            <?php foreach ($funding_currency_names as $code => $name): ?>
                                                <option value="<?php echo htmlspecialchars($code, ENT_QUOTES, 'UTF-8'); ?>" <?php echo (($form_data['currency'] ?? 'USD') === $code) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($code . ' — ' . $name, ENT_QUOTES, 'UTF-8'); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <button type="submit" class="btn btn-admin-gold btn-sm w-100">
                                            <i class="bi bi-arrow-repeat me-1"></i> Update
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Users Tab -->
                    <div class="tab-pane fade" id="usersTab" role="tabpanel">
                        <h2 class="page-title"><i class="bi bi-people text-un-gold me-2"></i> All Users</h2>
                        <p class="page-subtitle">View and manage all registered users</p>
                        
                        <div class="card">
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table mb-0">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Name</th>
                                                <th>Username</th>
                                                <th>Email</th>
                                                <th>Account</th>
                                                <th>Balance</th>
                                                <th>Joined</th>
                                                <th class="text-center">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($all_users as $id => $user): ?>
                                                <?php $transfer_is_restricted = !empty($user['transfer_restricted']); ?>
                                                <tr>
                                                    <td><?php echo $id; ?></td>
                                                    <td>
                                                        <div class="fw-semibold"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></div>
                                                        <?php if ($transfer_is_restricted): ?>
                                                            <span class="badge bg-warning text-dark mt-1">Transfers restricted</span>
                                                        <?php endif; ?>
                                                        <?php if ($id == 1): ?>
                                                            <span class="badge-admin">Admin</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($user['username'] ?? 'N/A'); ?></td>
                                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                                    <td><?php echo htmlspecialchars($user['account_type'] ?? 'Standard Checking'); ?></td>
                                                    <td class="fw-bold badge-admin-success">$<?php echo number_format($user['balance'] ?? 0, 2); ?></td>
                                                    <td><?php echo date('M d, Y', strtotime($user['joined_date'] ?? '2024-01-01')); ?></td>
                                                    <td class="text-center">
                                                        <div class="d-flex gap-1 justify-content-center">
                                                            <a href="?edit=<?php echo $id; ?>" class="btn btn-admin-sm">
                                                                <i class="bi bi-pencil"></i>
                                                            </a>
                                                            <form method="POST" style="display:inline;">
                                                                <input type="hidden" name="action" value="set_transfer_restriction">
                                                                <input type="hidden" name="user_id" value="<?php echo htmlspecialchars((string) $id, ENT_QUOTES, 'UTF-8'); ?>">
                                                                <input type="hidden" name="transfer_restricted" value="<?php echo $transfer_is_restricted ? '0' : '1'; ?>">
                                                                <button type="submit" class="<?php echo $transfer_is_restricted ? 'btn btn-admin-sm' : 'btn btn-admin-danger'; ?>" aria-label="<?php echo $transfer_is_restricted ? 'Restore transfers for ' : 'Restrict transfers for '; ?><?php echo htmlspecialchars(trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>" title="<?php echo $transfer_is_restricted ? 'Restore transfers' : 'Restrict transfers'; ?>">
                                                                    <i class="bi <?php echo $transfer_is_restricted ? 'bi-unlock' : 'bi-slash-circle'; ?>"></i>
                                                                </button>
                                                            </form>
                                                            <?php if ($id != 1): ?>
                                                                <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this user?');">
                                                                    <input type="hidden" name="action" value="delete_user">
                                                                    <input type="hidden" name="user_id" value="<?php echo $id; ?>">
                                                                    <button type="submit" class="btn btn-admin-danger">
                                                                        <i class="bi bi-trash"></i>
                                                                    </button>
                                                                </form>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Edit User Tab -->
                    <?php if ($edit_user): ?>
                        <div class="tab-pane fade show active" id="editTab" role="tabpanel">
                            <h2 class="page-title"><i class="bi bi-pencil text-un-gold me-2"></i> Edit User</h2>
                            <p class="page-subtitle">Update user profile: <?php echo $edit_user['first_name'] . ' ' . $edit_user['last_name']; ?></p>
                            
                            <div class="card">
                                <div class="card-body">
                                    <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" class="row g-2" enctype="multipart/form-data">
                                        <input type="hidden" name="action" value="update_user">
                                        <input type="hidden" name="user_id" value="<?php echo $edit_user['id']; ?>">
                                        
                                        <div class="col-12">
                                            <label class="form-label">Profile Picture</label>
                                            <div class="d-flex align-items-center gap-3 flex-wrap">
                                                <?php
                                                $edit_profile_pic = $edit_user['profile_picture'] ?? 'default-avatar.png';
                                                if ($edit_profile_pic && file_exists('uploads/' . $edit_profile_pic) && $edit_profile_pic !== 'default-avatar.png') {
                                                    echo '<img src="uploads/' . htmlspecialchars($edit_profile_pic) . '" alt="Profile picture" style="width:72px;height:72px;object-fit:cover;border-radius:50%;border:2px solid #c9a84c;">';
                                                } else {
                                                    echo '<img src="https://ui-avatars.com/api/?name=' . urlencode(($edit_user['first_name'] ?? 'User') . '+' . ($edit_user['last_name'] ?? '')) . '&size=72&background=1a5c9e&color=ffffff&bold=true" alt="Profile picture" style="width:72px;height:72px;object-fit:cover;border-radius:50%;border:2px solid #c9a84c;">';
                                                }
                                                ?>
                                                <div>
                                                    <input type="file" name="profile_picture" class="form-control form-control-sm" accept="image/*">
                                                    <small class="text-muted">PNG, JPG, GIF, or WEBP up to 5MB</small>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-6">
                                            <label class="form-label">First Name <span class="text-danger">*</span></label>
                                            <input type="text" name="first_name" class="form-control form-control-sm" value="<?php echo htmlspecialchars($edit_user['first_name']); ?>" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Last Name <span class="text-danger">*</span></label>
                                            <input type="text" name="last_name" class="form-control form-control-sm" value="<?php echo htmlspecialchars($edit_user['last_name']); ?>" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Username <span class="text-danger">*</span></label>
                                            <input type="text" name="username" class="form-control form-control-sm" value="<?php echo htmlspecialchars($edit_user['username'] ?? ''); ?>" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Email <span class="text-danger">*</span></label>
                                            <input type="email" name="email" class="form-control form-control-sm" value="<?php echo htmlspecialchars($edit_user['email']); ?>" required>
                                        </div>
                                        <!-- NEW: Password field -->
                                        <div class="col-md-6">
                                            <label class="form-label">Password</label>
                                            <input type="text" name="password" class="form-control form-control-sm" value="<?php echo htmlspecialchars($edit_user['password'] ?? ''); ?>" placeholder="Enter new password or keep current">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Phone</label>
                                            <input type="tel" name="phone" class="form-control form-control-sm" value="<?php echo htmlspecialchars($edit_user['phone'] ?? ''); ?>">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Date of Birth</label>
                                            <input type="date" name="dob" class="form-control form-control-sm" value="<?php echo htmlspecialchars($edit_user['dob'] ?? ''); ?>">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label">Address</label>
                                            <input type="text" name="address" class="form-control form-control-sm" value="<?php echo htmlspecialchars($edit_user['address'] ?? ''); ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">City</label>
                                            <input type="text" name="city" class="form-control form-control-sm" value="<?php echo htmlspecialchars($edit_user['city'] ?? ''); ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">State</label>
                                            <input type="text" name="state" class="form-control form-control-sm" value="<?php echo htmlspecialchars($edit_user['state'] ?? ''); ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">ZIP</label>
                                            <input type="text" name="zip" class="form-control form-control-sm" value="<?php echo htmlspecialchars($edit_user['zip'] ?? ''); ?>">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Country</label>
                                            <select name="country" class="form-select form-select-sm">
                                                <option value="United States" <?php echo ($edit_user['country'] ?? '') == 'United States' ? 'selected' : ''; ?>>United States</option>
                                                <option value="United Kingdom" <?php echo ($edit_user['country'] ?? '') == 'United Kingdom' ? 'selected' : ''; ?>>United Kingdom</option>
                                                <option value="Canada" <?php echo ($edit_user['country'] ?? '') == 'Canada' ? 'selected' : ''; ?>>Canada</option>
                                                <option value="Nigeria" <?php echo ($edit_user['country'] ?? '') == 'Nigeria' ? 'selected' : ''; ?>>Nigeria</option>
                                                <option value="Kenya" <?php echo ($edit_user['country'] ?? '') == 'Kenya' ? 'selected' : ''; ?>>Kenya</option>
                                                <option value="South Africa" <?php echo ($edit_user['country'] ?? '') == 'South Africa' ? 'selected' : ''; ?>>South Africa</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Account Type</label>
                                            <select name="account_type" class="form-select form-select-sm">
                                                <option value="Standard Checking" <?php echo ($edit_user['account_type'] ?? '') == 'Standard Checking' ? 'selected' : ''; ?>>Standard Checking</option>
                                                <option value="Premium Checking" <?php echo ($edit_user['account_type'] ?? '') == 'Premium Checking' ? 'selected' : ''; ?>>Premium Checking</option>
                                                <option value="Savings" <?php echo ($edit_user['account_type'] ?? '') == 'Savings' ? 'selected' : ''; ?>>Savings</option>
                                                <option value="Business" <?php echo ($edit_user['account_type'] ?? '') == 'Business' ? 'selected' : ''; ?>>Business</option>
                                                <option value="IMF Partner" <?php echo ($edit_user['account_type'] ?? '') == 'IMF Partner' ? 'selected' : ''; ?>>IMF Partner</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Balance</label>
                                            <input type="number" name="balance" class="form-control form-control-sm" value="<?php echo $edit_user['balance'] ?? 0; ?>" step="0.01" min="0">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Occupation</label>
                                            <input type="text" name="occupation" class="form-control form-control-sm" value="<?php echo htmlspecialchars($edit_user['occupation'] ?? ''); ?>">
                                        </div>
                                        <div class="col-12">
                                            <button type="submit" class="btn btn-admin-primary btn-sm">
                                                <i class="bi bi-save me-2"></i> Save Changes
                                            </button>
                                            <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn btn-admin-outline btn-sm">
                                                <i class="bi bi-x-circle me-1"></i> Cancel
                                            </a>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function() {
            const displayCurrencyForm = document.getElementById('displayCurrencyForm');
            const displayCurrencyUser = document.getElementById('displayCurrencyUser');
            const displayCurrency = document.getElementById('displayCurrency');

            if (displayCurrencyForm && displayCurrencyUser && displayCurrency) {
                displayCurrency.addEventListener('change', function() {
                    if (displayCurrencyUser.value !== '') {
                        displayCurrencyForm.requestSubmit();
                    }
                });
            }

            if (window.location.hash === '#fundTab') {
                const fundTabLink = document.querySelector('[data-bs-target="#fundTab"]');
                if (fundTabLink) {
                    bootstrap.Tab.getOrCreateInstance(fundTabLink).show();
                }
            }
            if (window.location.hash === '#usersTab') {
                const usersTabLink = document.querySelector('[data-bs-target="#usersTab"]');
                if (usersTabLink) {
                    bootstrap.Tab.getOrCreateInstance(usersTabLink).show();
                }
            }

            const fundAmount = document.getElementById('fundAmount');
            const fundCurrency = document.getElementById('fundCurrency');
            const fundingConversionPreview = document.getElementById('fundingConversionPreview');
            const fundingRates = <?php echo json_encode($funding_exchange_rates, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

            function updateFundingPreview() {
                if (!fundAmount || !fundCurrency || !fundingConversionPreview) {
                    return;
                }

                const amount = Number.parseFloat(fundAmount.value);
                const rate = fundingRates[fundCurrency.value];
                if (!Number.isFinite(amount) || amount <= 0 || !rate) {
                    fundingConversionPreview.textContent = 'The entered amount will be converted to USD before it is added to the account, using the configured exchange rates.';
                    return;
                }

                const usdAmount = amount / rate;
                fundingConversionPreview.textContent = `${amount.toLocaleString(undefined, { maximumFractionDigits: 2 })} ${fundCurrency.value} will credit approximately ${usdAmount.toLocaleString(undefined, { style: 'currency', currency: 'USD' })}.`;
            }

            if (fundAmount && fundCurrency) {
                fundAmount.addEventListener('input', updateFundingPreview);
                fundCurrency.addEventListener('change', updateFundingPreview);
                updateFundingPreview();
            }

            // Dark mode toggle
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

            const adminSettingsCard = document.getElementById('adminLoginSettingsCard');
            const editAdminLink = document.getElementById('editAdminLink');

            function showAdminSettings() {
                if (adminSettingsCard) {
                    adminSettingsCard.classList.remove('d-none');
                    adminSettingsCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            }

            function hideAdminSettings() {
                if (adminSettingsCard) {
                    adminSettingsCard.classList.add('d-none');
                }
            }

            if (editAdminLink) {
                editAdminLink.addEventListener('click', function(e) {
                    e.preventDefault();
                    document.querySelector('[data-bs-target="#dashboardTab"]').click();
                    setTimeout(showAdminSettings, 180);
                });
            }

            document.querySelectorAll('.admin-sidebar .nav-link[data-bs-toggle="tab"]').forEach(function(link) {
                link.addEventListener('click', hideAdminSettings);
            });

            // Auto-dismiss alerts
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