<?php
// Start session and check login
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

require_once 'language.php';

// Start session for storing messages
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'user_store.php';
$all_user_data = loadAllUsersFromDatabase();
$logged_in_user = $all_user_data[$_SESSION['user_id']] ?? [];

$card_holder_name = 'Account Holder';
if (!empty($logged_in_user['full_name'])) {
    $card_holder_name = $logged_in_user['full_name'];
} elseif (!empty($logged_in_user['first_name']) || !empty($logged_in_user['last_name'])) {
    $card_holder_name = trim(($logged_in_user['first_name'] ?? '') . ' ' . ($logged_in_user['last_name'] ?? ''));
} elseif (!empty($_SESSION['user_name'])) {
    $card_holder_name = $_SESSION['user_name'];
}

$user_data = [
    'full_name' => $card_holder_name
];

// Sample card data
$cards = [
    [
        'id' => 1,
        'type' => 'Visa Platinum',
        'number' => '4532 1234 5678 8842',
        'last_four' => '8842',
        'expiry' => '12/28',
        'cvv' => '123',
        'holder' => $user_data['full_name'],
        'status' => 'active',
        'is_primary' => true,
        'limit' => 25000.00,
        'balance' => 12458.75,
        'available' => 12541.25,
        'brand' => 'visa',
        'color' => '#1a5c9e'
    ],
    [
        'id' => 2,
        'type' => 'IMF Mastercard Gold',
        'number' => '5456 7890 1234 3317',
        'last_four' => '3317',
        'expiry' => '09/27',
        'cvv' => '456',
        'holder' => $user_data['full_name'],
        'status' => 'active',
        'is_primary' => false,
        'limit' => 15000.00,
        'balance' => 3200.00,
        'available' => 11800.00,
        'brand' => 'mastercard',
        'color' => '#c9a84c'
    ],
    [
        'id' => 3,
        'type' => 'IMF Digital Wallet',
        'number' => '9876 5432 1098 7654',
        'last_four' => '7654',
        'expiry' => '06/26',
        'cvv' => '789',
        'holder' => $user_data['full_name'],
        'status' => 'frozen',
        'is_primary' => false,
        'limit' => 5000.00,
        'balance' => 280.00,
        'available' => 4720.00,
        'brand' => 'digital',
        'color' => '#28a745'
    ],
    [
        'id' => 4,
        'type' => 'IMF Corporate Card',
        'number' => '3714 4963 5398 2109',
        'last_four' => '2109',
        'expiry' => '03/29',
        'cvv' => '321',
        'holder' => $user_data['full_name'],
        'status' => 'expired',
        'is_primary' => false,
        'limit' => 50000.00,
        'balance' => 0.00,
        'available' => 50000.00,
        'brand' => 'amex',
        'color' => '#6c757d'
    ]
];

// Function to mask card number
function maskCardNumber($number) {
    $digits = preg_replace('/\s+/', '', $number);
    $last_four = substr($digits, -4);
    $masked = str_repeat('*', strlen($digits) - 4) . $last_four;
    return chunk_split($masked, 4, ' ');
}

// Function to mask expiry date
function maskExpiry($expiry) {
    $parts = explode('/', $expiry);
    if (count($parts) === 2) {
        $month = $parts[0];
        $year = $parts[1];
        $masked_year = str_repeat('*', strlen($year) - 1) . substr($year, -1);
        return $month . '/' . $masked_year;
    }
    return $expiry;
}

// Handle card actions
$action_message = '';
$action_error = '';

// Handle PIN verification
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $entered_pin = trim($_POST['pin'] ?? '');
    $correct_pin = '2233';
    
    if ($action === 'verify_pin') {
        if (empty($entered_pin)) {
            $action_error = "Please enter your PIN.";
        } elseif (!preg_match("/^[0-9]{4}$/", $entered_pin)) {
            $action_error = "PIN must be exactly 4 digits.";
        } elseif ($entered_pin !== $correct_pin) {
            $action_error = "Invalid PIN. Please try again.";
        } else {
            $_SESSION['card_pin_verified'] = true;
            $_SESSION['card_pin_time'] = time();
            $action_message = "PIN verified successfully! Card details are now visible.";
        }
    } elseif ($action === 'hide_details') {
        unset($_SESSION['card_pin_verified']);
        unset($_SESSION['card_pin_time']);
        $action_message = "Card details hidden for security.";
    } elseif ($action === 'go_back') {
        header("Location: index.php");
        exit();
    }
    
    if (!empty($action_message)) {
        $_SESSION['success_message'] = $action_message;
    }
    if (!empty($action_error)) {
        $_SESSION['error_messages'] = [$action_error];
    }
    
    if ($action !== 'go_back') {
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
}

$card_pin_timeout_seconds = 180;

// Check if PIN is verified
$pin_verified = false;
if (isset($_SESSION['card_pin_verified']) && $_SESSION['card_pin_verified'] === true) {
    $pin_time = $_SESSION['card_pin_time'] ?? 0;
    if (time() - $pin_time < $card_pin_timeout_seconds) {
        $pin_verified = true;
    } else {
        unset($_SESSION['card_pin_verified']);
        unset($_SESSION['card_pin_time']);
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

$show_pin_modal = !$pin_verified;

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
?>
<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>" class="<?php echo $dark_mode_class; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Merchant Bank · <?php echo isset($t['cards_title']) ? $t['cards_title'] : 'Manage Cards'; ?></title>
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
        
        /* IMF palette */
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
        .support-number { font-weight: 600; color: #1a5c9e; }
        .footer-un { border-top: 3px solid #c9a84c; background: #f0f4fa; }
        .quick-action-icon { font-size: 2rem; color: #1a5c9e; background: #e2edf7; width: 56px; height: 56px; display: flex; align-items: center; justify-content: center; border-radius: 16px; transition: all 0.4s cubic-bezier(0.34, 1.56, 0.64, 1); }
        .quick-action-icon:hover { transform: scale(1.12) rotate(4deg); background: #c9a84c; color: white; box-shadow: 0 8px 20px rgba(201,168,76,0.3); }
        .quick-action-link {
            text-decoration: none;
            color: inherit;
            display: block;
        }
        .quick-action-link:hover .quick-action-icon {
            transform: scale(1.12) rotate(4deg);
            background: #c9a84c;
            color: white;
            box-shadow: 0 8px 20px rgba(201,168,76,0.3);
        }
        .quick-action-link small {
            display: block;
            margin-top: 4px;
            color: #6c757d;
        }
        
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

        /* Credit Card styling */
        .credit-card {
            border-radius: 28px;
            padding: 1.2rem 1.25rem 1rem;
            color: white;
            position: relative;
            overflow: hidden;
            min-height: 250px;
            transition: all 0.3s ease;
            cursor: pointer;
            box-shadow: 0 18px 40px rgba(0,0,0,0.18);
            border: 1px solid rgba(255,255,255,0.2);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .credit-card:hover {
            transform: translateY(-6px) scale(1.01);
            box-shadow: 0 22px 45px rgba(0,0,0,0.24);
        }
        .credit-card::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(125deg, rgba(255,255,255,0.18) 0%, rgba(255,255,255,0) 45%, rgba(0,0,0,0.16) 100%);
            pointer-events: none;
        }
        .credit-card .card-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            position: relative;
            z-index: 1;
        }
        .credit-card .bank-name {
            font-size: 0.8rem;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            opacity: 0.95;
        }
        .credit-card .card-type {
            font-size: 0.74rem;
            font-weight: 600;
            padding: 0.3rem 0.65rem;
            background: rgba(255,255,255,0.18);
            border-radius: 999px;
            backdrop-filter: blur(4px);
            margin-top: 0.25rem;
            display: inline-block;
        }
        .credit-card .contactless {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            border: 2px solid rgba(255,255,255,0.35);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.95rem;
        }
        .credit-card .card-chip {
            width: 46px;
            height: 34px;
            background: linear-gradient(135deg, #f4e8b2, #b88d1a);
            border-radius: 8px;
            margin-top: 1rem;
            position: relative;
            z-index: 1;
            box-shadow: inset 0 0 0 1px rgba(255,255,255,0.25);
        }
        .credit-card .card-chip::before {
            content: '';
            position: absolute;
            inset: 6px;
            border-radius: 6px;
            border: 1px solid rgba(0,0,0,0.15);
        }
        .credit-card .card-number {
            font-size: 1.17rem;
            letter-spacing: 0.22em;
            font-weight: 700;
            margin: 0.65rem 0 0.8rem;
            font-family: 'Courier New', monospace;
            position: relative;
            z-index: 1;
        }
        .credit-card .card-meta {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 1rem;
            position: relative;
            z-index: 1;
        }
        .credit-card .card-labels {
            font-size: 0.68rem;
            letter-spacing: 0.18em;
            text-transform: uppercase;
            opacity: 0.8;
        }
        .credit-card .card-value {
            font-size: 0.9rem;
            font-weight: 600;
            font-family: 'Courier New', monospace;
            text-transform: uppercase;
            margin-top: 0.1rem;
        }
        .credit-card .card-holder {
            font-size: 0.86rem;
            text-transform: uppercase;
            font-weight: 600;
            letter-spacing: 0.08em;
        }
        .credit-card .card-expiry {
            font-size: 0.82rem;
            font-weight: 600;
            font-family: 'Courier New', monospace;
        }
        .credit-card .card-brand {
            position: absolute;
            top: 1rem;
            right: 1rem;
            font-size: 1.8rem;
            font-weight: 700;
            opacity: 0.8;
        }
        .credit-card .card-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0) 100%);
            pointer-events: none;
        }
        .card-detail-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0.75rem;
            margin-top: 0.9rem;
        }
        .card-detail-item {
            background: rgba(255,255,255,0.9);
            color: #18324f;
            border-radius: 14px;
            padding: 0.8rem 0.85rem;
            box-shadow: inset 0 0 0 1px rgba(10,47,90,0.06);
        }
        body.dark-mode .card-detail-item {
            background: rgba(255,255,255,0.08);
            color: #f5f7fb;
            box-shadow: inset 0 0 0 1px rgba(255,255,255,0.08);
        }
        .card-detail-item .detail-label {
            font-size: 0.68rem;
            text-transform: uppercase;
            letter-spacing: 0.14em;
            color: #6c757d;
            font-weight: 700;
        }
        body.dark-mode .card-detail-item .detail-label {
            color: #a8b2c9;
        }
        .card-detail-item .detail-value {
            font-size: 0.95rem;
            font-weight: 700;
            margin-top: 0.2rem;
        }
        .card-status-badge {
            position: absolute;
            top: 1rem;
            left: 1rem;
            padding: 0.2rem 0.8rem;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            background: rgba(255,255,255,0.2);
            backdrop-filter: blur(4px);
        }
        .card-status-badge.primary {
            background: rgba(255,215,0,0.3);
            color: #ffd700;
        }
        .card-status-badge.frozen {
            background: rgba(255,107,107,0.3);
            color: #ff6b6b;
        }
        .card-status-badge.expired {
            background: rgba(108,117,125,0.3);
            color: #adb5bd;
        }
        .card-status-badge.secured {
            background: rgba(40,167,69,0.3);
            color: #28a745;
        }

        /* PIN Modal */
        .pin-input {
            text-align: center;
            font-size: 2rem;
            font-weight: 700;
            letter-spacing: 0.5rem;
            width: 200px;
            margin: 0 auto;
            padding: 0.75rem;
            border: 2px solid #ced4da;
            border-radius: 12px;
            transition: all 0.3s ease;
        }
        .pin-input:focus {
            border-color: #c9a84c;
            box-shadow: 0 0 0 4px rgba(201,168,76,0.25);
            outline: none;
        }
        .pin-input::placeholder {
            letter-spacing: 0;
            font-size: 1rem;
            font-weight: 400;
            color: #adb5bd;
        }
        body.dark-mode .pin-input {
            background-color: #2a3448;
            color: #e0e4ed;
            border-color: #4a5a7a;
        }
        body.dark-mode .pin-input:focus {
            border-color: #c9a84c;
            box-shadow: 0 0 0 4px rgba(201,168,76,0.25);
        }
        body.dark-mode .pin-input::placeholder {
            color: #8a9bb5;
        }

        .pin-modal .modal-content {
            border: 2px solid #c9a84c;
            border-radius: 24px;
        }
        .pin-modal .modal-header {
            border-bottom: 2px solid #c9a84c;
            border-radius: 24px 24px 0 0;
        }
        .pin-modal .modal-footer {
            border-top: 2px solid #c9a84c;
            border-radius: 0 0 24px 24px;
        }

        /* Security banner */
        .security-banner {
            background: linear-gradient(135deg, rgba(26,92,158,0.1), rgba(201,168,76,0.1));
            border: 1px solid rgba(201,168,76,0.3);
            border-radius: 12px;
            padding: 1rem;
        }
        .security-banner i {
            color: #c9a84c;
        }

        /* Dark mode */
        body.dark-mode { background: #121826; color: #e0e4ed; }
        body.dark-mode .bg-un-light { background: #1e2638; }
        body.dark-mode .card-shadow { background: #1e2638; color: #e0e4ed; box-shadow: 0 10px 30px rgba(0,0,0,0.4); }
        body.dark-mode .card-shadow:hover { box-shadow: 0 20px 40px rgba(0,0,0,0.6); }
        body.dark-mode .footer-un { background: #121826; }
        body.dark-mode .language-selector select { background-color: #2a3448; color: #e0e4ed; border-color: #4a5a7a; }
        body.dark-mode .language-selector select:focus { border-color: #c9a84c; box-shadow: 0 0 0 4px rgba(201,168,76,0.25); }
        body.dark-mode .btn-un-outline { border-color: #c9a84c; color: #c9a84c; }
        body.dark-mode .btn-un-outline:hover { background: #c9a84c; color: #121826; }
        body.dark-mode .support-number { color: #c9a84c; }
        body.dark-mode .text-muted { color: #a8b2c9 !important; }
        body.dark-mode .modal-content { background: #1e2638; color: #e0e4ed; border-color: #4a5a7a; }
        body.dark-mode .modal-header { border-color: #4a5a7a; }
        body.dark-mode .modal-footer { border-color: #4a5a7a; }
        body.dark-mode .pin-modal .modal-content { background: #1e2638 !important; border-color: #c9a84c; }
        body.dark-mode .pin-modal .modal-header { border-color: #c9a84c; }
        body.dark-mode .pin-modal .modal-footer { border-color: #c9a84c; }
        body.dark-mode .quick-action-link small { color: #a8b2c9; }
        body.dark-mode .un-association-card {
            background: linear-gradient(145deg, #1a2233, #121826) !important;
            border: 1px solid #2a3448 !important;
        }
        body.dark-mode .un-association-card h6 {
            color: #e0e4ed !important;
        }
        body.dark-mode .un-association-card .text-muted {
            color: #a8b2c9 !important;
        }
        body.dark-mode .un-association-card .badge {
            background: #143b6e !important;
            color: #e0e4ed !important;
        }
        body.dark-mode .un-association-card .badge.text-dark {
            color: #0a2f5a !important;
        }
        body.dark-mode .un-association-card i.text-success {
            color: #51cf66 !important;
        }
        
        .toggle-switch { position: relative; width: 52px; height: 28px; background: #ced4da; border-radius: 30px; cursor: pointer; transition: background 0.4s ease; flex-shrink: 0; }
        .toggle-switch .slider { position: absolute; top: 3px; left: 3px; width: 22px; height: 22px; background: white; border-radius: 50%; transition: transform 0.4s cubic-bezier(0.34, 1.56, 0.64, 1), background 0.3s; box-shadow: 0 2px 4px rgba(0,0,0,0.2); }
        body.dark-mode .toggle-switch { background: #4a5a7a; }
        body.dark-mode .toggle-switch .slider { transform: translateX(24px); background: #c9a84c; }
        .toggle-label { font-size: 0.85rem; font-weight: 500; margin-right: 8px; transition: color 0.3s; }
        
        @media (max-width: 768px) {
            .quick-actions-grid {
                gap: 8px;
            }
            .quick-action-icon-wrapper {
                width: 44px;
                height: 44px;
                font-size: 1.2rem;
                border-radius: 12px;
            }
            .quick-action-label {
                font-size: 0.65rem;
            }
            .quick-action-item {
                padding: 12px 4px;
                min-height: 72px;
            }
            .credit-card .card-number {
                font-size: 1.1rem;
            }
            .credit-card {
                min-height: 190px;
                padding: 1rem;
            }
            .pin-input {
                width: 160px;
                font-size: 1.6rem;
                letter-spacing: 0.3rem;
            }
        }
        @media (max-width: 576px) {
            .quick-actions-grid {
                gap: 6px;
            }
            .quick-action-icon-wrapper {
                width: 38px;
                height: 38px;
                font-size: 1rem;
                border-radius: 10px;
            }
            .quick-action-label {
                font-size: 0.55rem;
            }
            .quick-action-item {
                padding: 10px 2px;
                border-radius: 12px;
                min-height: 62px;
            }
            .navbar-brand .bank-match { font-size: 1.2rem !important; }
            .credit-card .card-number {
                font-size: 0.95rem;
                letter-spacing: 1px;
            }
            .pin-input {
                width: 140px;
                font-size: 1.4rem;
                letter-spacing: 0.2rem;
            }
        }
    </style>
</head>
<body>

    <!-- TOP BAR - MATCHING TRANSFER.PHP -->
    <div class="bg-un-deep py-2 text-white top-bar" style="border-bottom: 2px solid #c9a84c;">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-center">
                <!-- Left: IMF Association -->
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="un-emblem-sm">🌍</span>
                    <span class="un-association"><?php echo isset($t['un_association']) ? $t['un_association'] : 'IMF · International Monetary Fund'; ?></span>
                    <span class="sdg-badge"><?php echo isset($t['sdg_partner']) ? $t['sdg_partner'] : 'IMF Partner'; ?></span>
                    <span class="motto-text-top">✦ <?php echo isset($t['banking_motto']) ? $t['banking_motto'] : 'Your future, our priority'; ?> ✦</span>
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
                <span class="toggle-label text-white-50 d-none d-sm-inline" id="toggleLabel">Light</span>
                <div class="toggle-switch" id="darkModeToggle" role="button" aria-label="Toggle dark mode">
                    <span class="slider"></span>
                </div>
            </div>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-2">
                    <li class="nav-item"><a class="nav-link" href="index.php" data-i18n="nav_dashboard"><i class="bi bi-house-door-fill me-1"></i> <?php echo isset($t['nav_dashboard']) ? $t['nav_dashboard'] : 'Dashboard'; ?></a></li>
                    <li class="nav-item"><a class="nav-link" href="transfer.php" data-i18n="nav_transfers"><i class="bi bi-arrow-left-right me-1"></i> <?php echo isset($t['nav_transfers']) ? $t['nav_transfers'] : 'Transfers'; ?></a></li>
                    <li class="nav-item"><a class="nav-link" href="deposit.php" data-i18n="nav_deposit"><i class="bi bi-cash-stack me-1"></i> <?php echo isset($t['nav_deposit']) ? $t['nav_deposit'] : 'Deposit'; ?></a></li>
                    <li class="nav-item"><a class="nav-link" href="history.php" data-i18n="nav_history"><i class="bi bi-clock-history me-1"></i> <?php echo isset($t['nav_history']) ? $t['nav_history'] : 'History'; ?></a></li>
                    <li class="nav-item"><a class="nav-link active" href="cards.php" data-i18n="nav_cards"><i class="bi bi-wallet2 me-1"></i> <?php echo isset($t['nav_cards']) ? $t['nav_cards'] : 'Cards'; ?></a></li>
                    <li class="nav-item"><a class="nav-link" href="profile.php" data-i18n="nav_profile"><i class="bi bi-person-circle me-1"></i> <?php echo isset($t['nav_profile']) ? $t['nav_profile'] : 'Profile'; ?></a></li>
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
    <main class="container my-4 flex-grow-1 <?php echo $show_pin_modal ? 'content-dimmed' : ''; ?>">
        <!-- Display Success/Error Messages -->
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
                <h4 class="fw-bold"><i class="bi bi-wallet2 text-un-gold me-2"></i> <span data-i18n="cards_title"><?php echo isset($t['cards_title']) ? $t['cards_title'] : 'Manage Cards'; ?></span></h4>
                <p class="subtitle-text" data-i18n="cards_subtitle"><?php echo isset($t['cards_subtitle']) ? $t['cards_subtitle'] : 'View, manage, and control all your cards in one place'; ?></p>
            </div>
        </div>

        <!-- Security Banner -->
        <?php if ($pin_verified): ?>
            <div class="row mb-4 animate-on-load animate-on-load-delay-1">
                <div class="col-12">
                    <div class="security-banner d-flex flex-wrap align-items-center justify-content-between" style="background: linear-gradient(135deg, rgba(40,167,69,0.1), rgba(201,168,76,0.1)); border-color: rgba(40,167,69,0.3);">
                        <div>
                            <i class="bi bi-shield-check fs-4 me-2 text-success"></i>
                            <span class="fw-semibold text-success" data-i18n="card_details_visible"><?php echo isset($t['card_details_visible']) ? $t['card_details_visible'] : 'Card details are visible.'; ?></span>
                            <span class="text-muted ms-2" data-i18n="pin_verified"><?php echo isset($t['pin_verified']) ? $t['pin_verified'] : 'PIN verified successfully!'; ?></span>
                        </div>
                        <div class="d-flex gap-2">
                            <span class="text-muted small align-self-center" data-i18n="pin_expires"><?php echo isset($t['pin_expires']) ? $t['pin_expires'] : 'PIN expires in 3 minutes'; ?></span>
                            <form id="hideDetailsForm" method="POST" style="display:inline;">
                                <input type="hidden" name="action" value="hide_details">
                                <button type="submit" class="btn btn-un-outline btn-sm" data-i18n="hide_details">
                                    <i class="bi bi-lock me-1"></i> <?php echo isset($t['hide_details']) ? $t['hide_details'] : 'Hide Details'; ?>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="row mb-4 animate-on-load animate-on-load-delay-1">
                <div class="col-12">
                    <div class="security-banner d-flex flex-wrap align-items-center justify-content-between">
                        <div>
                            <i class="bi bi-shield-lock fs-4 me-2"></i>
                            <span class="fw-semibold" data-i18n="card_details_hidden"><?php echo isset($t['card_details_hidden']) ? $t['card_details_hidden'] : 'Card details are hidden for your security.'; ?></span>
                            <span class="text-muted ms-2" data-i18n="enter_pin"><?php echo isset($t['enter_pin']) ? $t['enter_pin'] : 'Enter your PIN to view card details.'; ?></span>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Cards Grid -->
        <div class="row g-4 mb-4">
            <?php foreach ($cards as $card): ?>
                <div class="col-lg-6 animate-on-load animate-on-load-delay-<?php echo $card['id']; ?>">
                    <div class="credit-card" style="background: linear-gradient(135deg, <?php echo $card['color']; ?>, <?php echo $card['color']; ?>dd);">
                        <div class="card-overlay"></div>
                        
                        <!-- Status Badges -->
                        <?php if ($card['is_primary']): ?>
                            <span class="card-status-badge primary" data-i18n="card_primary"><i class="bi bi-star-fill me-1"></i> <?php echo isset($t['card_primary']) ? $t['card_primary'] : 'Primary'; ?></span>
                        <?php elseif ($card['status'] === 'frozen'): ?>
                            <span class="card-status-badge frozen" data-i18n="card_frozen"><i class="bi bi-snow2 me-1"></i> <?php echo isset($t['card_frozen']) ? $t['card_frozen'] : 'Frozen'; ?></span>
                        <?php elseif ($card['status'] === 'expired'): ?>
                            <span class="card-status-badge expired" data-i18n="card_expired"><i class="bi bi-exclamation-circle me-1"></i> <?php echo isset($t['card_expired']) ? $t['card_expired'] : 'Expired'; ?></span>
                        <?php else: ?>
                            <span class="card-status-badge" style="background: rgba(255,255,255,0.2);" data-i18n="card_status_active"><?php echo isset($t['card_status_active']) ? $t['card_status_active'] : 'Active · IMF Premium'; ?></span>
                        <?php endif; ?>
                        
                        <?php if ($pin_verified): ?>
                            <span class="card-status-badge secured" style="top: 3rem; left: 1rem;" data-i18n="card_unlocked"><i class="bi bi-shield-check me-1"></i> <?php echo isset($t['card_unlocked']) ? $t['card_unlocked'] : 'Unlocked'; ?></span>
                        <?php endif; ?>
                        
                        <div class="card-top">
                            <div>
                                <div class="bank-name">Merchant Bank</div>
                                <div class="card-type"><?php echo htmlspecialchars($card['type']); ?></div>
                            </div>
                            <div class="contactless"><i class="bi bi-wifi"></i></div>
                        </div>
                        
                        <div class="card-chip"></div>
                        
                        <div class="card-number">
                            <?php if ($pin_verified): ?>
                                <?php echo chunk_split(preg_replace('/\s+/', '', $card['number']), 4, ' '); ?>
                            <?php else: ?>
                                <?php echo maskCardNumber($card['number']); ?>
                            <?php endif; ?>
                        </div>
                        
                        <div class="card-meta">
                            <div>
                                <div class="card-labels">Cardholder</div>
                                <div class="card-value"><?php echo htmlspecialchars($card['holder']); ?></div>
                            </div>
                            <div class="text-end">
                                <div class="card-labels">Valid thru</div>
                                <div class="card-expiry">
                                    <?php if ($pin_verified): ?>
                                        <?php echo $card['expiry']; ?>
                                    <?php else: ?>
                                        <?php echo maskExpiry($card['expiry']); ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="card-bottom" style="margin-top: 0.8rem;">
                            <div class="card-holder">Debit Card</div>
                            <div class="card-expiry">
                                <?php if ($card['brand'] === 'visa'): ?>
                                    VISA
                                <?php elseif ($card['brand'] === 'mastercard'): ?>
                                    MC
                                <?php elseif ($card['brand'] === 'amex'): ?>
                                    AMEX
                                <?php else: ?>
                                    IMF
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="card-detail-grid">
                        <div class="card-detail-item">
                            <div class="detail-label">Balance</div>
                            <div class="detail-value">$<?php echo number_format($card['balance'], 2); ?></div>
                        </div>
                        <div class="card-detail-item">
                            <div class="detail-label">Available</div>
                            <div class="detail-value">$<?php echo number_format($card['available'], 2); ?></div>
                        </div>
                        <div class="card-detail-item">
                            <div class="detail-label">Limit</div>
                            <div class="detail-value">$<?php echo number_format($card['limit'], 2); ?></div>
                        </div>
                    </div>
                    
                    <!-- Card Actions -->
                    <div class="mt-3 d-flex gap-2 flex-wrap">
                        <?php if ($card['status'] === 'active' || $card['status'] === 'frozen'): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="card_id" value="<?php echo $card['id']; ?>">
                                <input type="hidden" name="action" value="toggle_status">
                                <button type="submit" class="btn btn-sm" style="background: rgba(255,255,255,0.2); color: white; border: 1px solid rgba(255,255,255,0.3);">
                                    <?php if ($card['status'] === 'active'): ?>
                                        <i class="bi bi-snow2 me-1"></i> <span data-i18n="freeze"><?php echo isset($t['freeze']) ? $t['freeze'] : 'Freeze'; ?></span>
                                    <?php else: ?>
                                        <i class="bi bi-play-circle me-1"></i> <span data-i18n="activate"><?php echo isset($t['activate']) ? $t['activate'] : 'Activate'; ?></span>
                                    <?php endif; ?>
                                </button>
                            </form>
                        <?php endif; ?>
                        
                        <?php if (!$card['is_primary'] && $card['status'] !== 'expired'): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="card_id" value="<?php echo $card['id']; ?>">
                                <input type="hidden" name="action" value="set_primary">
                                <button type="submit" class="btn btn-sm" style="background: rgba(255,215,0,0.2); color: #ffd700; border: 1px solid rgba(255,215,0,0.3);" data-i18n="set_primary">
                                    <i class="bi bi-star me-1"></i> <?php echo isset($t['set_primary']) ? $t['set_primary'] : 'Set Primary'; ?>
                                </button>
                            </form>
                        <?php endif; ?>
                        
                        <?php if (!$card['is_primary'] && $card['status'] !== 'expired'): ?>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to remove this card?');">
                                <input type="hidden" name="card_id" value="<?php echo $card['id']; ?>">
                                <input type="hidden" name="action" value="delete_card">
                                <button type="submit" class="btn btn-sm" style="background: rgba(255,107,107,0.2); color: #ff6b6b; border: 1px solid rgba(255,107,107,0.3);" data-i18n="remove_card">
                                    <i class="bi bi-trash me-1"></i> <?php echo isset($t['remove_card']) ? $t['remove_card'] : 'Remove'; ?>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Add New Card Section -->
        <div class="row animate-on-load animate-on-load-delay-4">
            <div class="col-12">
                <div class="card card-shadow p-4">
                    <h5 class="fw-bold mb-3" data-i18n="add_new_card"><i class="bi bi-plus-circle text-un-gold me-2"></i> <?php echo isset($t['add_new_card']) ? $t['add_new_card'] : 'Add New Card'; ?></h5>
                    <p class="text-muted">Request a new card or link an existing card to your account.</p>
                    <div class="row g-3">
                        <div class="col-md-3">
                            <button class="btn btn-un-primary w-100 py-2">
                                <i class="bi bi-credit-card me-2"></i> <?php echo isset($t['add_new_card']) ? $t['add_new_card'] : 'New Card'; ?>
                            </button>
                        </div>
                        <div class="col-md-3">
                            <button class="btn btn-un-outline w-100 py-2">
                                <i class="bi bi-link me-2"></i> Link Card
                            </button>
                        </div>
                        <div class="col-md-3">
                            <button class="btn btn-un-outline w-100 py-2">
                                <i class="bi bi-universal-access me-2"></i> IMF Card
                            </button>
                        </div>
                        <div class="col-md-3">
                            <button class="btn btn-un-gold w-100 py-2">
                                <i class="bi bi-wallet2 me-2"></i> Digital Wallet
                            </button>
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
                <span class="fw-bold text-un-deep" data-i18n="footer_bank"><?php echo isset($t['footer_bank']) ? $t['footer_bank'] : 'Merchant Bank · IMF affiliated'; ?></span>
                <span class="badge bg-un-gold text-dark" data-i18n="established"><?php echo isset($t['established']) ? $t['established'] : 'Est. 2026'; ?></span>
                <span class="motto-text ms-2 d-none d-md-inline" data-i18n="footer_motto"><?php echo isset($t['footer_motto']) ? $t['footer_motto'] : '✦ Your future, our priority ✦'; ?></span>
            </div>
            <div class="text-muted small">
                <i class="bi bi-telephone-fill me-1"></i> <?php echo isset($t['support_phone']) ? $t['support_phone'] : '+1 (202) 555-0147'; ?>
                <span class="mx-2">|</span> 
                <i class="bi bi-envelope-fill me-1"></i> <?php echo isset($t['support_email']) ? $t['support_email'] : 'merchantbankonline@aol.com'; ?>
            </div>
        </div>
    </footer>

    <!-- PIN Verification Modal -->
    <?php if ($show_pin_modal): ?>
        <div class="modal show d-block pin-modal" id="pinModal" tabindex="-1" role="dialog" style="background: rgba(0,0,0,0.5);" aria-hidden="false">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content" style="animation: fadeSlideUp 0.5s ease;">
                    <div class="modal-header">
                        <h6 class="modal-title fw-bold" data-i18n="enter_pin">
                            <i class="bi bi-shield-lock text-un-gold me-2"></i> <?php echo isset($t['enter_pin']) ? $t['enter_pin'] : 'Enter PIN to View Cards'; ?>
                        </h6>
                    </div>
                    <div class="modal-body">
                        <div class="text-center">
                            <div class="mb-3">
                                <div style="width: 70px; height: 70px; background: rgba(26,92,158,0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto; border: 2px solid #c9a84c;">
                                    <i class="bi bi-credit-card fs-1 text-un-gold"></i>
                                </div>
                            </div>
                            <h5 class="fw-bold mb-2" data-i18n="pin_protected"><?php echo isset($t['pin_protected']) ? $t['pin_protected'] : 'Card details are protected'; ?></h5>
                            <p class="text-muted" data-i18n="enter_pin"><?php echo isset($t['enter_pin']) ? $t['enter_pin'] : 'Enter your 4-digit PIN to view your card numbers and expiry dates.'; ?></p>
                            <div class="bg-un-light p-3 rounded-4 mb-3">
                                <i class="bi bi-shield-check text-un-gold me-2"></i>
                                <span class="small text-muted">Your card details are encrypted and secure.</span>
                            </div>
                            
                            <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" id="pinForm">
                                <input type="hidden" name="action" value="verify_pin">
                                <input type="password" name="pin" class="pin-input" placeholder="****" maxlength="4" pattern="[0-9]{4}" inputmode="numeric" autofocus required>
                                <?php if (!empty($error_messages)): ?>
                                    <div class="alert alert-danger mt-3">
                                        <?php foreach ($error_messages as $error): ?>
                                            <small><?php echo $error; ?></small>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <a href="index.php" class="btn btn-un-outline" data-i18n="go_back">
                            <i class="bi bi-arrow-left me-1"></i> <?php echo isset($t['go_back']) ? $t['go_back'] : 'Go Back'; ?>
                        </a>
                        <button type="submit" form="pinForm" class="btn btn-un-gold" data-i18n="verify_pin">
                            <i class="bi bi-unlock me-1"></i> <?php echo isset($t['verify_pin']) ? $t['verify_pin'] : 'Verify PIN'; ?>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <style>
            .modal.show {
                display: block !important;
            }
            body.modal-open {
                overflow: hidden;
            }
            @media (max-width: 576px) {
                .modal.show .modal-dialog {
                    margin: 0.5rem;
                }
            }
        </style>
    <?php endif; ?>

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

            const hideDetailsForm = document.getElementById('hideDetailsForm');
            if (hideDetailsForm) {
                setTimeout(function() {
                    hideDetailsForm.submit();
                }, 180000);
            }

            // PIN input auto-submit
            const pinInput = document.querySelector('.pin-input');
            if (pinInput) {
                setTimeout(function() {
                    pinInput.focus();
                }, 500);
                pinInput.addEventListener('input', function(e) {
                    this.value = this.value.replace(/\D/g, '');
                    if (this.value.length === 4) {
                        document.getElementById('pinForm').submit();
                    }
                });
            }
        })();
    </script>
</body>
</html>