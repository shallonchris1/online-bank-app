<?php
// Include the centralized language configuration
require_once 'language.php';

// Get current language and available languages
$current_lang = $_GET['lang'] ?? $_SESSION['lang'] ?? 'en';
$available_languages = ['en' => 'English', 'fr' => 'Français', 'es' => 'Español', 'sw' => 'Kiswahili', 'ar' => 'العربية', 'zh' => 'Chinese (中文)', 'ja' => '日本語'];

// Start session for storing messages
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Sample exchange rates
$exchange_rates = [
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

// Currency names for display
$currency_names = [
    'USD' => 'US Dollar',
    'EUR' => 'Euro',
    'GBP' => 'British Pound',
    'JPY' => 'Japanese Yen',
    'CNY' => 'Chinese Yuan',
    'CHF' => 'Swiss Franc',
    'CAD' => 'Canadian Dollar',
    'AUD' => 'Australian Dollar',
    'NGN' => 'Nigerian Naira',
    'ZAR' => 'South African Rand',
    'INR' => 'Indian Rupee',
    'BRL' => 'Brazilian Real',
    'AED' => 'UAE Dirham',
    'SGD' => 'Singapore Dollar',
    'NZD' => 'New Zealand Dollar',
    'MXN' => 'Mexican Peso',
    'SEK' => 'Swedish Krona',
    'NOK' => 'Norwegian Krone',
    'DKK' => 'Danish Krone',
    'TRY' => 'Turkish Lira',
    'SAR' => 'Saudi Riyal',
    'EGP' => 'Egyptian Pound',
    'KES' => 'Kenyan Shilling',
    'GHS' => 'Ghanaian Cedi',
    'TZS' => 'Tanzanian Shilling'
];

// Currency flags
$currency_flags = [
    'USD' => '🇺🇸',
    'EUR' => '🇪🇺',
    'GBP' => '🇬🇧',
    'JPY' => '🇯🇵',
    'CNY' => '🇨🇳',
    'CHF' => '🇨🇭',
    'CAD' => '🇨🇦',
    'AUD' => '🇦🇺',
    'NGN' => '🇳🇬',
    'ZAR' => '🇿🇦',
    'INR' => '🇮🇳',
    'BRL' => '🇧🇷',
    'AED' => '🇦🇪',
    'SGD' => '🇸🇬',
    'NZD' => '🇳🇿',
    'MXN' => '🇲🇽',
    'SEK' => '🇸🇪',
    'NOK' => '🇳🇴',
    'DKK' => '🇩🇰',
    'TRY' => '🇹🇷',
    'SAR' => '🇸🇦',
    'EGP' => '🇪🇬',
    'KES' => '🇰🇪',
    'GHS' => '🇬🇭',
    'TZS' => '🇹🇿'
];

// Helper function for translations with fallback
function t($key, $default = '') {
    global $t;
    return $t[$key] ?? $default;
}

$form_data = []; // Initialize form data

// Handle currency conversion
$conversion_result = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'convert') {
        $from_currency = strtoupper(trim($_POST['from_currency'] ?? 'USD'));
        $to_currency = strtoupper(trim($_POST['to_currency'] ?? 'EUR'));
        $amount = floatval($_POST['amount'] ?? 0);
        
        $errors = array();
        
        if (!isset($exchange_rates[$from_currency])) {
            $errors[] = "Invalid source currency selected.";
        }
        if (!isset($exchange_rates[$to_currency])) {
            $errors[] = "Invalid target currency selected.";
        }
        if ($from_currency === $to_currency) {
            $errors[] = "Source and target currencies cannot be the same.";
        }
        if ($amount <= 0) {
            $errors[] = "Please enter a valid amount greater than 0.";
        } elseif ($amount > 1000000) {
            $errors[] = "Amount cannot exceed $1,000,000.00.";
        } elseif ($amount < 1) {
            $errors[] = "Minimum exchange amount is $1.00.";
        }
        
        if (empty($errors)) {
            $rate = $exchange_rates[$to_currency] / $exchange_rates[$from_currency];
            $converted_amount = $amount * $rate;
            $fee = $amount * 0.005;
            $total_deducted = $amount + $fee;
            
            $conversion_result = [
                'from_currency' => $from_currency,
                'to_currency' => $to_currency,
                'amount' => $amount,
                'converted_amount' => $converted_amount,
                'rate' => $rate,
                'fee' => $fee,
                'total_deducted' => $total_deducted,
                'from_name' => $currency_names[$from_currency],
                'to_name' => $currency_names[$to_currency],
                'from_flag' => $currency_flags[$from_currency],
                'to_flag' => $currency_flags[$to_currency]
            ];
            
            $_SESSION['conversion_result'] = $conversion_result;
            $_SESSION['success_message'] = "✅ Currency conversion calculated successfully!";
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        } else {
            $_SESSION['error_messages'] = $errors;
            $_SESSION['form_data'] = $_POST;
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        }
    } elseif ($action === 'request_pin') {
        $_SESSION['pending_exchange'] = [
            'from_currency' => $_POST['from_currency'] ?? '',
            'to_currency' => $_POST['to_currency'] ?? '',
            'amount' => floatval($_POST['amount'] ?? 0),
            'converted_amount' => floatval($_POST['converted_amount'] ?? 0),
            'rate' => floatval($_POST['rate'] ?? 0),
            'fee' => floatval($_POST['fee'] ?? 0),
            'total_deducted' => floatval($_POST['total_deducted'] ?? 0),
            'from_name' => $_POST['from_name'] ?? '',
            'to_name' => $_POST['to_name'] ?? '',
            'from_flag' => $_POST['from_flag'] ?? '',
            'to_flag' => $_POST['to_flag'] ?? ''
        ];
        header("Location: " . $_SERVER['PHP_SELF'] . "?step=pin");
        exit();
    } elseif ($action === 'exchange_now') {
        $entered_pin = trim($_POST['pin'] ?? '');
        $correct_pin = '2233';
        $pending_exchange = $_SESSION['pending_exchange'] ?? null;
        
        $errors = array();
        
        if (empty($entered_pin)) {
            $errors[] = "Please enter your PIN.";
        } elseif (!preg_match("/^[0-9]{4}$/", $entered_pin)) {
            $errors[] = "PIN must be exactly 4 digits.";
        } elseif ($entered_pin !== $correct_pin) {
            $errors[] = "Invalid PIN. Please try again.";
        }
        
        if (empty($errors) && $pending_exchange) {
            $success_message = "✅ Exchange of " . $pending_exchange['from_flag'] . " " . number_format($pending_exchange['amount'], 2) . " " . $pending_exchange['from_currency'] . 
                               " to " . $pending_exchange['to_flag'] . " " . number_format($pending_exchange['converted_amount'], 2) . " " . $pending_exchange['to_currency'] . 
                               " was successful!<br>
                               <small>Rate: 1 " . $pending_exchange['from_currency'] . " = " . number_format($pending_exchange['rate'], 4) . " " . $pending_exchange['to_currency'] . 
                               " | Fee: " . $pending_exchange['from_flag'] . " " . number_format($pending_exchange['fee'], 2) . "</small>";
            $_SESSION['success_message'] = $success_message;
            unset($_SESSION['pending_exchange']);
            unset($_SESSION['conversion_result']);
            header("Location: " . strtok($_SERVER['REQUEST_URI'], '?'));
            exit();
        } elseif (!empty($errors)) {
            $_SESSION['error_messages'] = $errors;
            header("Location: " . $_SERVER['PHP_SELF'] . "?step=pin");
            exit();
        } else {
            $errors[] = "Exchange session expired. Please try again.";
            $_SESSION['error_messages'] = $errors;
            header("Location: " . strtok($_SERVER['REQUEST_URI'], '?'));
            exit();
        }
    }
}

// Check for session messages
if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
} else {
    $success_message = '';
}

if (isset($_SESSION['error_messages'])) {
    $error_messages = $_SESSION['error_messages'];
    unset($_SESSION['error_messages']);
} else {
    $error_messages = [];
}

$form_data = $_SESSION['form_data'] ?? [];
unset($_SESSION['form_data']);

$conversion_result = $_SESSION['conversion_result'] ?? null;
$pending_exchange = $_SESSION['pending_exchange'] ?? null;

$show_pin_modal = isset($_GET['step']) && $_GET['step'] === 'pin' && isset($_SESSION['pending_exchange']);

// ===== DARK MODE - SESSION BASED (RELIABLE) =====
if (!isset($_SESSION['dark_mode'])) {
    if (isset($_COOKIE['wgDark']) && $_COOKIE['wgDark'] === 'true') {
        $_SESSION['dark_mode'] = true;
    } else {
        $_SESSION['dark_mode'] = false;
    }
}
$dark_mode_class = $_SESSION['dark_mode'] ? 'dark-mode' : '';
$toggle_label = $_SESSION['dark_mode'] ? 'Dark' : 'Light';
// ===== END DARK MODE PHP CHECK =====
?>
<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>" class="<?php echo $dark_mode_class; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Merchant Bank · <?php echo t('exchange_title', 'Currency Exchange'); ?></title>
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

        .rate-display {
            background: linear-gradient(135deg, rgba(26,92,158,0.05), rgba(201,168,76,0.05));
            border-radius: 16px;
            padding: 1.5rem;
            text-align: center;
            border: 1px solid rgba(201,168,76,0.2);
        }
        .rate-display .rate-value {
            font-size: 2rem;
            font-weight: 700;
            color: #1a5c9e;
        }
        .rate-display .rate-label {
            font-size: 0.9rem;
            color: #6c757d;
        }
        body.dark-mode .rate-display .rate-value {
            color: #7eb8e6;
        }
        body.dark-mode .rate-display .rate-label {
            color: #a8b2c9;
        }
        body.dark-mode .rate-display {
            background: linear-gradient(135deg, rgba(26,92,158,0.1), rgba(201,168,76,0.1));
            border-color: rgba(201,168,76,0.2);
        }

        .result-box {
            background: #e8f5e9;
            border-radius: 16px;
            padding: 1.5rem;
            border: 2px solid #28a745;
        }
        body.dark-mode .result-box {
            background: #1a2a1a;
            border-color: #51cf66;
        }
        .result-box .result-amount {
            font-size: 2.5rem;
            font-weight: 700;
            color: #28a745;
        }
        body.dark-mode .result-box .result-amount {
            color: #51cf66;
        }

        .fee-box {
            background: #fff3e0;
            border-radius: 12px;
            padding: 1rem;
            border: 1px solid #ff9800;
        }
        body.dark-mode .fee-box {
            background: #2a1a1a;
            border-color: #ffa94d;
        }

        .currency-btn {
            padding: 0.5rem 1rem;
            border-radius: 30px;
            border: 2px solid #e9ecef;
            background: white;
            transition: all 0.3s ease;
            font-weight: 500;
            cursor: pointer;
        }
        .currency-btn:hover {
            border-color: #c9a84c;
            background: rgba(201,168,76,0.05);
            transform: translateY(-2px);
        }
        .currency-btn.active {
            border-color: #c9a84c;
            background: rgba(201,168,76,0.1);
        }
        body.dark-mode .currency-btn {
            background: #2a3448;
            border-color: #4a5a7a;
            color: #e0e4ed;
        }
        body.dark-mode .currency-btn:hover {
            border-color: #c9a84c;
            background: rgba(201,168,76,0.1);
        }
        body.dark-mode .currency-btn.active {
            border-color: #c9a84c;
            background: rgba(201,168,76,0.15);
        }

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
        body.dark-mode .pin-modal .modal-content { background: #1e2638 !important; border-color: #c9a84c; }
        body.dark-mode .pin-modal .modal-header { border-color: #c9a84c; }
        body.dark-mode .pin-modal .modal-footer { border-color: #c9a84c; }
        
        /* ===== DARK MODE TABLE FIX ===== */
        body.dark-mode .table {
            color: #e0e4ed;
        }
        body.dark-mode .table thead th {
            color: #e0e4ed;
            background-color: #1a2233;
            border-color: #2a3448;
        }
        body.dark-mode .table tbody td {
            color: #e0e4ed;
            border-color: #2a3448;
        }
        body.dark-mode .table tbody tr:hover {
            background-color: #252f44;
        }
        body.dark-mode .table tbody tr {
            background-color: #1e2638;
        }
        body.dark-mode .table tbody td .text-muted {
            color: #a8b2c9 !important;
        }
        body.dark-mode .table tbody td .text-success {
            color: #51cf66 !important;
        }
        body.dark-mode .table tbody td .text-danger {
            color: #ff6b6b !important;
        }
        body.dark-mode .table tbody td .fw-semibold {
            color: #e0e4ed !important;
        }
        /* ===== END DARK MODE TABLE FIX ===== */
        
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
            .rate-display .rate-value {
                font-size: 1.4rem;
            }
            .result-box .result-amount {
                font-size: 1.8rem;
            }
            .pin-input {
                width: 160px;
                font-size: 1.6rem;
                letter-spacing: 0.3rem;
            }
        }
        @media (max-width: 576px) { 
            .navbar-brand .bank-match { font-size: 1.2rem !important; }
            .rate-display .rate-value {
                font-size: 1.2rem;
            }
            .result-box .result-amount {
                font-size: 1.4rem;
            }
            .currency-btn {
                font-size: 0.8rem;
                padding: 0.3rem 0.6rem;
            }
            .pin-input {
                width: 140px;
                font-size: 1.4rem;
                letter-spacing: 0.2rem;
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
                <!-- Left: IMF Association -->
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="un-emblem-sm">🌍</span>
                    <span class="un-association"><?php echo t('un_association', 'IMF · International Monetary Fund'); ?></span>
                    <span class="sdg-badge"><?php echo t('sdg_partner', 'IMF Partner'); ?></span>
                    <span class="motto-text-top">✦ <?php echo t('banking_motto', 'Your future, our priority'); ?> ✦</span>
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
                    <li class="nav-item"><a class="nav-link active" href="exchange.php"><i class="bi bi-arrow-repeat me-1"></i> <?php echo t('nav_exchange', 'Exchange'); ?></a></li>
                    <li class="nav-item"><a class="nav-link" href="profile.php"><i class="bi bi-person-circle me-1"></i> <?php echo t('nav_profile', 'Profile'); ?></a></li>
                    <!-- LOGOUT BUTTON -->
                    <li class="nav-item">
                        <a class="btn btn-logout" href="logout.php">
                            <i class="bi bi-box-arrow-right me-1"></i> <?php echo t('nav_logout', 'Logout'); ?>
                        </a>
                    </li>
                    <!-- Language Selector -->
                    <li class="nav-item language-selector ms-2">
                        <select id="languageSelect" class="form-select-sm" aria-label="Language translator">
                            <?php 
                            foreach ($available_languages as $code => $name) {
                                $selected = ($code === $current_lang) ? 'selected' : '';
                                echo "<option value=\"$code\" $selected>$name</option>";
                            }
                            ?>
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
                <h4 class="fw-bold"><i class="bi bi-arrow-repeat text-un-gold me-2"></i> <span data-i18n="exchange_title"><?php echo t('exchange_title', 'Currency Exchange'); ?></span></h4>
                <p class="subtitle-text" data-i18n="exchange_subtitle"><?php echo t('exchange_subtitle', 'Exchange currencies with IMF partner rates'); ?></p>
            </div>
        </div>

        <div class="row g-4">
            <!-- Exchange Form -->
            <div class="col-lg-8 animate-on-load animate-on-load-delay-1">
                <div class="card card-shadow p-4">
                    <h6 class="fw-bold mb-3" data-i18n="convert_currency"><i class="bi bi-currency-exchange text-un-gold me-2"></i> <?php echo t('convert_currency', 'Convert Currency'); ?></h6>
                    
                    <!-- Popular Currency Quick Select -->
                    <div class="mb-4">
                        <label class="form-label fw-semibold small" data-i18n="popular_currencies"><?php echo t('popular_currencies', 'Popular Currencies'); ?></label>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach (['USD', 'EUR', 'GBP', 'JPY', 'NGN', 'KES', 'ZAR', 'AED'] as $code): ?>
                                <span class="currency-btn" onclick="setCurrency('<?php echo $code; ?>')">
                                    <?php echo $currency_flags[$code]; ?> <?php echo $code; ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" class="row g-4">
                        <input type="hidden" name="action" value="convert">
                        
                        <div class="col-md-5">
                            <label class="form-label fw-semibold" data-i18n="from_currency"><?php echo t('from_currency', 'From'); ?></label>
                            <select name="from_currency" id="fromCurrency" class="form-select currency-select" onchange="updateRate()">
                                <?php foreach ($exchange_rates as $code => $rate): ?>
                                    <option value="<?php echo $code; ?>" <?php echo ($code === ($form_data['from_currency'] ?? 'USD')) ? 'selected' : ''; ?>>
                                        <?php echo $currency_flags[$code]; ?> <?php echo $code; ?> - <?php echo $currency_names[$code]; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-2 text-center d-flex align-items-end justify-content-center pb-3">
                            <i class="bi bi-arrow-right fs-2 text-un-gold"></i>
                        </div>
                        
                        <div class="col-md-5">
                            <label class="form-label fw-semibold" data-i18n="to_currency"><?php echo t('to_currency', 'To'); ?></label>
                            <select name="to_currency" id="toCurrency" class="form-select currency-select" onchange="updateRate()">
                                <?php foreach ($exchange_rates as $code => $rate): ?>
                                    <option value="<?php echo $code; ?>" <?php echo ($code === ($form_data['to_currency'] ?? 'EUR')) ? 'selected' : ''; ?>>
                                        <?php echo $currency_flags[$code]; ?> <?php echo $code; ?> - <?php echo $currency_names[$code]; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-12">
                            <label class="form-label fw-semibold" data-i18n="enter_exchange_amount"><?php echo t('enter_exchange_amount', 'Enter Amount'); ?></label>
                            <input type="number" name="amount" class="form-control form-control-lg" placeholder="<?php echo t('enter_exchange_amount', 'Enter Amount'); ?>" 
                                   min="1" max="1000000" step="0.01" 
                                   value="<?php echo htmlspecialchars($form_data['amount'] ?? '100.00'); ?>" required>
                            <small class="text-muted">Minimum: $1.00 | Maximum: $1,000,000.00</small>
                        </div>
                        
                        <div class="col-12">
                            <button type="submit" class="btn btn-un-primary w-100 py-3" data-i18n="calculate">
                                <i class="bi bi-calculator me-2"></i> <?php echo t('calculate', 'Calculate'); ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Right Panel -->
            <div class="col-lg-4 animate-on-load animate-on-load-delay-2">
                <!-- Live Rate Display -->
                <div class="card card-shadow p-4 mb-4">
                    <h6 class="fw-bold mb-3" data-i18n="current_rate"><i class="bi bi-graph-up-arrow text-un-gold me-2"></i> <?php echo t('current_rate', 'Current Rate'); ?></h6>
                    <div class="rate-display">
                        <div class="rate-label" id="rateLabel">1 USD =</div>
                        <div class="rate-value" id="rateValue">
                            <?php 
                                $from = $form_data['from_currency'] ?? 'USD';
                                $to = $form_data['to_currency'] ?? 'EUR';
                                $rate = $exchange_rates[$to] / $exchange_rates[$from];
                                echo number_format($rate, 4);
                            ?>
                        </div>
                        <div class="rate-label" id="ratePair">
                            <?php echo $currency_flags[$from] . ' ' . $from; ?> → <?php echo $currency_flags[$to] . ' ' . $to; ?>
                        </div>
                    </div>
                </div>

                <!-- Exchange Info -->
                <div class="card card-shadow p-4">
                    <h6 class="fw-bold mb-3" data-i18n="exchange_info"><i class="bi bi-info-circle text-un-gold me-2"></i> <?php echo t('exchange_info', 'Exchange Info'); ?></h6>
                    <div class="d-flex flex-column gap-3">
                        <div class="d-flex align-items-start gap-3">
                            <i class="bi bi-clock text-un-gold fs-5 mt-1"></i>
                            <div>
                                <strong data-i18n="real_time_rates"><?php echo t('real_time_rates', 'Real-Time Rates'); ?></strong>
                                <p class="text-muted small mb-0" data-i18n="rates_update"><?php echo t('rates_update', 'Rates update every 5 minutes'); ?></p>
                            </div>
                        </div>
                        <div class="d-flex align-items-start gap-3">
                            <i class="bi bi-percent text-un-gold fs-5 mt-1"></i>
                            <div>
                                <strong data-i18n="un_fee"><?php echo t('un_fee', 'IMF Fee'); ?></strong>
                                <p class="text-muted small mb-0">Only 0.5% transaction fee for IMF partners</p>
                            </div>
                        </div>
                        <div class="d-flex align-items-start gap-3">
                            <i class="bi bi-shield-check text-un-gold fs-5 mt-1"></i>
                            <div>
                                <strong data-i18n="secure_transactions"><?php echo t('secure_transactions', 'Secure Transactions'); ?></strong>
                                <p class="text-muted small mb-0">All exchanges are encrypted and secure</p>
                            </div>
                        </div>
                        <div class="d-flex align-items-start gap-3">
                            <i class="bi bi-globe text-un-gold fs-5 mt-1"></i>
                            <div>
                                <strong data-i18n="worldwide_support"><?php echo t('worldwide_support', 'Worldwide Support'); ?></strong>
                                <p class="text-muted small mb-0">Exchange between 25+ currencies</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Conversion Result -->
        <?php if ($conversion_result): ?>
            <div class="row mt-4 animate-on-load animate-on-load-delay-3">
                <div class="col-12">
                    <div class="card card-shadow p-4">
                        <h6 class="fw-bold mb-3" data-i18n="conversion_result"><i class="bi bi-check-circle text-success me-2"></i> <?php echo t('conversion_result', 'Conversion Result'); ?></h6>
                        <div class="row g-4 align-items-center">
                            <div class="col-md-4 text-center">
                                <div>
                                    <div class="text-muted small" data-i18n="amount"><?php echo t('amount', 'Amount'); ?></div>
                                    <div class="fw-bold fs-2">
                                        <?php echo $currency_flags[$conversion_result['from_currency']]; ?> 
                                        <?php echo number_format($conversion_result['amount'], 2); ?> 
                                        <?php echo $conversion_result['from_currency']; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-2 text-center">
                                <i class="bi bi-arrow-right fs-1 text-un-gold"></i>
                            </div>
                            <div class="col-md-4 text-center">
                                <div>
                                    <div class="text-muted small" data-i18n="converted_amount"><?php echo t('converted_amount', 'Converted Amount'); ?></div>
                                    <div class="fw-bold fs-2 text-success">
                                        <?php echo $currency_flags[$conversion_result['to_currency']]; ?> 
                                        <?php echo number_format($conversion_result['converted_amount'], 2); ?> 
                                        <?php echo $conversion_result['to_currency']; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-2 text-center">
                                <div class="result-box p-3">
                                    <div class="small text-muted" data-i18n="rate"><?php echo t('rate', 'Rate'); ?></div>
                                    <div class="fw-bold fs-5">
                                        1 <?php echo $conversion_result['from_currency']; ?> = 
                                        <?php echo number_format($conversion_result['rate'], 4); ?> 
                                        <?php echo $conversion_result['to_currency']; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <div class="fee-box">
                                            <div class="d-flex justify-content-between">
                                                <span class="text-muted" data-i18n="transaction_fee"><?php echo t('transaction_fee', 'Transaction Fee'); ?></span>
                                                <span class="fw-semibold text-warning">
                                                    <?php echo $currency_flags[$conversion_result['from_currency']]; ?> 
                                                    <?php echo number_format($conversion_result['fee'], 2); ?>
                                                </span>
                                            </div>
                                            <div class="d-flex justify-content-between mt-1">
                                                <span class="text-muted" data-i18n="total_deducted"><?php echo t('total_deducted', 'Total Deducted'); ?></span>
                                                <span class="fw-bold">
                                                    <?php echo $currency_flags[$conversion_result['from_currency']]; ?> 
                                                    <?php echo number_format($conversion_result['total_deducted'], 2); ?>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="d-flex gap-2 justify-content-end">
                                            <button class="btn btn-un-outline" onclick="window.location.href='exchange.php'" data-i18n="new_conversion">
                                                <i class="bi bi-arrow-repeat me-1"></i> <?php echo t('new_conversion', 'New Conversion'); ?>
                                            </button>
                                            <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" style="display:inline;">
                                                <input type="hidden" name="action" value="request_pin">
                                                <input type="hidden" name="from_currency" value="<?php echo $conversion_result['from_currency']; ?>">
                                                <input type="hidden" name="to_currency" value="<?php echo $conversion_result['to_currency']; ?>">
                                                <input type="hidden" name="amount" value="<?php echo $conversion_result['amount']; ?>">
                                                <input type="hidden" name="converted_amount" value="<?php echo $conversion_result['converted_amount']; ?>">
                                                <input type="hidden" name="rate" value="<?php echo $conversion_result['rate']; ?>">
                                                <input type="hidden" name="fee" value="<?php echo $conversion_result['fee']; ?>">
                                                <input type="hidden" name="total_deducted" value="<?php echo $conversion_result['total_deducted']; ?>">
                                                <input type="hidden" name="from_name" value="<?php echo $conversion_result['from_name']; ?>">
                                                <input type="hidden" name="to_name" value="<?php echo $conversion_result['to_name']; ?>">
                                                <input type="hidden" name="from_flag" value="<?php echo $conversion_result['from_flag']; ?>">
                                                <input type="hidden" name="to_flag" value="<?php echo $conversion_result['to_flag']; ?>">
                                                <button type="submit" class="btn btn-un-primary" data-i18n="exchange_now">
                                                    <i class="bi bi-check-circle me-1"></i> <?php echo t('exchange_now', 'Exchange Now'); ?>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Currency Rates Table -->
        <div class="row mt-4 animate-on-load animate-on-load-delay-4">
            <div class="col-12">
                <div class="card card-shadow p-4">
                    <h6 class="fw-bold mb-3" data-i18n="exchange_rate_table"><i class="bi bi-table text-un-gold me-2"></i> <?php echo t('exchange_rate_table', 'Exchange Rates'); ?></h6>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="bg-un-light">
                                <tr>
                                    <th data-i18n="currency"><?php echo t('currency', 'Currency'); ?></th>
                                    <th data-i18n="currency_code"><?php echo t('currency_code', 'Code'); ?></th>
                                    <th data-i18n="rate"><?php echo t('rate', 'Rate'); ?></th>
                                    <th data-i18n="change"><?php echo t('change', 'Change'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $base_currency = 'USD';
                                $display_count = 0;
                                foreach ($exchange_rates as $code => $rate):
                                    if ($code === $base_currency) continue;
                                    $display_count++;
                                    if ($display_count > 10) break;
                                ?>
                                    <tr>
                                        <td><?php echo $currency_flags[$code]; ?> <?php echo $currency_names[$code]; ?></td>
                                        <td><strong><?php echo $code; ?></strong></td>
                                        <td><?php echo number_format($rate, 4); ?></td>
                                        <td>
                                            <?php 
                                            $change = rand(-5, 10) / 100;
                                            $class = $change >= 0 ? 'text-success' : 'text-danger';
                                            $icon = $change >= 0 ? 'bi-arrow-up' : 'bi-arrow-down';
                                            ?>
                                            <span class="<?php echo $class; ?>">
                                                <i class="bi <?php echo $icon; ?>"></i>
                                                <?php echo number_format($change, 2); ?>%
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <small class="text-muted" data-i18n="rates_update"><?php echo t('rates_update', 'Rates update every 5 minutes'); ?></small>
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

    <?php if ($show_pin_modal && $pending_exchange): ?>
        <div class="modal show d-block pin-modal" id="pinModal" tabindex="-1" role="dialog" style="background: rgba(0,0,0,0.5);" aria-hidden="false">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content" style="animation: fadeSlideUp 0.5s ease;">
                    <div class="modal-header">
                        <h6 class="modal-title fw-bold" data-i18n="enter_pin_exchange">
                            <i class="bi bi-shield-lock text-un-gold me-2"></i> <?php echo t('enter_pin_exchange', 'Enter PIN to Confirm Exchange'); ?>
                        </h6>
                        <a href="<?php echo strtok($_SERVER['REQUEST_URI'], '?'); ?>" class="btn-close"></a>
                    </div>
                    <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                        <input type="hidden" name="action" value="exchange_now">
                        <div class="modal-body">
                            <div class="text-center">
                                <div class="mb-3">
                                    <div style="width: 70px; height: 70px; background: rgba(26,92,158,0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto; border: 2px solid #c9a84c;">
                                        <i class="bi bi-arrow-repeat fs-1 text-un-gold"></i>
                                    </div>
                                </div>
                                <h5 class="fw-bold mb-2" data-i18n="confirm_exchange"><?php echo t('confirm_exchange', 'Confirm Exchange'); ?></h5>
                                <div class="bg-un-light p-3 rounded-4 mb-3">
                                    <div class="d-flex justify-content-between">
                                        <span class="text-muted" data-i18n="from_currency"><?php echo t('from_currency', 'From'); ?></span>
                                        <span><?php echo $pending_exchange['from_flag']; ?> <?php echo number_format($pending_exchange['amount'], 2); ?> <?php echo $pending_exchange['from_currency']; ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between">
                                        <span class="text-muted" data-i18n="to_currency"><?php echo t('to_currency', 'To'); ?></span>
                                        <span class="fw-bold text-success"><?php echo $pending_exchange['to_flag']; ?> <?php echo number_format($pending_exchange['converted_amount'], 2); ?> <?php echo $pending_exchange['to_currency']; ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between">
                                        <span class="text-muted" data-i18n="rate"><?php echo t('rate', 'Rate'); ?></span>
                                        <span>1 <?php echo $pending_exchange['from_currency']; ?> = <?php echo number_format($pending_exchange['rate'], 4); ?> <?php echo $pending_exchange['to_currency']; ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between">
                                        <span class="text-muted" data-i18n="transaction_fee"><?php echo t('transaction_fee', 'Fee'); ?></span>
                                        <span class="text-warning"><?php echo $pending_exchange['from_flag']; ?> <?php echo number_format($pending_exchange['fee'], 2); ?></span>
                                    </div>
                                </div>
                                <p class="text-muted small" data-i18n="enter_pin"><?php echo t('enter_pin', 'Enter your 4-digit PIN to confirm.'); ?></p>
                                <input type="password" name="pin" class="pin-input" placeholder="****" maxlength="4" pattern="[0-9]{4}" inputmode="numeric" autofocus required>
                                <?php if (!empty($error_messages)): ?>
                                    <div class="alert alert-danger mt-3">
                                        <?php foreach ($error_messages as $error): ?>
                                            <small><?php echo $error; ?></small>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <a href="<?php echo strtok($_SERVER['REQUEST_URI'], '?'); ?>" class="btn btn-un-outline" data-i18n="cancel">
                                <i class="bi bi-arrow-left me-1"></i> <?php echo t('cancel', 'Cancel'); ?>
                            </a>
                            <button type="submit" class="btn btn-un-gold" data-i18n="exchange_now">
                                <i class="bi bi-check-circle me-1"></i> <?php echo t('exchange_now', 'Exchange Now'); ?>
                            </button>
                        </div>
                    </form>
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

            setTimeout(function() {
                const alerts = document.querySelectorAll('.alert');
                alerts.forEach(function(alert) {
                    const bsAlert = new bootstrap.Alert(alert);
                    setTimeout(function() {
                        bsAlert.close();
                    }, 5000);
                });
            }, 1000);

            const pinInput = document.querySelector('.pin-input');
            if (pinInput) {
                setTimeout(function() {
                    pinInput.focus();
                }, 500);
                pinInput.addEventListener('input', function(e) {
                    this.value = this.value.replace(/\D/g, '');
                    if (this.value.length === 4) {
                        this.form.submit();
                    }
                });
            }
        })();

        function updateRate() {
            const fromSelect = document.getElementById('fromCurrency');
            const toSelect = document.getElementById('toCurrency');
            const rateDisplay = document.getElementById('rateValue');
            const rateLabel = document.getElementById('rateLabel');
            const ratePair = document.getElementById('ratePair');
            
            if (fromSelect && toSelect) {
                const from = fromSelect.value;
                const to = toSelect.value;
                
                const rates = {
                    <?php 
                    $rate_pairs = [];
                    foreach ($exchange_rates as $code => $rate) {
                        $rate_pairs[] = "'$code': $rate";
                    }
                    echo implode(', ', $rate_pairs);
                    ?>
                };
                
                const rate = rates[to] / rates[from];
                rateDisplay.textContent = rate.toFixed(4);
                rateLabel.textContent = `1 ${from} =`;
                ratePair.textContent = `${getFlag(from)} ${from} → ${getFlag(to)} ${to}`;
            }
        }

        function getFlag(code) {
            const flags = {
                <?php 
                $flag_pairs = [];
                foreach ($currency_flags as $code => $flag) {
                    $flag_pairs[] = "'$code': '$flag'";
                }
                echo implode(', ', $flag_pairs);
                ?>
            };
            return flags[code] || '🌍';
        }

        function setCurrency(code) {
            const fromSelect = document.getElementById('fromCurrency');
            const toSelect = document.getElementById('toCurrency');
            
            if (fromSelect && fromSelect.value === code) {
                const options = fromSelect.options;
                for (let i = 0; i < options.length; i++) {
                    if (options[i].value !== code) {
                        fromSelect.value = options[i].value;
                        break;
                    }
                }
            }
            
            if (toSelect) {
                toSelect.value = code;
            }
            
            updateRate();
            
            document.querySelectorAll('.currency-btn').forEach(btn => {
                btn.classList.remove('active');
                if (btn.textContent.trim().includes(code)) {
                    btn.classList.add('active');
                }
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
            updateRate();
        });
    </script>
</body>
</html>