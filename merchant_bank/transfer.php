<?php
session_start();

// ===== Include language =====
require_once 'language.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'user_store.php';

// If NOT logged in, redirect to login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// ===== DARK MODE =====
if (!isset($_SESSION['dark_mode'])) {
    if (isset($_COOKIE['wgDark']) && $_COOKIE['wgDark'] === 'true') {
        $_SESSION['dark_mode'] = true;
    } else {
        $_SESSION['dark_mode'] = false;
    }
}
$dark_mode_class = $_SESSION['dark_mode'] ? 'dark-mode' : '';

// ===== Load actual user balance =====
$user_data = loadAllUsersFromDatabase();

$user_id = $_SESSION['user_id'] ?? null;
$user_info = [];

if ($user_id && isset($user_data[$user_id])) {
    $user_info = $user_data[$user_id];
}

$display_name = $_SESSION['user_name'] ?? ($user_info['first_name'] ?? 'User') . ' ' . ($user_info['last_name'] ?? '');
$display_account = $user_info['account_number'] ?? '**** 8842';
$display_balance = number_format($user_info['balance'] ?? 0, 2);
$display_account_type = $user_info['account_type'] ?? 'Standard Checking';

// ===== CURRENCY CONFIGURATION =====
$currencies = [
    // Major Global Currencies
    'USD' => ['symbol' => '$', 'name' => 'US Dollar', 'country' => 'United States'],
    'EUR' => ['symbol' => '€', 'name' => 'Euro', 'country' => 'European Union'],
    'GBP' => ['symbol' => '£', 'name' => 'British Pound', 'country' => 'United Kingdom'],
    'JPY' => ['symbol' => '¥', 'name' => 'Japanese Yen', 'country' => 'Japan'],
    'CHF' => ['symbol' => 'Fr', 'name' => 'Swiss Franc', 'country' => 'Switzerland'],
    'CAD' => ['symbol' => 'C$', 'name' => 'Canadian Dollar', 'country' => 'Canada'],
    'AUD' => ['symbol' => 'A$', 'name' => 'Australian Dollar', 'country' => 'Australia'],
    'NZD' => ['symbol' => 'NZ$', 'name' => 'New Zealand Dollar', 'country' => 'New Zealand'],
    // Asian Currencies
    'CNY' => ['symbol' => '¥', 'name' => 'Chinese Yuan', 'country' => 'China'],
    'INR' => ['symbol' => '₹', 'name' => 'Indian Rupee', 'country' => 'India'],
    'KRW' => ['symbol' => '₩', 'name' => 'South Korean Won', 'country' => 'South Korea'],
    'SGD' => ['symbol' => 'S$', 'name' => 'Singapore Dollar', 'country' => 'Singapore'],
    'HKD' => ['symbol' => 'HK$', 'name' => 'Hong Kong Dollar', 'country' => 'Hong Kong'],
    'MYR' => ['symbol' => 'RM', 'name' => 'Malaysian Ringgit', 'country' => 'Malaysia'],
    'THB' => ['symbol' => '฿', 'name' => 'Thai Baht', 'country' => 'Thailand'],
    'IDR' => ['symbol' => 'Rp', 'name' => 'Indonesian Rupiah', 'country' => 'Indonesia'],
    'PHP' => ['symbol' => '₱', 'name' => 'Philippine Peso', 'country' => 'Philippines'],
    'VND' => ['symbol' => '₫', 'name' => 'Vietnamese Dong', 'country' => 'Vietnam'],
    // Middle Eastern
    'AED' => ['symbol' => 'د.إ', 'name' => 'UAE Dirham', 'country' => 'UAE'],
    'SAR' => ['symbol' => '﷼', 'name' => 'Saudi Riyal', 'country' => 'Saudi Arabia'],
    'QAR' => ['symbol' => '﷼', 'name' => 'Qatari Riyal', 'country' => 'Qatar'],
    'KWD' => ['symbol' => 'د.ك', 'name' => 'Kuwaiti Dinar', 'country' => 'Kuwait'],
    'BHD' => ['symbol' => 'ب.د', 'name' => 'Bahraini Dinar', 'country' => 'Bahrain'],
    'OMR' => ['symbol' => 'ر.ع.', 'name' => 'Omani Rial', 'country' => 'Oman'],
    // African
    'ZAR' => ['symbol' => 'R', 'name' => 'South African Rand', 'country' => 'South Africa'],
    'NGN' => ['symbol' => '₦', 'name' => 'Nigerian Naira', 'country' => 'Nigeria'],
    'KES' => ['symbol' => 'KSh', 'name' => 'Kenyan Shilling', 'country' => 'Kenya'],
    'EGP' => ['symbol' => '£', 'name' => 'Egyptian Pound', 'country' => 'Egypt'],
    'GHS' => ['symbol' => '₵', 'name' => 'Ghanaian Cedi', 'country' => 'Ghana'],
    'TZS' => ['symbol' => 'TSh', 'name' => 'Tanzanian Shilling', 'country' => 'Tanzania'],
    'UGX' => ['symbol' => 'USh', 'name' => 'Ugandan Shilling', 'country' => 'Uganda'],
    'ZMW' => ['symbol' => 'ZK', 'name' => 'Zambian Kwacha', 'country' => 'Zambia'],
    'MZN' => ['symbol' => 'MT', 'name' => 'Mozambican Metical', 'country' => 'Mozambique'],
    'AOA' => ['symbol' => 'Kz', 'name' => 'Angolan Kwanza', 'country' => 'Angola'],
    // Latin American
    'MXN' => ['symbol' => '$', 'name' => 'Mexican Peso', 'country' => 'Mexico'],
    'BRL' => ['symbol' => 'R$', 'name' => 'Brazilian Real', 'country' => 'Brazil'],
    'ARS' => ['symbol' => '$', 'name' => 'Argentine Peso', 'country' => 'Argentina'],
    'CLP' => ['symbol' => '$', 'name' => 'Chilean Peso', 'country' => 'Chile'],
    'COP' => ['symbol' => '$', 'name' => 'Colombian Peso', 'country' => 'Colombia'],
    'PEN' => ['symbol' => 'S/', 'name' => 'Peruvian Sol', 'country' => 'Peru'],
    'UYU' => ['symbol' => '$U', 'name' => 'Uruguayan Peso', 'country' => 'Uruguay'],
    // European non-Euro
    'SEK' => ['symbol' => 'kr', 'name' => 'Swedish Krona', 'country' => 'Sweden'],
    'NOK' => ['symbol' => 'kr', 'name' => 'Norwegian Krone', 'country' => 'Norway'],
    'DKK' => ['symbol' => 'kr', 'name' => 'Danish Krone', 'country' => 'Denmark'],
    'PLN' => ['symbol' => 'zł', 'name' => 'Polish Zloty', 'country' => 'Poland'],
    'CZK' => ['symbol' => 'Kč', 'name' => 'Czech Koruna', 'country' => 'Czech Republic'],
    'HUF' => ['symbol' => 'Ft', 'name' => 'Hungarian Forint', 'country' => 'Hungary'],
    'RON' => ['symbol' => 'lei', 'name' => 'Romanian Leu', 'country' => 'Romania'],
    'TRY' => ['symbol' => '₺', 'name' => 'Turkish Lira', 'country' => 'Turkey'],
    'RUB' => ['symbol' => '₽', 'name' => 'Russian Ruble', 'country' => 'Russia'],
    'UAH' => ['symbol' => '₴', 'name' => 'Ukrainian Hryvnia', 'country' => 'Ukraine'],
    // South Asian
    'PKR' => ['symbol' => '₨', 'name' => 'Pakistani Rupee', 'country' => 'Pakistan'],
    'BDT' => ['symbol' => '৳', 'name' => 'Bangladeshi Taka', 'country' => 'Bangladesh'],
    'LKR' => ['symbol' => 'Rs', 'name' => 'Sri Lankan Rupee', 'country' => 'Sri Lanka'],
    'NPR' => ['symbol' => 'Rs', 'name' => 'Nepalese Rupee', 'country' => 'Nepal'],
    'MMK' => ['symbol' => 'K', 'name' => 'Myanmar Kyat', 'country' => 'Myanmar'],
    'KHR' => ['symbol' => '៛', 'name' => 'Cambodian Riel', 'country' => 'Cambodia'],
    'LAK' => ['symbol' => '₭', 'name' => 'Lao Kip', 'country' => 'Laos'],
    'MOP' => ['symbol' => 'MOP$', 'name' => 'Macau Pataca', 'country' => 'Macau'],
    'TWD' => ['symbol' => 'NT$', 'name' => 'Taiwan Dollar', 'country' => 'Taiwan'],
];

// ===== Handle Transfer =====
$transfer_success = '';
$transfer_error = '';
$show_restriction_modal = false;
$show_admin_restriction_notice = false;
$transfer_receipt = null;
$user_transfer_restricted = !empty($user_info['transfer_restricted']);

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_SESSION['transfer_flash']) && is_array($_SESSION['transfer_flash'])) {
    $transfer_flash = $_SESSION['transfer_flash'];
    unset($_SESSION['transfer_flash']);

    $transfer_success = $transfer_flash['success'] ?? '';
    $transfer_error = $transfer_flash['error'] ?? '';
    $show_restriction_modal = ($transfer_flash['show_restriction_modal'] ?? false) === true;
    $show_admin_restriction_notice = ($transfer_flash['show_admin_restriction_notice'] ?? false) === true;
    $transfer_receipt = $transfer_flash['receipt'] ?? null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $account_name = trim($_POST['account_name'] ?? '');
    $bank_name = trim($_POST['bank_name'] ?? '');
    $account_number = trim($_POST['account_number'] ?? '');
    $amount = floatval($_POST['amount'] ?? 0);
    $country = trim($_POST['country'] ?? '');
    $swift_code = trim($_POST['swift_code'] ?? '');
    $routing_number = trim($_POST['routing_number'] ?? '');
    $currency = $_POST['currency'] ?? 'USD';
    $description = trim($_POST['description'] ?? '');
    $recipient = $account_name ?: $account_number ?: 'recipient';

    $transfer_success_count = (int) ($_SESSION['transfer_success_count'] ?? (!empty($_SESSION['transfer_first_success_used']) ? 1 : 0));

    if ($user_transfer_restricted) {
        $show_restriction_modal = true;
        $show_admin_restriction_notice = true;
    } elseif ($transfer_success_count < 20) {
        $user_info['balance'] -= $amount;
        $user_data[$user_id]['balance'] = $user_info['balance'];

        $currency_symbol = $currencies[$currency]['symbol'] ?? '$';
        $transfer_success = '✅ ' . sprintf(
            $t['transfer_success_message'] ?? '%s sent to %s successfully!',
            $currency_symbol . number_format($amount, 2),
            $recipient
        );
        $display_balance = number_format($user_info['balance'] ?? 0, 2);
        $sender_account = preg_replace('/\D/', '', (string) ($user_info['account_number'] ?? ''));
        $transfer_receipt = [
            'reference' => strtoupper(bin2hex(random_bytes(5))),
            'date' => date('F j, Y \a\t g:i A'),
            'sender' => $display_name,
            'sender_account' => '**** ' . substr($sender_account, -4),
            'recipient' => $recipient,
            'bank' => $bank_name,
            'recipient_account' => $account_number,
            'amount' => $currency_symbol . number_format($amount, 2) . ' ' . $currency,
            'description' => $description,
        ];
        if (!isset($user_data[$user_id]['transactions']) || !is_array($user_data[$user_id]['transactions'])) {
            $user_data[$user_id]['transactions'] = [];
        }
        $user_data[$user_id]['transactions'][] = [
            'id' => $transfer_receipt['reference'],
            'date' => date('Y-m-d H:i:s'),
            'description' => $description !== '' ? $description : 'Transfer to ' . $recipient,
            'type' => 'debit',
            'category' => 'Transfer',
            'amount' => $amount,
            'currency' => $currency,
            'balance' => (float) ($user_info['balance'] ?? 0),
            'reference' => $transfer_receipt['reference'],
            'status' => 'completed',
            'receipt' => $transfer_receipt,
        ];
        saveAllUsers($user_data);
        $_SESSION['transfer_success_count'] = $transfer_success_count + 1;
        $_SESSION['transfer_first_success_used'] = true;
    } else {
        $show_restriction_modal = true;
    }

    $_SESSION['transfer_flash'] = [
        'success' => $transfer_success,
        'error' => $transfer_error,
        'show_restriction_modal' => $show_restriction_modal,
        'show_admin_restriction_notice' => $show_admin_restriction_notice,
        'receipt' => $transfer_receipt,
    ];

    $redirect_url = $_SERVER['PHP_SELF'];
    if (isset($_GET['lang'])) {
        $redirect_url .= '?lang=' . rawurlencode((string) $_GET['lang']);
    }
    header('Location: ' . $redirect_url, true, 303);
    exit();
}

function saveAllUsers($users) {
    saveAllUsersToDatabase($users);
}
?>
<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>" class="<?php echo $dark_mode_class; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $t['transfer_title'] ?? 'Transfer Money'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="footer-responsive.css">
    <link rel="stylesheet" href="topbar-responsive.css">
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
        body.dark-mode { background: #121826; color: #e0e4ed; }
        
        .bg-un-deep { background-color: #0a2f5a; }
        .bg-un-blue { background-color: #1a5c9e; }
        .text-un-gold { color: #c9a84c; }
        .btn-un-primary { background: #1a5c9e; border: none; color: #fff; }
        .btn-un-primary:hover { background: #0f4a7a; color: #fff; }
        .btn-un-gold { background: #c9a84c; border: none; color: #0a2f5a; font-weight: 600; }
        .btn-un-gold:hover { background: #b3923a; color: #0a2f5a; }
        .card-shadow { box-shadow: 0 10px 30px rgba(10, 47, 90, 0.08); border: none; border-radius: 24px; }
        body.dark-mode .card-shadow { background: #1e2638; color: #e0e4ed; box-shadow: 0 10px 30px rgba(0,0,0,0.4); }
        
        .navbar-brand img { height: 44px; }
        .navbar-brand .bank-match { font-size: 1.5rem !important; font-weight: 700 !important; color: #c9a84c !important; background: transparent !important; -webkit-text-fill-color: #c9a84c !important; letter-spacing: 0; margin-left: 0; padding: 0; line-height: 1.2; }
        .footer-un { border-top: 3px solid #c9a84c; background: #f0f4fa; }
        body.dark-mode .footer-un { background: #121826; }
        
        .un-emblem-sm { width: 36px; height: 36px; background: #1a5c9e; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-size: 18px; font-weight: 700; border: 2px solid #c9a84c; }
        
        .balance-amount { font-size: 2.4rem; font-weight: 700; color: #0a2f5a; letter-spacing: -0.5px; }
        body.dark-mode .balance-amount { color: #f0f4fa; }
        
        /* ===== FIX: Account number in dark mode ===== */
        .account-number {
            color: #0a2f5a;
            font-weight: 700;
        }
        body.dark-mode .account-number {
            color: #e0e4ed !important;
        }
        /* ===== END FIX ===== */
        
        .toggle-switch { position: relative; width: 52px; height: 28px; background: #ced4da; border-radius: 30px; cursor: pointer; flex-shrink: 0; }
        .toggle-switch .slider { position: absolute; top: 3px; left: 3px; width: 22px; height: 22px; background: white; border-radius: 50%; box-shadow: 0 2px 4px rgba(0,0,0,0.2); }
        body.dark-mode .toggle-switch { background: #4a5a7a; }
        body.dark-mode .toggle-switch .slider { transform: translateX(24px); background: #c9a84c; }
        .toggle-label { font-size: 0.85rem; font-weight: 500; margin-right: 8px; }
        
        .language-selector select {
            border-radius: 40px; background: white; padding: 0.4rem 2.2rem 0.4rem 1.2rem;
            border: 1px solid #ced4da; font-weight: 500; color: #1a3b5e;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%231a5c9e' class='bi bi-chevron-down' viewBox='0 0 16 16'%3E%3Cpath fill-rule='evenodd' d='M1.646 4.646a.5.5 0 0 1 .708 0L8 10.293l5.646-5.647a.5.5 0 0 1 .708.708l-6 6a.5.5 0 0 1-.708 0l-6-6a.5.5 0 0 1 0-.708z'/%3E%3C/svg%3E");
            background-repeat: no-repeat; background-position: right 1rem center; background-size: 14px;
            transition: all 0.3s ease;
        }
        .language-selector select:focus { border-color: #c9a84c; box-shadow: 0 0 0 4px rgba(201,168,76,0.25); outline: none; }
        body.dark-mode .language-selector select { background-color: #2a3448; color: #e0e4ed; border-color: #4a5a7a; }
        body.dark-mode .language-selector select:focus { border-color: #c9a84c; box-shadow: 0 0 0 4px rgba(201,168,76,0.25); }
        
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
        .btn-logout i { color: #ffffff !important; }
        body.dark-mode .btn-logout { background: #dc3545 !important; color: #ffffff !important; }
        body.dark-mode .btn-logout:hover { background: #c82333 !important; color: #ffffff !important; }
        
        .processing-alert {
            background: linear-gradient(135deg, rgba(40, 167, 69, 0.14), rgba(12, 99, 55, 0.14));
            border: 1px solid rgba(40, 167, 69, 0.25);
            color: #166534;
            font-weight: 600;
        }
        body.dark-mode .processing-alert {
            color: #dff7e8;
            border-color: rgba(40, 167, 69, 0.35);
            background: linear-gradient(135deg, rgba(40, 167, 69, 0.16), rgba(12, 99, 55, 0.16));
        }
        .processing-flash-wrap {
            display: flex;
            justify-content: center;
            margin-top: 0.4rem;
        }
        .processing-flash-dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            margin: 0 5px;
            animation: processingFlash 1.2s ease-in-out infinite;
            opacity: 0.8;
        }
        .processing-flash-dot:nth-child(1) { background: #28a745; }
        .processing-flash-dot:nth-child(2) { background: #20c997; animation-delay: 0.2s; }
        .processing-flash-dot:nth-child(3) { background: #8fd19e; animation-delay: 0.4s; }
        body.dark-mode .processing-flash-dot:nth-child(1) { background: #4ade80; }
        body.dark-mode .processing-flash-dot:nth-child(2) { background: #34d399; }
        body.dark-mode .processing-flash-dot:nth-child(3) { background: #bbf7d0; }
        @keyframes processingFlash {
            0%, 80%, 100% { transform: scale(0.8); opacity: 0.4; }
            40% { transform: scale(1.2); opacity: 1; }
        }
        
        .form-control, .form-select {
            border-radius: 14px;
            padding: 0.85rem 1.2rem;
            border: 2px solid #e8edf5;
            background: #ffffff;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }
        .form-control:focus, .form-select:focus {
            border-color: #c9a84c;
            box-shadow: 0 0 0 4px rgba(201, 168, 76, 0.15);
        }
        body.dark-mode .form-control,
        body.dark-mode .form-select {
            background: #2a3448;
            border-color: #3a4a5a;
            color: #e0e4ed;
        }
        body.dark-mode .form-control:focus,
        body.dark-mode .form-select:focus {
            background: #2a3448;
            border-color: #c9a84c;
            color: #e0e4ed;
        }
        body.dark-mode .form-control::placeholder { color: #6a7a8a; }
        body.dark-mode .form-label { color: #a8b2c9; }
        body.dark-mode .text-muted { color: #a8b2c9 !important; }
        body.dark-mode .page-title { color: #e0e4ed; }
        body.dark-mode .page-subtitle { color: #a8b2c9; }
        
        .page-title { color: #0a2f5a; font-weight: 700; font-size: 1.8rem; margin-bottom: 0.25rem; }
        .page-subtitle { color: #6c757d; font-size: 0.95rem; margin-bottom: 1.5rem; }
        
        .transfer-card { border-radius: 24px; padding: 2rem; }
        .transfer-card .input-group-text {
            background: #f8faff;
            border: 2px solid #e8edf5;
            border-right: none;
            border-radius: 14px 0 0 14px;
            color: #0a2f5a;
            font-weight: 600;
        }
        body.dark-mode .transfer-card .input-group-text {
            background: #2a3448;
            border-color: #3a4a5a;
            color: #e0e4ed;
        }
        
        .currency-select-wrapper {
            position: relative;
        }
        .currency-select-wrapper .currency-flag {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 1.2rem;
            z-index: 5;
            pointer-events: none;
        }
        .currency-select-wrapper .form-select {
            padding-left: 50px;
        }
        
        .balance-warning {
            background: rgba(220, 53, 69, 0.1);
            border-left: 4px solid #dc3545;
            padding: 0.75rem 1rem;
            border-radius: 8px;
            margin-top: 0.5rem;
        }
        body.dark-mode .balance-warning {
            background: rgba(220, 53, 69, 0.15);
        }

        .transfer-success-alert {
            background: linear-gradient(135deg, rgba(40, 167, 69, 0.12), rgba(201, 168, 76, 0.12));
            border: 1px solid rgba(40, 167, 69, 0.24);
            border-left: 5px solid #28a745;
            border-radius: 18px;
            padding: 1rem 1.1rem;
            box-shadow: 0 10px 24px rgba(40, 167, 69, 0.12);
            color: #166534;
        }
        .transfer-success-alert .alert-icon {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: rgba(40, 167, 69, 0.14);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            color: #28a745;
            flex-shrink: 0;
        }
        .transfer-success-alert .alert-title {
            font-weight: 700;
            font-size: 1rem;
            margin-bottom: 0.2rem;
        }
        .transfer-success-alert .alert-text {
            font-size: 0.95rem;
            color: #2f4f3f;
        }
        .transfer-receipt {
            --receipt-ink: #173b32;
            --receipt-muted: #718078;
            background: #fff;
            color: var(--receipt-ink);
            border: 1px solid #dce5df;
            border-radius: 20px;
            padding: clamp(1.1rem, 3vw, 2rem);
            box-shadow: 0 16px 40px rgba(24, 58, 50, 0.1);
            overflow: hidden;
        }
        .receipt-brandbar {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            padding-bottom: 1.25rem;
            margin-bottom: 1.25rem;
            border-bottom: 1px solid #e8eeea;
        }
        .receipt-brandbar img {
            width: 48px;
            height: 48px;
            object-fit: contain;
        }
        .receipt-bank-name {
            color: #183a32;
            font-size: 1.05rem;
            font-weight: 800;
            letter-spacing: 0.01em;
        }
        .receipt-bank-caption {
            color: var(--receipt-muted);
            font-size: 0.75rem;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }
        .receipt-content {
            display: grid;
            grid-template-columns: minmax(220px, 0.78fr) minmax(0, 1.5fr);
            border: 1px solid #e8eeea;
            border-radius: 16px;
            overflow: hidden;
        }
        .receipt-summary {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 280px;
            padding: 1.5rem;
            color: #f7f5ed;
            background: linear-gradient(150deg, #254b3f 0%, #173b32 58%, #102d27 100%);
        }
        .receipt-status {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            width: fit-content;
            padding: 0.4rem 0.7rem;
            border: 1px solid rgba(226, 202, 136, 0.36);
            border-radius: 999px;
            color: #ead89f;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }
        .receipt-summary-label {
            margin: 1.6rem 0 0.35rem;
            color: rgba(247, 245, 237, 0.72);
            font-size: 0.78rem;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }
        .receipt-summary-amount {
            margin: 0;
            color: #fff;
            font-size: clamp(1.55rem, 3vw, 2.15rem);
            font-weight: 750;
            line-height: 1.2;
            overflow-wrap: anywhere;
        }
        .receipt-summary-note {
            margin: 1rem 0 0;
            color: rgba(247, 245, 237, 0.78);
            font-size: 0.9rem;
            line-height: 1.6;
        }
        .receipt-reference {
            margin-top: 2rem;
            padding-top: 1rem;
            border-top: 1px solid rgba(255, 255, 255, 0.18);
        }
        .receipt-reference-label {
            display: block;
            margin-bottom: 0.3rem;
            color: rgba(247, 245, 237, 0.68);
            font-size: 0.7rem;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }
        .receipt-reference strong {
            color: #ead89f;
            font-size: 0.9rem;
            letter-spacing: 0.08em;
            overflow-wrap: anywhere;
        }
        .receipt-details {
            padding: 1.3rem 1.5rem;
        }
        .receipt-details-title {
            margin: 0 0 0.35rem;
            color: #183a32;
            font-size: 1rem;
            font-weight: 750;
        }
        .receipt-details-caption {
            margin-bottom: 0.6rem;
            color: var(--receipt-muted);
            font-size: 0.82rem;
        }
        .transfer-receipt-row {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            padding: 0.8rem 0;
            border-bottom: 1px solid #e8eeea;
        }
        .transfer-receipt-row > :first-child {
            flex: 0 0 34%;
            color: var(--receipt-muted);
            font-size: 0.83rem;
        }
        .transfer-receipt-row > :last-child {
            color: #243c33;
            font-size: 0.88rem;
        }
        .transfer-receipt-row:last-child { border-bottom: 0; }
        .transfer-receipt-row span:last-child { text-align: right; overflow-wrap: anywhere; }
        @media (max-width: 640px) {
            .receipt-content { grid-template-columns: 1fr; }
            .receipt-summary { min-height: 230px; }
            .receipt-details { padding: 1.1rem; }
            .transfer-receipt-row { gap: 0.65rem; }
            .transfer-receipt-row > :first-child { flex-basis: 30%; }
        }
        @media print {
            body * { visibility: hidden !important; }
            #transferReceipt, #transferReceipt * { visibility: visible !important; }
            #transferReceipt {
                position: absolute;
                inset: 0 auto auto 0;
                width: 100%;
                border: 0;
                border-radius: 0;
                padding: 0;
                box-shadow: none;
                background: #fff !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .receipt-content { grid-template-columns: 0.78fr 1.5fr; }
            .receipt-summary { min-height: 260px; }
            #receiptActions { display: none !important; }
            #receiptShareStatus { display: none !important; }
        }
        .transfer-success-alert .btn-close {
            filter: invert(0.3);
        }
        body.dark-mode .transfer-success-alert {
            background: linear-gradient(135deg, rgba(40, 167, 69, 0.16), rgba(201, 168, 76, 0.14));
            color: #e8f9ee;
            border-color: rgba(81, 207, 102, 0.3);
        }
        body.dark-mode .transfer-success-alert .alert-text {
            color: #dcefe2;
        }

        .restriction-modal .modal-content {
            background: linear-gradient(135deg, #ffffff 0%, #f9fbff 100%);
            color: #0a2f5a;
            border: 1px solid #e8edf5;
            border-radius: 24px;
            box-shadow: 0 20px 45px rgba(10, 47, 90, 0.15);
            overflow: hidden;
        }
        .restriction-modal .modal-header {
            background: linear-gradient(135deg, rgba(255, 193, 7, 0.16), rgba(201, 168, 76, 0.12));
            border-bottom: 1px solid rgba(201, 168, 76, 0.26);
            padding: 1.2rem 1.3rem 1rem;
        }
        .restriction-modal .modal-title {
            font-weight: 700;
            font-size: 1.05rem;
            color: #b45309;
        }
        .restriction-modal .modal-body {
            padding: 1.25rem 1.3rem 1rem;
        }
        .restriction-modal .modal-body p:first-of-type {
            font-size: 1rem;
            color: #0a2f5a;
            margin-bottom: 0.7rem;
        }
        .restriction-modal .modal-body p:last-of-type {
            color: #243447;
            line-height: 1.7;
            font-weight: 600;
        }
        body.dark-mode .restriction-modal .modal-body p:last-of-type {
            color: #fff8e1;
            font-weight: 700;
            text-shadow: 0 0 1px rgba(255,255,255,0.15);
        }
        .restriction-modal .modal-footer {
            padding: 0 1.3rem 1.2rem;
        }
        .restriction-modal .btn-un-primary {
            border-radius: 12px;
            padding: 0.7rem 1.1rem;
        }
        body.dark-mode .restriction-modal .modal-content {

            background: #1e2638;
            color: #e0e4ed;
            border-color: #3a4a5a;
        }
        body.dark-mode .restriction-modal .modal-header {
            background: rgba(255, 193, 7, 0.18) !important;
        }
        body.dark-mode .restriction-modal .modal-body {
            color: #e0e4ed;
        }
        body.dark-mode .restriction-modal .btn-close {
            filter: invert(1) grayscale(100%) brightness(200%);
        }
        
        @media (max-width: 576px) {
            .balance-amount { font-size: 1.8rem; }
            .navbar-brand .bank-match { font-size: 1.2rem !important; }
        }
    </style>
</head>
<body>

    <!-- TOP BAR -->
    <div class="bg-un-deep py-2 text-white top-bar" style="border-bottom: 2px solid #c9a84c;">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="un-emblem-sm">🌍</span>
                    <span class="un-association"><?php echo $t['un_association'] ?? 'IMF · International Monetary Fund'; ?></span>
                    <span class="sdg-badge"><?php echo $t['sdg_partner'] ?? 'IMF Partner'; ?></span>
                    <span class="motto-text-top">✦ <?php echo $t['banking_motto'] ?? 'Your future, our priority'; ?> ✦</span>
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
                <span class="toggle-label text-white-50 d-none d-sm-inline" id="toggleLabel"><?php echo $_SESSION['dark_mode'] ? 'Dark' : 'Light'; ?></span>
                <div class="toggle-switch" id="darkModeToggle" role="button" aria-label="Toggle dark mode">
                    <span class="slider"></span>
                </div>
            </div>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-2">
                    <li class="nav-item"><a class="nav-link" href="index.php"><i class="bi bi-house-door-fill me-1"></i> <?php echo $t['nav_dashboard'] ?? 'Dashboard'; ?></a></li>
                    <li class="nav-item"><a class="nav-link active" href="transfer.php"><i class="bi bi-arrow-left-right me-1"></i> <?php echo $t['nav_transfers'] ?? 'Transfers'; ?></a></li>
                    <li class="nav-item"><a class="nav-link" href="history.php"><i class="bi bi-clock-history me-1"></i> <?php echo $t['nav_history'] ?? 'History'; ?></a></li>
                    <li class="nav-item"><a class="nav-link" href="profile.php"><i class="bi bi-person-circle me-1"></i> <?php echo $t['nav_profile'] ?? 'Profile'; ?></a></li>
                    <li class="nav-item">
                        <a class="btn btn-logout" href="logout.php">
                            <i class="bi bi-box-arrow-right me-1"></i> <?php echo $t['nav_logout'] ?? 'Logout'; ?>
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
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <h2 class="page-title"><i class="bi bi-send-fill text-un-gold me-2"></i> <?php echo $t['transfer_title'] ?? 'Transfer Money'; ?></h2>
                <p class="page-subtitle"><?php echo $t['transfer_subtitle'] ?? 'Send money to anyone, anywhere in the world'; ?></p>
                
                <!-- Balance Summary -->
                <div class="card card-shadow p-4 mb-4">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <span class="text-muted"><?php echo $t['available'] ?? 'Available'; ?></span>
                            <h3 class="balance-amount">$<?php echo $display_balance; ?></h3>
                        </div>
                        <div class="col-md-4">
                            <span class="text-muted"><?php echo $t['account'] ?? 'Account'; ?></span>
                            <!-- ===== FIX: Use class instead of hardcoded color ===== -->
                            <h5 class="fw-bold account-number"><?php echo $display_account; ?></h5>
                            <span class="badge bg-success bg-opacity-10 text-success"><i class="bi bi-check-circle"></i> <?php echo $t['active'] ?? 'Active'; ?></span>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <span class="badge bg-un-gold text-dark p-2"><i class="bi bi-globe2 me-1"></i> <?php echo $t['un_global_partner'] ?? 'IMF Global Partner'; ?></span>
                        </div>
                    </div>
                </div>

                <!-- Transfer Form -->
                <div class="card card-shadow transfer-card">
                    <div class="card-body p-0">
                        <?php if ($transfer_success): ?>
                            <div class="transfer-success-alert alert-dismissible fade show" role="alert">
                                <div class="d-flex align-items-start gap-3">
                                    <div class="alert-icon">
                                        <i class="bi bi-check-circle-fill"></i>
                                    </div>
                                    <div class="flex-grow-1">
                                        <div class="alert-title"><?php echo $t['transfer_completed'] ?? 'Transfer completed successfully'; ?></div>
                                        <div class="alert-text"><?php echo htmlspecialchars($transfer_success, ENT_QUOTES, 'UTF-8'); ?></div>
                                    </div>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                </div>
                            </div>
                            <?php if ($transfer_receipt): ?>
                                <section
                                    class="transfer-receipt mb-4"
                                    id="transferReceipt"
                                    aria-labelledby="receiptTitle"
                                    data-share-title="<?php echo htmlspecialchars($t['receipt_title'] ?? 'Transfer receipt', ENT_QUOTES, 'UTF-8'); ?>"
                                    data-share-copied="<?php echo htmlspecialchars($t['receipt_share_copied'] ?? 'Receipt details copied. You can paste them into a message.', ENT_QUOTES, 'UTF-8'); ?>"
                                    data-share-unavailable="<?php echo htmlspecialchars($t['receipt_share_unavailable'] ?? 'Sharing is not available in this browser. Use Save / Print receipt to save a copy.', ENT_QUOTES, 'UTF-8'); ?>"
                                    data-share-failed="<?php echo htmlspecialchars($t['receipt_share_failed'] ?? 'Could not share the receipt. Please try again.', ENT_QUOTES, 'UTF-8'); ?>"
                                    data-save-success="<?php echo htmlspecialchars($t['receipt_file_saved'] ?? 'Receipt image downloaded.', ENT_QUOTES, 'UTF-8'); ?>"
                                    data-save-failed="<?php echo htmlspecialchars($t['receipt_file_save_failed'] ?? 'The receipt image could not be saved. Please try again.', ENT_QUOTES, 'UTF-8'); ?>">
                                    <h3 class="visually-hidden" id="receiptTitle"><?php echo $t['receipt_title'] ?? 'Transfer receipt'; ?></h3>
                                    <header class="receipt-brandbar">
                                        <img src="merchant-bank-logo.svg?v=12" alt="Merchant Bank logo">
                                        <div>
                                            <div class="receipt-bank-name">Merchant Bank</div>
                                            <div class="receipt-bank-caption"><?php echo $t['receipt_official'] ?? 'Official transfer receipt'; ?></div>
                                        </div>
                                    </header>
                                    <div class="receipt-content">
                                        <div class="receipt-summary">
                                            <div>
                                                <span class="receipt-status"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> <?php echo $t['receipt_payment_completed'] ?? 'Payment completed'; ?></span>
                                                <div class="receipt-summary-label"><?php echo $t['receipt_amount_sent'] ?? 'Amount sent'; ?></div>
                                                <div class="receipt-summary-amount"><?php echo htmlspecialchars($transfer_receipt['amount'], ENT_QUOTES, 'UTF-8'); ?></div>
                                                <p class="receipt-summary-note"><?php echo htmlspecialchars($t['receipt_success_note'] ?? 'Your transfer has been processed successfully.', ENT_QUOTES, 'UTF-8'); ?></p>
                                            </div>
                                            <div class="receipt-reference">
                                                <span class="receipt-reference-label"><?php echo $t['receipt_reference'] ?? 'Transaction reference'; ?></span>
                                                <strong><?php echo htmlspecialchars($transfer_receipt['reference'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                            </div>
                                        </div>
                                        <div class="receipt-details">
                                            <h4 class="receipt-details-title"><?php echo $t['receipt_details'] ?? 'Transfer details'; ?></h4>
                                            <div class="receipt-details-caption"><?php echo $t['receipt_details_caption'] ?? 'A summary of this completed transaction'; ?></div>
                                            <div class="transfer-receipt-row"><span><?php echo $t['receipt_date'] ?? 'Date'; ?></span><span><?php echo htmlspecialchars($transfer_receipt['date'], ENT_QUOTES, 'UTF-8'); ?></span></div>
                                            <div class="transfer-receipt-row"><span><?php echo $t['receipt_from'] ?? 'From'; ?></span><span><?php echo htmlspecialchars($transfer_receipt['sender'], ENT_QUOTES, 'UTF-8'); ?><br><?php echo htmlspecialchars($transfer_receipt['sender_account'], ENT_QUOTES, 'UTF-8'); ?></span></div>
                                            <div class="transfer-receipt-row"><span><?php echo $t['receipt_to'] ?? 'To'; ?></span><span><?php echo htmlspecialchars($transfer_receipt['recipient'], ENT_QUOTES, 'UTF-8'); ?><br><?php echo htmlspecialchars($transfer_receipt['bank'], ENT_QUOTES, 'UTF-8'); ?><br><?php echo $t['receipt_account_ending'] ?? 'Account ending'; ?> <?php echo htmlspecialchars(substr($transfer_receipt['recipient_account'], -4), ENT_QUOTES, 'UTF-8'); ?></span></div>
                                            <?php if ($transfer_receipt['description'] !== ''): ?>
                                                <div class="transfer-receipt-row"><span><?php echo $t['receipt_description'] ?? 'Description'; ?></span><span><?php echo htmlspecialchars($transfer_receipt['description'], ENT_QUOTES, 'UTF-8'); ?></span></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="d-flex flex-wrap gap-2 mt-4" id="receiptActions">
                                        <button type="button" class="btn btn-un-primary" id="saveReceiptButton"><i class="bi bi-download me-2"></i><?php echo htmlspecialchars($t['receipt_save_file'] ?? 'Save receipt', ENT_QUOTES, 'UTF-8'); ?></button>
                                        <button type="button" class="btn btn-un-outline" id="shareReceiptButton"><i class="bi bi-share me-2"></i><?php echo $t['receipt_share'] ?? 'Share receipt'; ?></button>
                                        <button type="button" class="btn btn-un-outline" id="cancelReceiptButton"><i class="bi bi-x-circle me-2"></i><?php echo htmlspecialchars($t['receipt_cancel'] ?? 'Cancel', ENT_QUOTES, 'UTF-8'); ?></button>
                                    </div>
                                    <div class="small text-muted mt-2" id="receiptShareStatus" role="status" aria-live="polite"></div>
                                </section>
                            <?php endif; ?>
                        <?php endif; ?>
                        
                        <?php if ($transfer_error): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo $transfer_error; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>

                        <div id="processingAlert" class="alert processing-alert d-none" role="status">
                            <div class="d-flex align-items-center justify-content-center gap-2">
                                <i class="bi bi-arrow-repeat me-1"></i>
                                <span><?php echo $t['transfer_processing'] ?? 'Processing transfer, please wait...'; ?></span>
                            </div>
                            <div class="processing-flash-wrap mt-2">
                                <span class="processing-flash-dot"></span>
                                <span class="processing-flash-dot"></span>
                                <span class="processing-flash-dot"></span>
                            </div>
                        </div>
                        
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label class="form-label fw-semibold"><i class="bi bi-person me-1"></i> <?php echo $t['transfer_account_name'] ?? 'Account Name'; ?></label>
                                <input type="text" name="account_name" class="form-control" placeholder="<?php echo $t['transfer_account_name_placeholder'] ?? 'Enter account name'; ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold"><i class="bi bi-bank me-1"></i> <?php echo $t['transfer_bank_name'] ?? 'Bank Name'; ?></label>
                                <input type="text" name="bank_name" class="form-control" placeholder="<?php echo $t['transfer_bank_name_placeholder'] ?? 'Enter bank name'; ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold"><i class="bi bi-credit-card-2-front me-1"></i> <?php echo $t['transfer_account_number'] ?? 'Account Number'; ?></label>
                                <input type="text" name="account_number" class="form-control" placeholder="<?php echo $t['transfer_account_number_placeholder'] ?? 'Enter account number'; ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label fw-semibold"><i class="bi bi-cash me-1"></i> <?php echo $t['transfer_amount'] ?? 'Amount'; ?></label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" name="amount" class="form-control" placeholder="<?php echo $t['transfer_amount_placeholder'] ?? '0.00'; ?>" min="0.01" max="1000000" step="0.01" required>
                                </div>
                                <small class="text-muted"><?php echo $t['transfer_amount_limit'] ?? 'Min: $0.01 | Max: $1,000,000.00'; ?></small>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold"><i class="bi bi-globe2 me-1"></i> <?php echo $t['transfer_country'] ?? 'Country'; ?></label>
                                <input type="text" name="country" class="form-control" placeholder="<?php echo $t['transfer_country_placeholder'] ?? 'Enter country'; ?>" required>
                            </div>
                            
                            <!-- Currency Selector -->
                            <div class="mb-3">
                                <label class="form-label fw-semibold"><i class="bi bi-currency-exchange me-1"></i> <?php echo $t['transfer_currency'] ?? 'Currency'; ?></label>
                                <div class="currency-select-wrapper">
                                    <span class="currency-flag">💱</span>
                                    <select name="currency" class="form-select" required>
                                        <optgroup label="🌍 Major Global Currencies">
                                            <option value="USD">🇺🇸 USD - US Dollar ($)</option>
                                            <option value="EUR">🇪🇺 EUR - Euro (€)</option>
                                            <option value="GBP">🇬🇧 GBP - British Pound (£)</option>
                                            <option value="JPY">🇯🇵 JPY - Japanese Yen (¥)</option>
                                            <option value="CHF">🇨🇭 CHF - Swiss Franc (Fr)</option>
                                            <option value="CAD">🇨🇦 CAD - Canadian Dollar (C$)</option>
                                            <option value="AUD">🇦🇺 AUD - Australian Dollar (A$)</option>
                                            <option value="NZD">🇳🇿 NZD - New Zealand Dollar (NZ$)</option>
                                        </optgroup>
                                        <optgroup label="🌏 Asian Currencies">
                                            <option value="CNY">🇨🇳 CNY - Chinese Yuan (¥)</option>
                                            <option value="INR">🇮🇳 INR - Indian Rupee (₹)</option>
                                            <option value="KRW">🇰🇷 KRW - South Korean Won (₩)</option>
                                            <option value="SGD">🇸🇬 SGD - Singapore Dollar (S$)</option>
                                            <option value="HKD">🇭🇰 HKD - Hong Kong Dollar (HK$)</option>
                                            <option value="MYR">🇲🇾 MYR - Malaysian Ringgit (RM)</option>
                                            <option value="THB">🇹🇭 THB - Thai Baht (฿)</option>
                                            <option value="IDR">🇮🇩 IDR - Indonesian Rupiah (Rp)</option>
                                            <option value="PHP">🇵🇭 PHP - Philippine Peso (₱)</option>
                                            <option value="VND">🇻🇳 VND - Vietnamese Dong (₫)</option>
                                            <option value="TWD">🇹🇼 TWD - Taiwan Dollar (NT$)</option>
                                        </optgroup>
                                        <optgroup label="🕌 Middle Eastern Currencies">
                                            <option value="AED">🇦🇪 AED - UAE Dirham (د.إ)</option>
                                            <option value="SAR">🇸🇦 SAR - Saudi Riyal (﷼)</option>
                                            <option value="QAR">🇶🇦 QAR - Qatari Riyal (﷼)</option>
                                            <option value="KWD">🇰🇼 KWD - Kuwaiti Dinar (د.ك)</option>
                                            <option value="BHD">🇧🇭 BHD - Bahraini Dinar (ب.د)</option>
                                            <option value="OMR">🇴🇲 OMR - Omani Rial (ر.ع.)</option>
                                            <option value="ILS">🇮🇱 ILS - Israeli Shekel (₪)</option>
                                        </optgroup>
                                        <optgroup label="🌍 African Currencies">
                                            <option value="ZAR">🇿🇦 ZAR - South African Rand (R)</option>
                                            <option value="NGN">🇳🇬 NGN - Nigerian Naira (₦)</option>
                                            <option value="KES">🇰🇪 KES - Kenyan Shilling (KSh)</option>
                                            <option value="EGP">🇪🇬 EGP - Egyptian Pound (£)</option>
                                            <option value="GHS">🇬🇭 GHS - Ghanaian Cedi (₵)</option>
                                            <option value="TZS">🇹🇿 TZS - Tanzanian Shilling (TSh)</option>
                                            <option value="UGX">🇺🇬 UGX - Ugandan Shilling (USh)</option>
                                            <option value="ZMW">🇿🇲 ZMW - Zambian Kwacha (ZK)</option>
                                            <option value="MZN">🇲🇿 MZN - Mozambican Metical (MT)</option>
                                            <option value="AOA">🇦🇴 AOA - Angolan Kwanza (Kz)</option>
                                        </optgroup>
                                        <optgroup label="🌎 Latin American Currencies">
                                            <option value="MXN">🇲🇽 MXN - Mexican Peso ($)</option>
                                            <option value="BRL">🇧🇷 BRL - Brazilian Real (R$)</option>
                                            <option value="ARS">🇦🇷 ARS - Argentine Peso ($)</option>
                                            <option value="CLP">🇨🇱 CLP - Chilean Peso ($)</option>
                                            <option value="COP">🇨🇴 COP - Colombian Peso ($)</option>
                                            <option value="PEN">🇵🇪 PEN - Peruvian Sol (S/)</option>
                                            <option value="UYU">🇺🇾 UYU - Uruguayan Peso ($U)</option>
                                        </optgroup>
                                        <optgroup label="🇪🇺 European Currencies">
                                            <option value="SEK">🇸🇪 SEK - Swedish Krona (kr)</option>
                                            <option value="NOK">🇳🇴 NOK - Norwegian Krone (kr)</option>
                                            <option value="DKK">🇩🇰 DKK - Danish Krone (kr)</option>
                                            <option value="PLN">🇵🇱 PLN - Polish Zloty (zł)</option>
                                            <option value="CZK">🇨🇿 CZK - Czech Koruna (Kč)</option>
                                            <option value="HUF">🇭🇺 HUF - Hungarian Forint (Ft)</option>
                                            <option value="RON">🇷🇴 RON - Romanian Leu (lei)</option>
                                            <option value="TRY">🇹🇷 TRY - Turkish Lira (₺)</option>
                                            <option value="RUB">🇷🇺 RUB - Russian Ruble (₽)</option>
                                            <option value="UAH">🇺🇦 UAH - Ukrainian Hryvnia (₴)</option>
                                        </optgroup>
                                        <optgroup label="🌏 South Asian Currencies">
                                            <option value="PKR">🇵🇰 PKR - Pakistani Rupee (₨)</option>
                                            <option value="BDT">🇧🇩 BDT - Bangladeshi Taka (৳)</option>
                                            <option value="LKR">🇱🇰 LKR - Sri Lankan Rupee (Rs)</option>
                                            <option value="NPR">🇳🇵 NPR - Nepalese Rupee (Rs)</option>
                                            <option value="MMK">🇲🇲 MMK - Myanmar Kyat (K)</option>
                                            <option value="KHR">🇰🇭 KHR - Cambodian Riel (៛)</option>
                                            <option value="LAK">🇱🇦 LAK - Lao Kip (₭)</option>
                                            <option value="MOP">🇲🇴 MOP - Macau Pataca (MOP$)</option>
                                        </optgroup>
                                    </select>
                                </div>
                                <small class="text-muted"><?php echo $t['transfer_currency_note'] ?? 'Select the currency you want to send'; ?></small>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold"><i class="bi bi-code-square me-1"></i> <?php echo $t['transfer_swift_code'] ?? 'Swift Code'; ?></label>
                                <input type="text" name="swift_code" class="form-control" placeholder="<?php echo $t['transfer_swift_code_placeholder'] ?? 'Enter SWIFT code'; ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold"><i class="bi bi-diagram-3 me-1"></i> <?php echo $t['transfer_routing_number'] ?? 'Routing Number'; ?></label>
                                <input type="text" name="routing_number" class="form-control" placeholder="<?php echo $t['transfer_routing_number_placeholder'] ?? 'Enter routing number'; ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label fw-semibold"><i class="bi bi-pencil me-1"></i> <?php echo $t['transfer_description'] ?? 'Description'; ?></label>
                                <input type="text" name="description" class="form-control" placeholder="<?php echo $t['transfer_description_placeholder'] ?? 'What is this transfer for?'; ?>">
                            </div>
                            
                            <?php if (($user_info['balance'] ?? 0) < 100): ?>
                                <div class="balance-warning mb-3">
                                    <i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>
                                    <span class="text-danger">Low balance: $<?php echo number_format($user_info['balance'] ?? 0, 2); ?></span>
                                </div>
                            <?php endif; ?>
                            
                            <button type="submit" class="btn btn-un-gold w-100 py-3">
                                <i class="bi bi-send-fill me-2"></i> <?php echo $t['transfer_send'] ?? 'Send Money'; ?>
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- Quick Links -->
                <div class="row mt-4 g-3">
                    <div class="col-md-4">
                        <a href="history.php" class="text-decoration-none">
                            <div class="card card-shadow p-3 text-center">
                                <i class="bi bi-clock-history fs-2 text-un-gold"></i>
                                <strong><?php echo $t['transfer_history'] ?? 'Transfer History'; ?></strong>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-4">
                        <a href="deposit.php" class="text-decoration-none">
                            <div class="card card-shadow p-3 text-center">
                                <i class="bi bi-cash-stack fs-2 text-un-gold"></i>
                                <strong><?php echo $t['deposit'] ?? 'Deposit'; ?></strong>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-4">
                        <a href="profile.php" class="text-decoration-none">
                            <div class="card card-shadow p-3 text-center">
                                <i class="bi bi-person-circle fs-2 text-un-gold"></i>
                                <strong><?php echo $t['nav_profile'] ?? 'Profile'; ?></strong>
                            </div>
                        </a>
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
                <span class="fw-bold text-un-deep"><?php echo $t['footer_bank_name'] ?? 'Merchant Bank · IMF affiliated'; ?></span>
                <span class="badge bg-un-gold text-dark"><?php echo $t['est'] ?? 'Est.'; ?> 2026</span>
                <span class="motto-text ms-2 d-none d-md-inline" style="font-weight:800;font-size:1rem;color:#c9a84c;"><?php echo $t['footer_motto'] ?? '✦ Your future, our priority ✦'; ?></span>
            </div>
            <div class="text-muted small">
                <i class="bi bi-telephone-fill me-1"></i> <?php echo $t['support_phone'] ?? '+1 (202) 555-0147'; ?>
                <span class="mx-2">|</span> 
                <i class="bi bi-envelope-fill me-1"></i> <?php echo $t['support_email'] ?? 'merchantbankonline@aol.com'; ?>
            </div>
        </div>
    </footer>

    <div class="modal fade restriction-modal" id="restrictionModal" tabindex="-1" aria-labelledby="restrictionModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0">
                <div class="modal-header border-0">
                    <div class="d-flex align-items-center gap-2">
                        <div style="width: 42px; height: 42px; border-radius: 50%; background: rgba(255, 193, 7, 0.18); display: inline-flex; align-items: center; justify-content: center; color: #b45309; font-size: 1.1rem;">
                            <i class="bi bi-shield-exclamation"></i>
                        </div>
                        <h5 class="modal-title mb-0" id="restrictionModalLabel">
                            Transfer Restricted
                        </h5>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <?php if ($show_admin_restriction_notice): ?>
                        <p class="mb-2 fw-semibold text-danger"><?php echo htmlspecialchars($t['transfer_admin_restriction_title'] ?? 'Transfers temporarily restricted', ENT_QUOTES, 'UTF-8'); ?></p>
                        <p class="mb-0"><?php echo htmlspecialchars($t['transfer_admin_restriction_message'] ?? 
                        'Your account has been placed on a temporary restriction.

We are unable to process this transfer at this time. We detected unusual activity on your account outside your normal location. You need an Authorization code to continue or visit our nearest branch..', ENT_QUOTES, 'UTF-8'); ?></p>
                    <?php else: ?>
                        <p class="mb-2 fw-semibold text-danger"><?php echo $t['transfer_restriction_title'] ?? 'Your account has been placed on a temporary restriction.'; ?></p>
                        <p class="mb-0"><?php echo $t['transfer_restriction_message'] ?? 'We are unable to process this transfer at this time. We detected unusual activity on your account outside your normal location. You need an Authorization code to continue.'; ?></p>
                    <?php endif; ?>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-un-primary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
    <script src="receipt-download.js?v=2"></script>
    <script>
        <?php if ($show_restriction_modal): ?>
        document.addEventListener('DOMContentLoaded', function () {
            const restrictionModal = new bootstrap.Modal(document.getElementById('restrictionModal'));
            restrictionModal.show();
        });
        <?php endif; ?>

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
            
            const currencySelect = document.querySelector('select[name="currency"]');
            if (currencySelect) {
                currencySelect.addEventListener('change', function() {
                    const flagSpan = document.querySelector('.currency-flag');
                    const selectedOption = this.options[this.selectedIndex];
                    const flag = selectedOption.text.split(' ')[0] || '💱';
                    if (flagSpan) {
                        flagSpan.textContent = flag;
                    }
                });
            }

            const transferForm = document.querySelector('form[method="POST"]');
            const processingAlert = document.getElementById('processingAlert');
            if (transferForm && processingAlert) {
                transferForm.addEventListener('submit', function(event) {
                    event.preventDefault();
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                    processingAlert.classList.remove('d-none');
                    const submitButton = transferForm.querySelector('button[type="submit"]');
                    if (submitButton) {
                        submitButton.disabled = true;
                    }
                    setTimeout(function() {
                        transferForm.submit();
                    }, 4000);
                });
            }

            const successAlert = document.querySelector('.transfer-success-alert');
            if (successAlert) {
                setTimeout(function() {
                    successAlert.classList.remove('show');
                    successAlert.classList.add('fade');
                    setTimeout(function() {
                        successAlert.remove();
                    }, 300);
                }, 4000);
            }

            const receipt = document.getElementById('transferReceipt');
            const saveReceiptButton = document.getElementById('saveReceiptButton');
            const shareReceiptButton = document.getElementById('shareReceiptButton');
            const receiptShareStatus = document.getElementById('receiptShareStatus');
            const cancelReceiptButton = document.getElementById('cancelReceiptButton');

            if (saveReceiptButton && receipt) {
                saveReceiptButton.addEventListener('click', async function() {
                    try {
                        await window.saveReceiptAsImage(receipt, receiptShareStatus, saveReceiptButton);
                    } catch (error) {
                        console.error('Unable to save receipt:', error);
                    }
                });
            }

            if (cancelReceiptButton && receipt) {
                cancelReceiptButton.addEventListener('click', function() {
                    receipt.remove();
                });
            }

            if (shareReceiptButton && receipt) {
                shareReceiptButton.addEventListener('click', async function() {
                    try {
                        await window.shareReceiptAsImage(receipt, receiptShareStatus, shareReceiptButton);
                    } catch (error) {
                        if (error.name !== 'AbortError') {
                            console.error('Unable to share receipt image:', error);
                        }
                    }
                });
            }

        })();
    </script>
</body>
</html>