<?php
// Include the centralized language configuration
require_once 'language.php';

// Start session for storing messages
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Initialize variables
$success_message = '';
$error_messages = array();

// Handle deposit form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'deposit') {
    $deposit_method = trim($_POST['deposit_method'] ?? '');
    $deposit_source = trim($_POST['deposit_source'] ?? '');
    $deposit_account_name = trim($_POST['deposit_account_name'] ?? '');
    $deposit_account_number = trim($_POST['deposit_account_number'] ?? '');
    $deposit_routing_number = trim($_POST['deposit_routing_number'] ?? '');
    $deposit_bank_name = trim($_POST['deposit_bank_name'] ?? '');
    $deposit_bank_address = trim($_POST['deposit_bank_address'] ?? '');
    $deposit_amount = trim($_POST['deposit_amount'] ?? '');
    $deposit_currency = trim($_POST['deposit_currency'] ?? 'USD');
    $deposit_reference = trim($_POST['deposit_reference'] ?? '');
    $deposit_phone = trim($_POST['deposit_phone'] ?? '');
    $deposit_email = trim($_POST['deposit_email'] ?? '');
    $deposit_confirm = isset($_POST['deposit_confirm']) ? 'yes' : 'no';
    
    $errors = array();
    
    if (empty($deposit_method)) {
        $errors[] = "Please select a deposit method.";
    }
    if (empty($deposit_source)) {
        $errors[] = "Please select the source of funds.";
    }
    if (empty($deposit_account_name)) {
        $errors[] = "Account holder name is required.";
    } elseif (strlen($deposit_account_name) < 2) {
        $errors[] = "Account holder name must be at least 2 characters.";
    }
    if (empty($deposit_account_number)) {
        $errors[] = "Account number is required.";
    } elseif (strlen($deposit_account_number) < 5) {
        $errors[] = "Account number must be at least 5 characters.";
    }
    if (!empty($deposit_routing_number) && !preg_match("/^[0-9]{9}$/", $deposit_routing_number)) {
        $errors[] = "Routing number must be exactly 9 digits.";
    }
    if (empty($deposit_bank_name)) {
        $errors[] = "Bank name is required.";
    }
    if (empty($deposit_amount)) {
        $errors[] = "Deposit amount is required.";
    } elseif (!is_numeric($deposit_amount)) {
        $errors[] = "Amount must be a valid number.";
    } elseif ($deposit_amount <= 0) {
        $errors[] = "Amount must be greater than 0.";
    } elseif ($deposit_amount > 100000) {
        $errors[] = "Deposit amount cannot exceed $100,000.";
    } elseif ($deposit_amount < 10) {
        $errors[] = "Minimum deposit amount is $10.00.";
    }
    if (!empty($deposit_phone) && !preg_match("/^[0-9\+\-\(\)\s]{10,20}$/", $deposit_phone)) {
        $errors[] = "Please enter a valid phone number.";
    }
    if (!empty($deposit_email) && !filter_var($deposit_email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }
    if ($deposit_confirm !== 'yes') {
        $errors[] = "You must confirm that the information is accurate.";
    }
    
    if (empty($errors)) {
        $formatted_amount = number_format($deposit_amount, 2);
        $success_message = "✅ Deposit of \$$formatted_amount was successful!<br>
        <small>Method: " . htmlspecialchars($deposit_method) . " | Account: " . htmlspecialchars($deposit_account_name) . " | Bank: " . htmlspecialchars($deposit_bank_name) . "</small>";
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

// ===== DARK MODE - PHP CHECK (NO FLASH) =====
$is_dark_mode = false;
if (isset($_COOKIE['wgDark']) && $_COOKIE['wgDark'] === 'true') {
    $is_dark_mode = true;
}
$dark_mode_class = $is_dark_mode ? 'dark-mode' : '';
// ===== END DARK MODE PHP CHECK =====
?>
<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>" class="<?php echo $dark_mode_class; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Merchant Bank · <?php echo isset($t['deposit_title']) ? $t['deposit_title'] : 'Deposit Funds'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="footer-responsive.css">
    <link rel="stylesheet" href="topbar-responsive.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&display=swap" rel="stylesheet">
    
    <!-- NO JAVASCRIPT DARK MODE HERE - PHP HANDLES IT -->
    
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

        .required-field::after {
            content: " *";
            color: #dc3545;
            font-weight: 700;
        }
        .is-invalid {
            border-color: #dc3545 !important;
        }
        .invalid-feedback {
            display: block !important;
        }

        /* ========== STYLED QUICK ACTIONS ========== */
        .quick-actions-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
        }
        
        .quick-action-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 16px 8px;
            background: #ffffff;
            border-radius: 16px;
            border: 2px solid #e8edf5;
            transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            text-decoration: none;
            color: inherit;
            cursor: pointer;
            position: relative;
            overflow: hidden;
            min-height: 85px;
        }
        
        .quick-action-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(26,92,158,0.03), rgba(201,168,76,0.03));
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .quick-action-item:hover {
            transform: translateY(-4px) scale(1.02);
            box-shadow: 0 12px 30px rgba(26,92,158,0.15);
            border-color: #c9a84c;
            background: #f8faff;
        }
        
        .quick-action-item:hover::before {
            opacity: 1;
        }
        
        .quick-action-item:active {
            transform: scale(0.95);
        }
        
        .quick-action-icon-wrapper {
            width: 52px;
            height: 52px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 14px;
            font-size: 1.5rem;
            margin-bottom: 8px;
            transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            position: relative;
            z-index: 1;
            border: 2px solid transparent;
        }
        
        .quick-action-item:hover .quick-action-icon-wrapper {
            transform: scale(1.1) rotate(-3deg);
            border-color: rgba(255,255,255,0.3);
        }
        
        .qa-deposit .quick-action-icon-wrapper {
            background: linear-gradient(135deg, #e8f5e9, #a5d6a7);
            color: #1b5e20;
            border-color: #66bb6a;
        }
        .qa-deposit:hover .quick-action-icon-wrapper {
            background: linear-gradient(135deg, #2e7d32, #1b5e20);
            color: #ffffff;
            box-shadow: 0 4px 20px rgba(46,125,50,0.4);
            border-color: #a5d6a7;
        }
        
        .qa-cards .quick-action-icon-wrapper {
            background: linear-gradient(135deg, #e3f2fd, #90caf9);
            color: #0d47a1;
            border-color: #42a5f5;
        }
        .qa-cards:hover .quick-action-icon-wrapper {
            background: linear-gradient(135deg, #1565c0, #0d47a1);
            color: #ffffff;
            box-shadow: 0 4px 20px rgba(21,101,192,0.4);
            border-color: #90caf9;
        }
        
        .qa-invest .quick-action-icon-wrapper {
            background: linear-gradient(135deg, #f3e5f5, #ce93d8);
            color: #4a148c;
            border-color: #ab47bc;
        }
        .qa-invest:hover .quick-action-icon-wrapper {
            background: linear-gradient(135deg, #7b1fa2, #4a148c);
            color: #ffffff;
            box-shadow: 0 4px 20px rgba(123,31,162,0.4);
            border-color: #ce93d8;
        }
        
        .qa-imf-projects .quick-action-icon-wrapper {
            background: linear-gradient(135deg, #fff3e0, #ffcc80);
            color: #bf360c;
            border-color: #ffa726;
        }
        .qa-imf-projects:hover .quick-action-icon-wrapper {
            background: linear-gradient(135deg, #e65100, #bf360c);
            color: #ffffff;
            box-shadow: 0 4px 20px rgba(230,81,0,0.4);
            border-color: #ffcc80;
        }
        
        .qa-exchange .quick-action-icon-wrapper {
            background: linear-gradient(135deg, #e0f7fa, #80deea);
            color: #006064;
            border-color: #26c6da;
        }
        .qa-exchange:hover .quick-action-icon-wrapper {
            background: linear-gradient(135deg, #00838f, #006064);
            color: #ffffff;
            box-shadow: 0 4px 20px rgba(0,131,143,0.4);
            border-color: #80deea;
        }
        
        .qa-statements .quick-action-icon-wrapper {
            background: linear-gradient(135deg, #fce4ec, #f48fb1);
            color: #880e4f;
            border-color: #ec407a;
        }
        .qa-statements:hover .quick-action-icon-wrapper {
            background: linear-gradient(135deg, #ad1457, #880e4f);
            color: #ffffff;
            box-shadow: 0 4px 20px rgba(173,20,87,0.4);
            border-color: #f48fb1;
        }
        
        .quick-action-label {
            font-size: 0.75rem;
            font-weight: 600;
            color: #1a3b5e;
            text-align: center;
            transition: color 0.3s ease;
            position: relative;
            z-index: 1;
            letter-spacing: 0.3px;
        }
        
        .quick-action-item:hover .quick-action-label {
            color: #0a2f5a;
        }
        
        .quick-actions-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 16px;
        }
        .quick-actions-header i {
            color: #c9a84c;
            font-size: 1.3rem;
        }
        .quick-actions-header h6 {
            margin: 0;
            font-weight: 700;
            color: #0a2f5a;
        }
        
        body.dark-mode .quick-action-item {
            background: #1e2638;
            border-color: #2a3448;
        }
        body.dark-mode .quick-action-item:hover {
            background: #252f44;
            border-color: #c9a84c;
            box-shadow: 0 12px 30px rgba(0,0,0,0.3);
        }
        body.dark-mode .quick-action-label {
            color: #a8b2c9;
        }
        body.dark-mode .quick-action-item:hover .quick-action-label {
            color: #e0e4ed;
        }
        body.dark-mode .quick-actions-header h6 {
            color: #e0e4ed;
        }
        
        body.dark-mode .qa-deposit .quick-action-icon-wrapper {
            background: linear-gradient(135deg, #1b5e20, #2e7d32);
            color: #a5d6a7;
            border-color: #388e3c;
        }
        body.dark-mode .qa-deposit:hover .quick-action-icon-wrapper {
            background: linear-gradient(135deg, #4caf50, #1b5e20);
            color: #ffffff;
            box-shadow: 0 4px 20px rgba(76,175,80,0.5);
            border-color: #66bb6a;
        }
        
        body.dark-mode .qa-cards .quick-action-icon-wrapper {
            background: linear-gradient(135deg, #0d47a1, #1565c0);
            color: #90caf9;
            border-color: #1e88e5;
        }
        body.dark-mode .qa-cards:hover .quick-action-icon-wrapper {
            background: linear-gradient(135deg, #42a5f5, #0d47a1);
            color: #ffffff;
            box-shadow: 0 4px 20px rgba(66,165,245,0.5);
            border-color: #64b5f6;
        }
        
        body.dark-mode .qa-invest .quick-action-icon-wrapper {
            background: linear-gradient(135deg, #4a148c, #7b1fa2);
            color: #ce93d8;
            border-color: #8e24aa;
        }
        body.dark-mode .qa-invest:hover .quick-action-icon-wrapper {
            background: linear-gradient(135deg, #ab47bc, #4a148c);
            color: #ffffff;
            box-shadow: 0 4px 20px rgba(171,71,188,0.5);
            border-color: #ba68c8;
        }
        
        body.dark-mode .qa-imf-projects .quick-action-icon-wrapper {
            background: linear-gradient(135deg, #bf360c, #e65100);
            color: #ffcc80;
            border-color: #f57c00;
        }
        body.dark-mode .qa-imf-projects:hover .quick-action-icon-wrapper {
            background: linear-gradient(135deg, #ffa726, #bf360c);
            color: #ffffff;
            box-shadow: 0 4px 20px rgba(255,167,38,0.5);
            border-color: #ffb74d;
        }
        
        body.dark-mode .qa-exchange .quick-action-icon-wrapper {
            background: linear-gradient(135deg, #006064, #00838f);
            color: #80deea;
            border-color: #00acc1;
        }
        body.dark-mode .qa-exchange:hover .quick-action-icon-wrapper {
            background: linear-gradient(135deg, #26c6da, #006064);
            color: #ffffff;
            box-shadow: 0 4px 20px rgba(38,198,218,0.5);
            border-color: #4dd0e1;
        }
        
        body.dark-mode .qa-statements .quick-action-icon-wrapper {
            background: linear-gradient(135deg, #880e4f, #ad1457);
            color: #f48fb1;
            border-color: #c2185b;
        }
        body.dark-mode .qa-statements:hover .quick-action-icon-wrapper {
            background: linear-gradient(135deg, #ec407a, #880e4f);
            color: #ffffff;
            box-shadow: 0 4px 20px rgba(236,64,122,0.5);
            border-color: #f06292;
        }
        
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
        }
        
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
        body.dark-mode .form-control { background-color: #2a3448; color: #e0e4ed; border-color: #4a5a7a; }
        body.dark-mode .form-control:focus { background-color: #2a3448; color: #e0e4ed; border-color: #c9a84c; box-shadow: 0 0 0 3px rgba(201,168,76,0.1); }
        body.dark-mode .form-control::placeholder { color: #8a9bb5; }
        body.dark-mode .form-select { background-color: #2a3448; color: #e0e4ed; border-color: #4a5a7a; }
        body.dark-mode .form-select:focus { border-color: #c9a84c; box-shadow: 0 0 0 3px rgba(201,168,76,0.1); }
        
        .toggle-switch { position: relative; width: 52px; height: 28px; background: #ced4da; border-radius: 30px; cursor: pointer; transition: background 0.4s ease; flex-shrink: 0; }
        .toggle-switch .slider { position: absolute; top: 3px; left: 3px; width: 22px; height: 22px; background: white; border-radius: 50%; transition: transform 0.4s cubic-bezier(0.34, 1.56, 0.64, 1), background 0.3s; box-shadow: 0 2px 4px rgba(0,0,0,0.2); }
        body.dark-mode .toggle-switch { background: #4a5a7a; }
        body.dark-mode .toggle-switch .slider { transform: translateX(24px); background: #c9a84c; }
        .toggle-label { font-size: 0.85rem; font-weight: 500; margin-right: 8px; transition: color 0.3s; }
        
        @media (max-width: 576px) { 
            .navbar-brand .bank-match { font-size: 1.2rem !important; }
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
                    <li class="nav-item"><a class="nav-link active" href="deposit.php" data-i18n="nav_deposit"><i class="bi bi-cash-stack me-1"></i> <?php echo isset($t['nav_deposit']) ? $t['nav_deposit'] : 'Deposit'; ?></a></li>
                    <li class="nav-item"><a class="nav-link" href="history.php" data-i18n="nav_history"><i class="bi bi-clock-history me-1"></i> <?php echo isset($t['nav_history']) ? $t['nav_history'] : 'History'; ?></a></li>
                    <li class="nav-item"><a class="nav-link" href="cards.php" data-i18n="nav_cards"><i class="bi bi-wallet2 me-1"></i> <?php echo isset($t['nav_cards']) ? $t['nav_cards'] : 'Cards'; ?></a></li>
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
    <main class="container my-4 flex-grow-1">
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
                <h4 class="fw-bold"><i class="bi bi-cash-stack text-un-gold me-2"></i> <span data-i18n="deposit_title"><?php echo isset($t['deposit_title']) ? $t['deposit_title'] : 'Deposit Funds'; ?></span></h4>
                <p class="subtitle-text" data-i18n="deposit_subtitle"><?php echo isset($t['deposit_subtitle']) ? $t['deposit_subtitle'] : 'Add funds to your account securely'; ?></p>
            </div>
        </div>

        <div class="row g-4">
            <!-- Deposit Form -->
            <div class="col-lg-8 animate-on-load animate-on-load-delay-1">
                <div class="card card-shadow p-4">
                    <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" class="row g-3">
                        <input type="hidden" name="action" value="deposit">
                        
                        <!-- Deposit Information Section -->
                        <div class="col-12">
                            <h6 class="fw-bold text-un-blue border-bottom pb-2 mb-3" data-i18n="deposit_info"><i class="bi bi-info-circle me-2"></i> <?php echo isset($t['deposit_info']) ? $t['deposit_info'] : 'Deposit Information'; ?></h6>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label required-field" data-i18n="deposit_method"><?php echo isset($t['deposit_method']) ? $t['deposit_method'] : 'Deposit Method'; ?></label>
                            <select name="deposit_method" class="form-select <?php echo isset($error_messages) ? 'is-invalid' : ''; ?>">
                                <option value="">Select Deposit Method</option>
                                <option value="Bank Transfer" <?php echo (($form_data['deposit_method'] ?? '') == 'Bank Transfer') ? 'selected' : ''; ?>>🏦 Bank Transfer</option>
                                <option value="Wire Transfer" <?php echo (($form_data['deposit_method'] ?? '') == 'Wire Transfer') ? 'selected' : ''; ?>>💸 Wire Transfer</option>
                                <option value="ACH Transfer" <?php echo (($form_data['deposit_method'] ?? '') == 'ACH Transfer') ? 'selected' : ''; ?>>🔄 ACH Transfer</option>
                                <option value="Credit Card" <?php echo (($form_data['deposit_method'] ?? '') == 'Credit Card') ? 'selected' : ''; ?>>💳 Credit Card</option>
                                <option value="Debit Card" <?php echo (($form_data['deposit_method'] ?? '') == 'Debit Card') ? 'selected' : ''; ?>>💳 Debit Card</option>
                                <option value="IMF Digital Wallet" <?php echo (($form_data['deposit_method'] ?? '') == 'IMF Digital Wallet') ? 'selected' : ''; ?>>📱 IMF Digital Wallet</option>
                                <option value="Cash Deposit" <?php echo (($form_data['deposit_method'] ?? '') == 'Cash Deposit') ? 'selected' : ''; ?>>💰 Cash Deposit</option>
                                <option value="Check Deposit" <?php echo (($form_data['deposit_method'] ?? '') == 'Check Deposit') ? 'selected' : ''; ?>>📝 Check Deposit</option>
                                <option value="Mobile Deposit" <?php echo (($form_data['deposit_method'] ?? '') == 'Mobile Deposit') ? 'selected' : ''; ?>>📱 Mobile Deposit</option>
                            </select>
                            <div class="invalid-feedback">Please select a deposit method.</div>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label required-field" data-i18n="source_funds"><?php echo isset($t['source_funds']) ? $t['source_funds'] : 'Source of Funds'; ?></label>
                            <select name="deposit_source" class="form-select <?php echo isset($error_messages) ? 'is-invalid' : ''; ?>">
                                <option value="">Select Source</option>
                                <option value="Personal Savings" <?php echo (($form_data['deposit_source'] ?? '') == 'Personal Savings') ? 'selected' : ''; ?>>Personal Savings</option>
                                <option value="Salary/Wages" <?php echo (($form_data['deposit_source'] ?? '') == 'Salary/Wages') ? 'selected' : ''; ?>>Salary/Wages</option>
                                <option value="Business Income" <?php echo (($form_data['deposit_source'] ?? '') == 'Business Income') ? 'selected' : ''; ?>>Business Income</option>
                                <option value="Investment Returns" <?php echo (($form_data['deposit_source'] ?? '') == 'Investment Returns') ? 'selected' : ''; ?>>Investment Returns</option>
                                <option value="IMF Grant" <?php echo (($form_data['deposit_source'] ?? '') == 'IMF Grant') ? 'selected' : ''; ?>>IMF Grant</option>
                                <option value="IMF Project Funding" <?php echo (($form_data['deposit_source'] ?? '') == 'IMF Project Funding') ? 'selected' : ''; ?>>IMF Project Funding</option>
                                <option value="Donation" <?php echo (($form_data['deposit_source'] ?? '') == 'Donation') ? 'selected' : ''; ?>>Donation</option>
                                <option value="Inheritance" <?php echo (($form_data['deposit_source'] ?? '') == 'Inheritance') ? 'selected' : ''; ?>>Inheritance</option>
                                <option value="Sale of Assets" <?php echo (($form_data['deposit_source'] ?? '') == 'Sale of Assets') ? 'selected' : ''; ?>>Sale of Assets</option>
                                <option value="Other" <?php echo (($form_data['deposit_source'] ?? '') == 'Other') ? 'selected' : ''; ?>>Other</option>
                            </select>
                            <div class="invalid-feedback">Please select the source of funds.</div>
                        </div>
                        
                        <!-- Bank Account Information -->
                        <div class="col-12 mt-3">
                            <h6 class="fw-bold text-un-blue border-bottom pb-2 mb-3" data-i18n="deposit_account_info"><i class="bi bi-bank me-2"></i> <?php echo isset($t['deposit_account_info']) ? $t['deposit_account_info'] : 'Bank Account Information'; ?></h6>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label required-field" data-i18n="deposit_account_holder"><?php echo isset($t['deposit_account_holder']) ? $t['deposit_account_holder'] : 'Account Holder Name'; ?></label>
                            <input type="text" name="deposit_account_name" class="form-control <?php echo isset($error_messages) ? 'is-invalid' : ''; ?>" 
                                   placeholder="Full name on the account" value="<?php echo htmlspecialchars($form_data['deposit_account_name'] ?? 'John Michael Doe'); ?>">
                            <div class="invalid-feedback">Please enter the account holder's full name.</div>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label required-field" data-i18n="deposit_account_number"><?php echo isset($t['deposit_account_number']) ? $t['deposit_account_number'] : 'Account Number'; ?></label>
                            <input type="text" name="deposit_account_number" class="form-control <?php echo isset($error_messages) ? 'is-invalid' : ''; ?>" 
                                   placeholder="Your account number" value="<?php echo htmlspecialchars($form_data['deposit_account_number'] ?? '8842771009'); ?>">
                            <div class="invalid-feedback">Please enter a valid account number.</div>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label" data-i18n="deposit_routing_number"><?php echo isset($t['deposit_routing_number']) ? $t['deposit_routing_number'] : 'Routing Number (ABA)'; ?></label>
                            <input type="text" name="deposit_routing_number" class="form-control <?php echo isset($error_messages) ? 'is-invalid' : ''; ?>" 
                                   placeholder="9-digit routing number" value="<?php echo htmlspecialchars($form_data['deposit_routing_number'] ?? '021000021'); ?>" maxlength="9">
                            <div class="invalid-feedback">Routing number must be exactly 9 digits.</div>
                            <small class="text-muted">Required for US bank accounts</small>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label required-field" data-i18n="deposit_bank_name"><?php echo isset($t['deposit_bank_name']) ? $t['deposit_bank_name'] : 'Bank Name'; ?></label>
                            <input type="text" name="deposit_bank_name" class="form-control <?php echo isset($error_messages) ? 'is-invalid' : ''; ?>" 
                                   placeholder="Name of your bank" value="<?php echo htmlspecialchars($form_data['deposit_bank_name'] ?? 'Merchant Bank'); ?>">
                            <div class="invalid-feedback">Please enter your bank name.</div>
                        </div>
                        
                        <div class="col-md-12">
                            <label class="form-label" data-i18n="deposit_bank_address"><?php echo isset($t['deposit_bank_address']) ? $t['deposit_bank_address'] : 'Bank Address'; ?></label>
                            <input type="text" name="deposit_bank_address" class="form-control" 
                                   placeholder="Street address of your bank" value="<?php echo htmlspecialchars($form_data['deposit_bank_address'] ?? '1 New York, NY 10017'); ?>">
                            <small class="text-muted">Optional - for international transfers</small>
                        </div>
                        
                        <!-- Amount & Details -->
                        <div class="col-12 mt-3">
                            <h6 class="fw-bold text-un-blue border-bottom pb-2 mb-3" data-i18n="deposit_amount"><i class="bi bi-currency-dollar me-2"></i> <?php echo isset($t['deposit_amount']) ? $t['deposit_amount'] : 'Amount (USD)'; ?></h6>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label required-field" data-i18n="amount"><?php echo isset($t['amount']) ? $t['amount'] : 'Amount (USD)'; ?></label>
                            <input type="number" name="deposit_amount" class="form-control <?php echo isset($error_messages) ? 'is-invalid' : ''; ?>" 
                                   placeholder="0.00" value="<?php echo htmlspecialchars($form_data['deposit_amount'] ?? '500.00'); ?>" step="0.01" min="10" max="100000">
                            <div class="invalid-feedback">Amount must be between $10 and $100,000.</div>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label" data-i18n="deposit_currency"><?php echo isset($t['deposit_currency']) ? $t['deposit_currency'] : 'Currency'; ?></label>
                            <select name="deposit_currency" class="form-select">
                                <option value="USD" <?php echo (($form_data['deposit_currency'] ?? 'USD') == 'USD') ? 'selected' : ''; ?>>USD - US Dollar</option>
                                <option value="EUR" <?php echo (($form_data['deposit_currency'] ?? '') == 'EUR') ? 'selected' : ''; ?>>EUR - Euro</option>
                                <option value="GBP" <?php echo (($form_data['deposit_currency'] ?? '') == 'GBP') ? 'selected' : ''; ?>>GBP - British Pound</option>
                                <option value="JPY" <?php echo (($form_data['deposit_currency'] ?? '') == 'JPY') ? 'selected' : ''; ?>>JPY - Japanese Yen</option>
                                <option value="CNY" <?php echo (($form_data['deposit_currency'] ?? '') == 'CNY') ? 'selected' : ''; ?>>CNY - Chinese Yuan</option>
                                <option value="CHF" <?php echo (($form_data['deposit_currency'] ?? '') == 'CHF') ? 'selected' : ''; ?>>CHF - Swiss Franc</option>
                                <option value="CAD" <?php echo (($form_data['deposit_currency'] ?? '') == 'CAD') ? 'selected' : ''; ?>>CAD - Canadian Dollar</option>
                                <option value="AUD" <?php echo (($form_data['deposit_currency'] ?? '') == 'AUD') ? 'selected' : ''; ?>>AUD - Australian Dollar</option>
                                <option value="NGN" <?php echo (($form_data['deposit_currency'] ?? '') == 'NGN') ? 'selected' : ''; ?>>NGN - Nigerian Naira</option>
                                <option value="KES" <?php echo (($form_data['deposit_currency'] ?? '') == 'KES') ? 'selected' : ''; ?>>KES - Kenyan Shilling</option>
                                <option value="ZAR" <?php echo (($form_data['deposit_currency'] ?? '') == 'ZAR') ? 'selected' : ''; ?>>ZAR - South African Rand</option>
                            </select>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label" data-i18n="deposit_reference"><?php echo isset($t['deposit_reference']) ? $t['deposit_reference'] : 'Reference / Description'; ?></label>
                            <input type="text" name="deposit_reference" class="form-control" 
                                   placeholder="Optional reference" value="<?php echo htmlspecialchars($form_data['deposit_reference'] ?? 'Monthly Savings Deposit'); ?>" maxlength="100">
                            <small class="text-muted">Maximum 100 characters</small>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label" data-i18n="deposit_phone"><?php echo isset($t['deposit_phone']) ? $t['deposit_phone'] : 'Contact Phone'; ?></label>
                            <input type="tel" name="deposit_phone" class="form-control" 
                                   placeholder="(555) 123-4567" value="<?php echo htmlspecialchars($form_data['deposit_phone'] ?? '+1 (555) 123-4567'); ?>">
                            <small class="text-muted">For confirmation purposes</small>
                        </div>
                        
                        <div class="col-md-12">
                            <label class="form-label" data-i18n="deposit_email"><?php echo isset($t['deposit_email']) ? $t['deposit_email'] : 'Contact Email'; ?></label>
                            <input type="email" name="deposit_email" class="form-control" 
                                   placeholder="your@email.com" value="<?php echo htmlspecialchars($form_data['deposit_email'] ?? 'john.doe@example.com'); ?>">
                            <small class="text-muted">We'll send confirmation to this email</small>
                        </div>
                        
                        <!-- Confirmation -->
                        <div class="col-12 mt-3">
                            <h6 class="fw-bold text-un-blue border-bottom pb-2 mb-3" data-i18n="deposit_confirm_short"><i class="bi bi-check-circle me-2"></i> <?php echo isset($t['deposit_confirm_short']) ? $t['deposit_confirm_short'] : 'Confirm Information'; ?></h6>
                        </div>
                        
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input <?php echo isset($error_messages) ? 'is-invalid' : ''; ?>" type="checkbox" name="deposit_confirm" value="yes" id="confirmCheck" <?php echo (isset($form_data['deposit_confirm']) && $form_data['deposit_confirm'] == 'yes') ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="confirmCheck" data-i18n="deposit_confirm">
                                    <?php echo isset($t['deposit_confirm']) ? $t['deposit_confirm'] : 'I confirm that all information provided is accurate and complete.'; ?>
                                </label>
                                <div class="invalid-feedback">You must confirm that the information is accurate.</div>
                            </div>
                        </div>
                        
                        <div class="col-12">
                            <div class="alert alert-info" role="alert">
                                <i class="bi bi-info-circle me-2"></i>
                                <strong>Deposit Information:</strong>
                                <ul class="mb-0 mt-1">
                                    <li data-i18n="deposit_info_text"><?php echo isset($t['deposit_info_text']) ? $t['deposit_info_text'] : 'Funds will reflect in your account within 1-2 business days'; ?></li>
                                    <li>All deposits are subject to verification</li>
                                    <li>You will receive a confirmation email</li>
                                    <li>IMF customers enjoy zero processing fees</li>
                                </ul>
                            </div>
                        </div>
                        
                        <div class="col-12 mt-3">
                            <button type="submit" class="btn btn-un-gold w-100 py-3" data-i18n="deposit_btn">
                                <i class="bi bi-plus-circle me-2"></i> <?php echo isset($t['deposit_btn']) ? $t['deposit_btn'] : 'Submit Deposit'; ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- RIGHT PANEL -->
            <div class="col-lg-4 animate-on-load animate-on-load-delay-2">
                <!-- Quick Actions - STYLED -->
                <div class="card card-shadow p-3 mb-4">
                    <div class="quick-actions-header">
                        <i class="bi bi-grid-3x3-gap-fill"></i>
                        <h6 data-i18n="quick_actions"><?php echo isset($t['quick_actions']) ? $t['quick_actions'] : 'Quick actions'; ?></h6>
                    </div>
                    <div class="quick-actions-grid">
                        <a href="deposit.php" class="quick-action-item qa-deposit">
                            <div class="quick-action-icon-wrapper"><i class="bi bi-cash-stack"></i></div>
                            <span class="quick-action-label" data-i18n="deposit"><?php echo isset($t['deposit']) ? $t['deposit'] : 'Deposit'; ?></span>
                        </a>
                        <a href="cards.php" class="quick-action-item qa-cards">
                            <div class="quick-action-icon-wrapper"><i class="bi bi-credit-card"></i></div>
                            <span class="quick-action-label" data-i18n="cards"><?php echo isset($t['cards']) ? $t['cards'] : 'Cards'; ?></span>
                        </a>
                        <a href="invest.php" class="quick-action-item qa-invest">
                            <div class="quick-action-icon-wrapper"><i class="bi bi-graph-up"></i></div>
                            <span class="quick-action-label" data-i18n="invest"><?php echo isset($t['invest']) ? $t['invest'] : 'Invest'; ?></span>
                        </a>
                        <a href="imf-projects.php" class="quick-action-item qa-imf-projects">
                            <div class="quick-action-icon-wrapper"><i class="bi bi-globe"></i></div>
                            <span class="quick-action-label" data-i18n="imf_projects"><?php echo isset($t['imf_projects']) ? $t['imf_projects'] : 'IMF Projects'; ?></span>
                        </a>
                        <a href="exchange.php" class="quick-action-item qa-exchange">
                            <div class="quick-action-icon-wrapper"><i class="bi bi-arrow-repeat"></i></div>
                            <span class="quick-action-label" data-i18n="exchange"><?php echo isset($t['exchange']) ? $t['exchange'] : 'Exchange'; ?></span>
                        </a>
                        <a href="statement.php" class="quick-action-item qa-statements">
                            <div class="quick-action-icon-wrapper"><i class="bi bi-file-earmark-pdf"></i></div>
                            <span class="quick-action-label" data-i18n="statements"><?php echo isset($t['statements']) ? $t['statements'] : 'Statements'; ?></span>
                        </a>
                    </div>
                </div>

                <!-- Support -->
                <div class="card card-shadow p-4 mb-4">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="un-emblem-sm">🌐</span>
                        <div><h6 class="mb-0 fw-bold" data-i18n="support_title"><?php echo isset($t['support_title']) ? $t['support_title'] : '24/7 Support'; ?></h6><span class="text-muted small" data-i18n="support_subtitle"><?php echo isset($t['support_subtitle']) ? $t['support_subtitle'] : 'IMF partner assistance'; ?></span></div>
                    </div>
                    <hr>
                    <div class="d-flex flex-column gap-2">
                        <span><i class="bi bi-telephone-fill text-un-gold me-2"></i> <strong><?php echo isset($t['support_phone']) ? $t['support_phone'] : '+1 (202) 555-0147'; ?></strong></span>
                        <span><i class="bi bi-envelope-fill text-un-gold me-2"></i> <?php echo isset($t['support_email']) ? $t['support_email'] : 'merchantbankonline@aol.com'; ?></span>
                        <span><i class="bi bi-clock me-2 text-un-gold"></i> 24/7 · 365</span>
                    </div>
                    <div class="mt-3"><button class="btn btn-un-gold w-100" data-i18n="chat_now"><i class="bi bi-chat-dots me-1"></i> <?php echo isset($t['chat_now']) ? $t['chat_now'] : 'Chat now'; ?></button></div>
                </div>

                <!-- IMF Association - Fixed for dark mode -->
                <div class="card card-shadow p-4 un-association-card" style="background: linear-gradient(145deg, #e6f0fa, #d4e2f0);">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-shield-check fs-2 text-un-gold"></i>
                        <div><h6 class="mb-0 fw-bold" data-i18n="un_association_card"><?php echo isset($t['un_association_card']) ? $t['un_association_card'] : 'Affiliated with the International Monetary Fund'; ?></h6><small class="text-muted" data-i18n="un_text"><?php echo isset($t['un_text']) ? $t['un_text'] : 'Supporting IMF development initiatives · global banking'; ?></small></div>
                    </div>
                    <div class="mt-2 d-flex gap-2 flex-wrap">
                        <span class="badge bg-un-blue">🌍 IMF</span>
                        <span class="badge bg-un-gold text-dark">IMF development initiatives</span>
                    </div>
                    <div class="mt-3 small"><i class="bi bi-check-circle-fill text-success me-1"></i> <span data-i18n="un_impact"><?php echo isset($t['un_impact']) ? $t['un_impact'] : 'Over $2M in IMF project funding'; ?></span></div>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function() {
            const langSelect = document.getElementById('languageSelect');
            langSelect.addEventListener('change', function(e) {
                const url = new URL(window.location.href);
                url.searchParams.set('lang', e.target.value);
                window.location.href = url.toString();
            });
            
            const toggle = document.getElementById('darkModeToggle');
            const toggleLabel = document.getElementById('toggleLabel');
            
            function setDarkMode(isDark) {
                document.body.classList.toggle('dark-mode', isDark);
                toggleLabel.textContent = isDark ? 'Dark' : 'Light';
                const expires = new Date();
                expires.setFullYear(expires.getFullYear() + 1);
                document.cookie = 'wgDark=' + (isDark ? 'true' : 'false') + '; expires=' + expires.toUTCString() + '; path=/';
                localStorage.setItem('wgDark', isDark ? 'true' : 'false');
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
                setDarkMode(true);
            }
            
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