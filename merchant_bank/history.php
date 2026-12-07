<?php
// Start session and check login
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
// Include the centralized language configuration
require_once 'language.php';

// Keep the selected language in the session for all pages
if (isset($_GET['lang']) && array_key_exists($_GET['lang'], $available_languages)) {
    $_SESSION['lang'] = $_GET['lang'];
    setcookie('lang', $_GET['lang'], time() + 60 * 60 * 24 * 30, '/');
}

// Start session for storing messages
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Sample transaction data
$transactions = [
    [
        'id' => 1,
        'date' => '2026-07-04',
        'description' => 'UNICEF Education Fund Transfer',
        'type' => 'debit',
        'category' => 'IMF Project',
        'amount' => 1500.00,
        'balance' => 10958.75,
        'reference' => 'IMF-EDU-2026-0042',
        'status' => 'completed'
    ],
    [
        'id' => 2,
        'date' => '2026-07-03',
        'description' => 'Monthly Salary Deposit',
        'type' => 'credit',
        'category' => 'Income',
        'amount' => 4500.00,
        'balance' => 12458.75,
        'reference' => 'SAL-2026-07-001',
        'status' => 'completed'
    ],
    [
        'id' => 3,
        'date' => '2026-07-02',
        'description' => 'WHO Global Health Initiative',
        'type' => 'debit',
        'category' => 'IMF Project',
        'amount' => 750.00,
        'balance' => 7958.75,
        'reference' => 'WHO-2026-0084',
        'status' => 'completed'
    ],
    [
        'id' => 4,
        'date' => '2026-07-01',
        'description' => 'IMF Grant - Sustainable Development',
        'type' => 'credit',
        'category' => 'IMF Funding',
        'amount' => 2500.00,
        'balance' => 8708.75,
        'reference' => 'IMF-GRANT-2026-004',
        'status' => 'pending'
    ],
    [
        'id' => 5,
        'date' => '2026-06-30',
        'description' => 'UNDP Project Funding',
        'type' => 'debit',
        'category' => 'IMF Project',
        'amount' => 3200.00,
        'balance' => 6208.75,
        'reference' => 'UNDP-2026-8842',
        'status' => 'completed'
    ],
    [
        'id' => 6,
        'date' => '2026-06-29',
        'description' => 'Investment Returns',
        'type' => 'credit',
        'category' => 'Investment',
        'amount' => 850.00,
        'balance' => 9408.75,
        'reference' => 'INV-2026-Q2-004',
        'status' => 'completed'
    ],
    [
        'id' => 7,
        'date' => '2026-06-28',
        'description' => 'UNHCR Refugee Support',
        'type' => 'debit',
        'category' => 'IMF Project',
        'amount' => 1200.00,
        'balance' => 8558.75,
        'reference' => 'UNHCR-2026-7710',
        'status' => 'failed'
    ],
    [
        'id' => 8,
        'date' => '2026-06-27',
        'description' => 'Business Income - Consulting',
        'type' => 'credit',
        'category' => 'Income',
        'amount' => 3200.00,
        'balance' => 9758.75,
        'reference' => 'CONS-2026-06-003',
        'status' => 'completed'
    ],
    [
        'id' => 9,
        'date' => '2026-06-26',
        'description' => 'UNEP Environmental Program',
        'type' => 'debit',
        'category' => 'IMF Project',
        'amount' => 500.00,
        'balance' => 6558.75,
        'reference' => 'UNEP-2026-009',
        'status' => 'completed'
    ],
    [
        'id' => 10,
        'date' => '2026-06-25',
        'description' => 'IMF Digital Wallet Deposit',
        'type' => 'credit',
        'category' => 'Deposit',
        'amount' => 200.00,
        'balance' => 7058.75,
        'reference' => 'WALLET-2026-006',
        'status' => 'pending'
    ],
    [
        'id' => 11,
        'date' => '2026-06-24',
        'description' => 'UNESCO Education Program',
        'type' => 'debit',
        'category' => 'IMF Project',
        'amount' => 850.00,
        'balance' => 6858.75,
        'reference' => 'UNESCO-2026-003',
        'status' => 'completed'
    ],
    [
        'id' => 12,
        'date' => '2026-06-23',
        'description' => 'IMF Women Empowerment Fund',
        'type' => 'debit',
        'category' => 'IMF Project',
        'amount' => 600.00,
        'balance' => 7708.75,
        'reference' => 'UNWOMEN-2026-008',
        'status' => 'completed'
    ]
];

// Add the signed-in user's saved transfers to the sample history.
require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'user_store.php';
$user_data = loadAllUsersFromDatabase();

$user_id = (string) $_SESSION['user_id'];
$user_transactions = $user_data[$user_id]['transactions'] ?? [];
if (is_array($user_transactions)) {
    foreach ($user_transactions as $user_transaction) {
        if (!is_array($user_transaction) || empty($user_transaction['reference'])) {
            continue;
        }
        $transactions[] = [
            'id' => (string) ($user_transaction['id'] ?? $user_transaction['reference']),
            'date' => (string) ($user_transaction['date'] ?? ''),
            'description' => (string) ($user_transaction['description'] ?? 'Transfer'),
            'type' => (string) ($user_transaction['type'] ?? 'debit'),
            'category' => (string) ($user_transaction['category'] ?? 'Transfer'),
            'amount' => (float) ($user_transaction['amount'] ?? 0),
            'currency' => (string) ($user_transaction['currency'] ?? 'USD'),
            'balance' => (float) ($user_transaction['balance'] ?? 0),
            'reference' => (string) $user_transaction['reference'],
            'status' => (string) ($user_transaction['status'] ?? 'completed'),
            'receipt' => is_array($user_transaction['receipt'] ?? null) ? $user_transaction['receipt'] : null,
        ];
    }
}

$selected_receipt = null;
$receipt_reference = trim((string) ($_GET['receipt'] ?? ''));
if ($receipt_reference !== '' && is_array($user_transactions)) {
    foreach ($user_transactions as $user_transaction) {
        if (
            is_array($user_transaction)
            && isset($user_transaction['reference'], $user_transaction['receipt'])
            && hash_equals((string) $user_transaction['reference'], $receipt_reference)
            && is_array($user_transaction['receipt'])
        ) {
            $selected_receipt = $user_transaction['receipt'];
            break;
        }
    }
}

// Handle filtering
$filter_type = $_GET['type'] ?? 'all';
$filter_category = $_GET['category'] ?? 'all';
$filter_status = $_GET['status'] ?? 'all';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$search_query = $_GET['search'] ?? '';

// Filter transactions
$filtered_transactions = $transactions;

if ($filter_type !== 'all') {
    $filtered_transactions = array_filter($filtered_transactions, function($t) use ($filter_type) {
        return $t['type'] === $filter_type;
    });
}

if ($filter_category !== 'all') {
    $filtered_transactions = array_filter($filtered_transactions, function($t) use ($filter_category) {
        return $t['category'] === $filter_category;
    });
}

if ($filter_status !== 'all') {
    $filtered_transactions = array_filter($filtered_transactions, function($t) use ($filter_status) {
        return $t['status'] === $filter_status;
    });
}

if (!empty($date_from)) {
    $filtered_transactions = array_filter($filtered_transactions, function($t) use ($date_from) {
        return strtotime($t['date']) >= strtotime($date_from);
    });
}

if (!empty($date_to)) {
    $filtered_transactions = array_filter($filtered_transactions, function($t) use ($date_to) {
        return strtotime($t['date']) <= strtotime($date_to);
    });
}

if (!empty($search_query)) {
    $filtered_transactions = array_filter($filtered_transactions, function($t) use ($search_query) {
        return stripos($t['description'], $search_query) !== false ||
               stripos($t['reference'], $search_query) !== false ||
               stripos($t['category'], $search_query) !== false;
    });
}

usort($filtered_transactions, function($a, $b) {
    return strtotime($b['date']) - strtotime($a['date']);
});

// Calculate summary statistics
$total_credits = 0;
$total_debits = 0;
$total_balance = 0;

foreach ($filtered_transactions as $t) {
    if ($t['type'] === 'credit') {
        $total_credits += $t['amount'];
    } else {
        $total_debits += $t['amount'];
    }
}

$total_balance = $total_credits - $total_debits;

$categories = array_unique(array_column($transactions, 'category'));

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
    <title>Merchant Bank · <?php echo isset($t['history_title']) ? $t['history_title'] : 'Transaction History'; ?></title>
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
        .transfer-receipt {
            --receipt-ink: #173b32;
            --receipt-muted: #718078;
            overflow: hidden;
            padding: clamp(1.1rem, 3vw, 2rem);
            border: 1px solid #dce5df;
            border-radius: 20px;
            background: #fff;
            color: var(--receipt-ink);
            box-shadow: 0 16px 40px rgba(24, 58, 50, 0.1);
        }
        .receipt-brandbar { display: flex; align-items: center; gap: .85rem; padding-bottom: 1.25rem; margin-bottom: 1.25rem; border-bottom: 1px solid #e8eeea; }
        .receipt-brandbar img { width: 48px; height: 48px; object-fit: contain; }
        .receipt-bank-name { color: #183a32; font-size: 1.05rem; font-weight: 800; letter-spacing: .01em; }
        .receipt-bank-caption { color: var(--receipt-muted); font-size: .75rem; letter-spacing: .08em; text-transform: uppercase; }
        .receipt-content { display: grid; grid-template-columns: minmax(220px, .78fr) minmax(0, 1.5fr); overflow: hidden; border: 1px solid #e8eeea; border-radius: 16px; }
        .receipt-summary { display: flex; min-height: 280px; flex-direction: column; justify-content: space-between; padding: 1.5rem; color: #f7f5ed; background: linear-gradient(150deg, #254b3f 0%, #173b32 58%, #102d27 100%); }
        .receipt-status { display: inline-flex; width: fit-content; align-items: center; gap: .45rem; padding: .4rem .7rem; border: 1px solid rgba(226,202,136,.36); border-radius: 999px; color: #ead89f; font-size: .72rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; }
        .receipt-summary-label { margin: 1.6rem 0 .35rem; color: rgba(247,245,237,.72); font-size: .78rem; letter-spacing: .08em; text-transform: uppercase; }
        .receipt-summary-amount { margin: 0; color: #fff; font-size: clamp(1.55rem, 3vw, 2.15rem); font-weight: 750; line-height: 1.2; overflow-wrap: anywhere; }
        .receipt-summary-note { margin: 1rem 0 0; color: rgba(247,245,237,.78); font-size: .9rem; line-height: 1.6; }
        .receipt-reference { margin-top: 2rem; padding-top: 1rem; border-top: 1px solid rgba(255,255,255,.18); }
        .receipt-reference-label { display: block; margin-bottom: .3rem; color: rgba(247,245,237,.68); font-size: .7rem; letter-spacing: .08em; text-transform: uppercase; }
        .receipt-reference strong { color: #ead89f; font-size: .9rem; letter-spacing: .08em; overflow-wrap: anywhere; }
        .receipt-details { padding: 1.3rem 1.5rem; }
        .receipt-details-title { margin: 0 0 .35rem; color: #183a32; font-size: 1rem; font-weight: 750; }
        .receipt-details-caption { margin-bottom: .6rem; color: var(--receipt-muted); font-size: .82rem; }
        .transfer-receipt-row { display: flex; justify-content: space-between; gap: 1rem; padding: .8rem 0; border-bottom: 1px solid #e8eeea; }
        .transfer-receipt-row > :first-child { flex: 0 0 34%; color: var(--receipt-muted); font-size: .83rem; }
        .transfer-receipt-row > :last-child { color: #243c33; font-size: .88rem; }
        .transfer-receipt-row:last-child { border-bottom: 0; }
        .transfer-receipt-row span:last-child { text-align: right; overflow-wrap: anywhere; }
        body.dark-mode .transfer-receipt { border-color: #344157; }
        .receipt-share-status { min-height: 1.4rem; }
        @media print {
            body * { visibility: hidden !important; }
            #savedReceipt, #savedReceipt * { visibility: visible !important; }
            #savedReceipt { position: absolute; inset: 0 auto auto 0; width: 100%; box-shadow: none; }
            #savedReceipt .no-print { display: none !important; }
        }
        @media (max-width: 640px) {
            .receipt-content { grid-template-columns: 1fr; }
            .receipt-summary { min-height: 230px; }
            .receipt-details { padding: 1.1rem; }
            .transfer-receipt-row { gap: .65rem; }
            .transfer-receipt-row > :first-child { flex-basis: 30%; }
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

        .stat-summary {
            text-align: center;
            padding: 1rem;
        }
        .stat-summary .stat-value {
            font-size: 1.6rem;
            font-weight: 700;
        }
        .stat-summary .stat-label {
            font-size: 0.8rem;
            color: #6c757d;
            font-weight: 500;
        }
        body.dark-mode .stat-summary .stat-label {
            color: #a8b2c9;
        }

        .transaction-row {
            transition: all 0.3s ease;
        }
        .transaction-row:hover {
            background: rgba(201,168,76,0.05);
        }
        
        .type-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        .type-credit { background: #e8f5e9; color: #28a745; }
        .type-debit { background: #fce4ec; color: #dc3545; }

        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        .status-completed { background: #e8f5e9; color: #28a745; }
        .status-pending { background: #fff3e0; color: #ff9800; }
        .status-failed { background: #fce4ec; color: #dc3545; }

        .filter-btn {
            border-radius: 30px;
            padding: 0.3rem 1rem;
            transition: all 0.3s ease;
        }
        .filter-btn.active {
            background: #1a5c9e;
            color: white;
        }
        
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
        
        .toggle-switch { position: relative; width: 52px; height: 28px; background: #ced4da; border-radius: 30px; cursor: pointer; transition: background 0.4s ease; flex-shrink: 0; }
        .toggle-switch .slider { position: absolute; top: 3px; left: 3px; width: 22px; height: 22px; background: white; border-radius: 50%; transition: transform 0.4s cubic-bezier(0.34, 1.56, 0.64, 1), background 0.3s; box-shadow: 0 2px 4px rgba(0,0,0,0.2); }
        .toggle-label { font-size: 0.85rem; font-weight: 500; margin-right: 8px; transition: color 0.3s; }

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
        body.dark-mode .form-control { background-color: #2a3448; color: #e0e4ed; border-color: #4a5a7a; }
        body.dark-mode .form-control:focus { background-color: #2a3448; color: #e0e4ed; border-color: #c9a84c; box-shadow: 0 0 0 3px rgba(201,168,76,0.1); }
        body.dark-mode .form-control::placeholder { color: #8a9bb5; }
        body.dark-mode .form-select { background-color: #2a3448; color: #e0e4ed; border-color: #4a5a7a; }
        body.dark-mode .form-select:focus { border-color: #c9a84c; box-shadow: 0 0 0 3px rgba(201,168,76,0.1); }
        body.dark-mode .table { color: #e0e4ed; }
        
        /* ===== DARK MODE TABLE HOVER FIX ===== */
        body.dark-mode .table-hover tbody tr:hover {
            background-color: #252f44 !important;
            color: #e0e4ed !important;
        }
        body.dark-mode .table-hover tbody tr {
            background-color: #1e2638;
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
        body.dark-mode .table tbody td .text-muted {
            color: #a8b2c9 !important;
        }
        body.dark-mode .table tbody td .badge {
            color: #e0e4ed !important;
        }
        /* ===== END DARK MODE TABLE FIX ===== */
        
        /* Dark mode badges */
        body.dark-mode .type-credit { background: #1a2a1a; color: #51cf66; }
        body.dark-mode .type-debit { background: #2a1a1a; color: #ff6b6b; }
        body.dark-mode .status-completed { background: #1a2a1a; color: #51cf66; }
        body.dark-mode .status-pending { background: #2a1a1a; color: #ffa94d; }
        body.dark-mode .status-failed { background: #2a1a1a; color: #ff6b6b; }
        
        body.dark-mode .filter-btn.active {
            background: #1a5c9e;
            color: white;
        }
        body.dark-mode .filter-btn:not(.active) {
            color: #a8b2c9;
        }
        body.dark-mode .filter-btn:not(.active):hover {
            background: #2a3448;
            color: white;
        }
        
        body.dark-mode .btn-logout {
            background: #dc3545 !important;
            color: #ffffff !important;
        }
        body.dark-mode .btn-logout:hover {
            background: #c82333 !important;
            color: #ffffff !important;
        }
        body.dark-mode .toggle-switch { background: #4a5a7a; }
        body.dark-mode .toggle-switch .slider { transform: translateX(24px); background: #c9a84c; }
        
        @media (max-width: 768px) {
            .stat-summary .stat-value {
                font-size: 1.2rem;
            }
            .table-responsive {
                font-size: 0.85rem;
            }
        }
        @media (max-width: 576px) { 
            .navbar-brand .bank-match { font-size: 1.2rem !important; }
            .stat-summary .stat-value {
                font-size: 1rem;
            }
            .filter-btn {
                font-size: 0.75rem;
                padding: 0.2rem 0.6rem;
            }
            .table-responsive {
                font-size: 0.75rem;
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
                    <span class="un-association"><?php echo isset($t['un_association']) ? $t['un_association'] : 'IMF · International Monetary Fund'; ?></span>
                    <span class="sdg-badge"><?php echo isset($t['sdg_partner']) ? $t['sdg_partner'] : 'IMF Partner'; ?></span>
                    <span class="motto-text-top">✦ <?php echo isset($t['banking_motto']) ? $t['banking_motto'] : 'Your future, our priority'; ?> ✦</span>
                </div>
            </div>
        </div>
    </div>

    <!-- NAVIGATION - CARDS, INVEST, IMF-PROJECTS, EXCHANGE REMOVED -->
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
                    <li class="nav-item"><a class="nav-link active" href="history.php" data-i18n="nav_history"><i class="bi bi-clock-history me-1"></i> <?php echo isset($t['nav_history']) ? $t['nav_history'] : 'History'; ?></a></li>
                    <!-- CARDS REMOVED -->
                    <!-- INVEST REMOVED -->
                    <!-- IMF-PROJECTS REMOVED -->
                    <!-- EXCHANGE REMOVED -->
                    <li class="nav-item"><a class="nav-link" href="profile.php" data-i18n="nav_profile"><i class="bi bi-person-circle me-1"></i> <?php echo isset($t['nav_profile']) ? $t['nav_profile'] : 'Profile'; ?></a></li>
                    <!-- LOGOUT BUTTON - After Profile -->
                    <li class="nav-item">
                        <a class="btn btn-logout" href="logout.php">
                            <i class="bi bi-box-arrow-right me-1"></i> Logout
                        </a>
                    </li>
                    <!-- Language Selector -->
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
        <!-- Page Header -->
        <div class="row mb-4 animate-on-load">
            <div class="col-12 d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h4 class="fw-bold"><i class="bi bi-clock-history text-un-gold me-2"></i> <span data-i18n="history_title"><?php echo isset($t['history_title']) ? $t['history_title'] : 'Transaction History'; ?></span></h4>
                    <p class="subtitle-text" data-i18n="history_subtitle"><?php echo isset($t['history_subtitle']) ? $t['history_subtitle'] : 'View and manage your transaction history'; ?></p>
                </div>
            </div>
        </div>

        <?php if ($selected_receipt): ?>
            <section
                class="transfer-receipt mb-4"
                id="savedReceipt"
                aria-labelledby="savedReceiptTitle"
                data-share-title="<?php echo htmlspecialchars($t['receipt_title'] ?? 'Transfer receipt', ENT_QUOTES, 'UTF-8'); ?>"
                data-share-copied="<?php echo htmlspecialchars($t['receipt_share_copied'] ?? 'Receipt details copied. You can paste them into a message.', ENT_QUOTES, 'UTF-8'); ?>"
                data-share-unavailable="<?php echo htmlspecialchars($t['receipt_share_unavailable'] ?? 'Sharing is not available in this browser. Save the receipt as a file instead.', ENT_QUOTES, 'UTF-8'); ?>"
                data-share-failed="<?php echo htmlspecialchars($t['receipt_share_failed'] ?? 'Could not share the receipt. Please try again.', ENT_QUOTES, 'UTF-8'); ?>"
                data-save-label="<?php echo htmlspecialchars($t['receipt_save_file'] ?? 'Save receipt', ENT_QUOTES, 'UTF-8'); ?>"
                data-save-success="<?php echo htmlspecialchars($t['receipt_file_saved'] ?? 'Receipt image downloaded.', ENT_QUOTES, 'UTF-8'); ?>"
                data-save-failed="<?php echo htmlspecialchars($t['receipt_file_save_failed'] ?? 'The receipt could not be saved. Please try again.', ENT_QUOTES, 'UTF-8'); ?>">
                <h3 class="visually-hidden" id="savedReceiptTitle"><?php echo htmlspecialchars($t['receipt_title'] ?? 'Transfer receipt', ENT_QUOTES, 'UTF-8'); ?></h3>
                <header class="receipt-brandbar">
                    <img src="merchant-bank-logo.svg?v=12" alt="Merchant Bank logo">
                    <div>
                        <div class="receipt-bank-name">Merchant Bank</div>
                        <div class="receipt-bank-caption"><?php echo htmlspecialchars($t['receipt_official'] ?? 'Official transfer receipt', ENT_QUOTES, 'UTF-8'); ?></div>
                    </div>
                </header>
                <div class="receipt-content">
                    <div class="receipt-summary">
                        <div>
                            <span class="receipt-status"><i class="bi bi-check-circle-fill" aria-hidden="true"></i><?php echo htmlspecialchars($t['receipt_payment_completed'] ?? 'Payment completed', ENT_QUOTES, 'UTF-8'); ?></span>
                            <div class="receipt-summary-label"><?php echo htmlspecialchars($t['receipt_amount_sent'] ?? 'Amount sent', ENT_QUOTES, 'UTF-8'); ?></div>
                            <div class="receipt-summary-amount"><?php echo htmlspecialchars($selected_receipt['amount'] ?? '', ENT_QUOTES, 'UTF-8'); ?></div>
                            <p class="receipt-summary-note"><?php echo htmlspecialchars($t['receipt_success_note'] ?? 'Your transfer has been processed successfully.', ENT_QUOTES, 'UTF-8'); ?></p>
                        </div>
                        <div class="receipt-reference">
                            <span class="receipt-reference-label"><?php echo htmlspecialchars($t['receipt_reference'] ?? 'Transaction reference', ENT_QUOTES, 'UTF-8'); ?></span>
                            <strong><?php echo htmlspecialchars($selected_receipt['reference'] ?? '', ENT_QUOTES, 'UTF-8'); ?></strong>
                        </div>
                    </div>
                    <div class="receipt-details">
                        <h4 class="receipt-details-title"><?php echo htmlspecialchars($t['receipt_details'] ?? 'Transfer details', ENT_QUOTES, 'UTF-8'); ?></h4>
                        <div class="receipt-details-caption"><?php echo htmlspecialchars($t['receipt_details_caption'] ?? 'A summary of this completed transaction', ENT_QUOTES, 'UTF-8'); ?></div>
                        <div class="transfer-receipt-row"><span><?php echo htmlspecialchars($t['receipt_date'] ?? 'Date', ENT_QUOTES, 'UTF-8'); ?></span><span><?php echo htmlspecialchars($selected_receipt['date'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span></div>
                        <div class="transfer-receipt-row"><span><?php echo htmlspecialchars($t['receipt_from'] ?? 'From', ENT_QUOTES, 'UTF-8'); ?></span><span><?php echo htmlspecialchars($selected_receipt['sender'] ?? '', ENT_QUOTES, 'UTF-8'); ?><br><?php echo htmlspecialchars($selected_receipt['sender_account'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span></div>
                        <div class="transfer-receipt-row"><span><?php echo htmlspecialchars($t['receipt_to'] ?? 'To', ENT_QUOTES, 'UTF-8'); ?></span><span><?php echo htmlspecialchars($selected_receipt['recipient'] ?? '', ENT_QUOTES, 'UTF-8'); ?><br><?php echo htmlspecialchars($selected_receipt['bank'] ?? '', ENT_QUOTES, 'UTF-8'); ?><br><?php echo htmlspecialchars($t['receipt_account_ending'] ?? 'Account ending', ENT_QUOTES, 'UTF-8'); ?> <?php echo htmlspecialchars(substr((string) ($selected_receipt['recipient_account'] ?? ''), -4), ENT_QUOTES, 'UTF-8'); ?></span></div>
                        <?php if (($selected_receipt['description'] ?? '') !== ''): ?>
                            <div class="transfer-receipt-row"><span><?php echo htmlspecialchars($t['receipt_description'] ?? 'Description', ENT_QUOTES, 'UTF-8'); ?></span><span><?php echo htmlspecialchars($selected_receipt['description'], ENT_QUOTES, 'UTF-8'); ?></span></div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2 mt-4 no-print">
                    <button type="button" class="btn btn-un-primary" id="saveHistoryReceiptButton"><i class="bi bi-download me-2"></i><?php echo htmlspecialchars($t['receipt_save_file'] ?? 'Save receipt', ENT_QUOTES, 'UTF-8'); ?></button>
                    <button type="button" class="btn btn-un-outline" id="shareHistoryReceiptButton"><i class="bi bi-share me-2"></i><?php echo htmlspecialchars($t['receipt_share'] ?? 'Share receipt', ENT_QUOTES, 'UTF-8'); ?></button>
                    <button type="button" class="btn btn-un-outline" id="cancelHistoryReceiptButton"><i class="bi bi-x-circle me-2"></i><?php echo htmlspecialchars($t['receipt_cancel'] ?? 'Cancel', ENT_QUOTES, 'UTF-8'); ?></button>
                </div>
                <div class="small text-muted mt-2 receipt-share-status" id="historyReceiptStatus" role="status" aria-live="polite"></div>
            </section>
        <?php endif; ?>

        <!-- Summary Statistics -->
        <div class="row g-3 mb-4 animate-on-load animate-on-load-delay-1">
            <div class="col-md-3 col-6">
                <div class="card card-shadow p-3 stat-summary">
                    <div class="stat-value"><?php echo count($filtered_transactions); ?></div>
                    <div class="stat-label" data-i18n="total_transactions"><?php echo isset($t['total_transactions']) ? $t['total_transactions'] : 'Total Transactions'; ?></div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card card-shadow p-3 stat-summary">
                    <div class="stat-value text-success">$<?php echo number_format($total_credits, 2); ?></div>
                    <div class="stat-label" data-i18n="total_credits"><?php echo isset($t['total_credits']) ? $t['total_credits'] : 'Total Credits'; ?></div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card card-shadow p-3 stat-summary">
                    <div class="stat-value text-danger">$<?php echo number_format($total_debits, 2); ?></div>
                    <div class="stat-label" data-i18n="total_debits"><?php echo isset($t['total_debits']) ? $t['total_debits'] : 'Total Debits'; ?></div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card card-shadow p-3 stat-summary">
                    <div class="stat-value <?php echo $total_balance >= 0 ? 'text-success' : 'text-danger'; ?>">
                        <?php echo $total_balance >= 0 ? '+' : '-'; ?> $<?php echo number_format(abs($total_balance), 2); ?>
                    </div>
                    <div class="stat-label" data-i18n="net_balance"><?php echo isset($t['net_balance']) ? $t['net_balance'] : 'Net Balance'; ?></div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="card card-shadow p-3 mb-4 animate-on-load animate-on-load-delay-2">
            <form method="GET" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" class="row g-3 align-items-end">
                <div class="col-md-2">
                    <label class="form-label fw-semibold small" data-i18n="type"><?php echo isset($t['type']) ? $t['type'] : 'Type'; ?></label>
                    <select name="type" class="form-select form-select-sm">
                        <option value="all" <?php echo $filter_type === 'all' ? 'selected' : ''; ?> data-i18n="all_types"><?php echo isset($t['all_types']) ? $t['all_types'] : 'All Types'; ?></option>
                        <option value="credit" <?php echo $filter_type === 'credit' ? 'selected' : ''; ?>>Credit</option>
                        <option value="debit" <?php echo $filter_type === 'debit' ? 'selected' : ''; ?>>Debit</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold small" data-i18n="category"><?php echo isset($t['category']) ? $t['category'] : 'Category'; ?></label>
                    <select name="category" class="form-select form-select-sm">
                        <option value="all" <?php echo $filter_category === 'all' ? 'selected' : ''; ?> data-i18n="all_categories"><?php echo isset($t['all_categories']) ? $t['all_categories'] : 'All Categories'; ?></option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?php echo $category; ?>" <?php echo $filter_category === $category ? 'selected' : ''; ?>>
                                <?php echo $category; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold small" data-i18n="status"><?php echo isset($t['status']) ? $t['status'] : 'Status'; ?></label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="all" <?php echo $filter_status === 'all' ? 'selected' : ''; ?> data-i18n="all_status"><?php echo isset($t['all_status']) ? $t['all_status'] : 'All Status'; ?></option>
                        <option value="completed" <?php echo $filter_status === 'completed' ? 'selected' : ''; ?> data-i18n="completed"><?php echo isset($t['completed']) ? $t['completed'] : 'Completed'; ?></option>
                        <option value="pending" <?php echo $filter_status === 'pending' ? 'selected' : ''; ?> data-i18n="pending"><?php echo isset($t['pending']) ? $t['pending'] : 'Pending'; ?></option>
                        <option value="failed" <?php echo $filter_status === 'failed' ? 'selected' : ''; ?> data-i18n="failed"><?php echo isset($t['failed']) ? $t['failed'] : 'Failed'; ?></option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold small" data-i18n="date_from"><?php echo isset($t['date_from']) ? $t['date_from'] : 'Date From'; ?></label>
                    <input type="date" name="date_from" class="form-control form-control-sm" value="<?php echo $date_from; ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold small" data-i18n="date_to"><?php echo isset($t['date_to']) ? $t['date_to'] : 'Date To'; ?></label>
                    <input type="date" name="date_to" class="form-control form-control-sm" value="<?php echo $date_to; ?>">
                </div>
                <div class="col-md-2">
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-un-primary btn-sm w-100" data-i18n="apply_filters">
                            <i class="bi bi-filter me-1"></i> <?php echo isset($t['apply_filters']) ? $t['apply_filters'] : 'Apply'; ?>
                        </button>
                        <a href="history.php" class="btn btn-un-outline btn-sm" data-i18n="clear_filters">
                            <i class="bi bi-arrow-counterclockwise"></i> <?php echo isset($t['clear_filters']) ? $t['clear_filters'] : 'Clear'; ?>
                        </a>
                    </div>
                </div>
                <div class="col-12">
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="?type=all&category=all&status=all" class="btn btn-sm filter-btn <?php echo ($filter_type === 'all' && $filter_category === 'all' && $filter_status === 'all') ? 'active' : 'btn-un-outline'; ?>">
                            <?php echo isset($t['all_transactions']) ? $t['all_transactions'] : 'All'; ?>
                        </a>
                        <a href="?type=credit&category=all&status=all" class="btn btn-sm filter-btn <?php echo ($filter_type === 'credit') ? 'active' : 'btn-un-outline'; ?>">
                            <i class="bi bi-arrow-down-circle text-success"></i> <?php echo isset($t['credits']) ? $t['credits'] : 'Credits'; ?>
                        </a>
                        <a href="?type=debit&category=all&status=all" class="btn btn-sm filter-btn <?php echo ($filter_type === 'debit') ? 'active' : 'btn-un-outline'; ?>">
                            <i class="bi bi-arrow-up-circle text-danger"></i> <?php echo isset($t['debits']) ? $t['debits'] : 'Debits'; ?>
                        </a>
                        <a href="?type=all&status=completed&category=all" class="btn btn-sm filter-btn <?php echo ($filter_status === 'completed') ? 'active' : 'btn-un-outline'; ?>">
                            <i class="bi bi-check-circle text-success"></i> <?php echo isset($t['completed']) ? $t['completed'] : 'Completed'; ?>
                        </a>
                        <a href="?type=all&status=pending&category=all" class="btn btn-sm filter-btn <?php echo ($filter_status === 'pending') ? 'active' : 'btn-un-outline'; ?>">
                            <i class="bi bi-clock text-warning"></i> <?php echo isset($t['pending']) ? $t['pending'] : 'Pending'; ?>
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Transactions Table -->
        <div class="card card-shadow p-0 animate-on-load animate-on-load-delay-3">
            <div class="table-responsive">
                <table class="table table-hover mb-0" id="statement-table">
                    <thead class="bg-un-light">
                        <tr>
                            <th class="ps-3 py-3" data-i18n="date"><?php echo isset($t['date']) ? $t['date'] : 'Date'; ?></th>
                            <th data-i18n="description"><?php echo isset($t['description']) ? $t['description'] : 'Description'; ?></th>
                            <th data-i18n="category"><?php echo isset($t['category']) ? $t['category'] : 'Category'; ?></th>
                            <th data-i18n="type"><?php echo isset($t['type']) ? $t['type'] : 'Type'; ?></th>
                            <th class="text-end" data-i18n="amount"><?php echo isset($t['amount']) ? $t['amount'] : 'Amount'; ?></th>
                            <th class="text-end">Balance</th>
                            <th data-i18n="status"><?php echo isset($t['status']) ? $t['status'] : 'Status'; ?></th>
                            <th class="text-end pe-3" data-i18n="reference"><?php echo isset($t['reference']) ? $t['reference'] : 'Reference'; ?></th>
                            <th class="text-center">Receipt</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($filtered_transactions) > 0): ?>
                            <?php foreach ($filtered_transactions as $transaction): ?>
                                <tr class="transaction-row">
                                    <td class="ps-3 py-2">
                                        <div class="small fw-semibold"><?php echo date('M d, Y', strtotime($transaction['date'])); ?></div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold"><?php echo htmlspecialchars($transaction['description']); ?></div>
                                    </td>
                                    <td>
                                        <span class="badge bg-un-blue bg-opacity-10 text-un-blue"><?php echo htmlspecialchars($transaction['category']); ?></span>
                                    </td>
                                    <td>
                                        <span class="type-badge <?php echo 'type-' . $transaction['type']; ?>">
                                            <?php echo ucfirst($transaction['type']); ?>
                                        </span>
                                    </td>
                                    <td class="text-end <?php echo $transaction['type'] === 'credit' ? 'text-success' : 'text-danger'; ?>">
                                        <?php echo $transaction['type'] === 'credit' ? '+' : '-'; ?>
                                        <?php echo ($transaction['currency'] ?? 'USD') === 'USD' ? '$' : htmlspecialchars($transaction['currency'] ?? 'USD', ENT_QUOTES, 'UTF-8') . ' '; ?><?php echo number_format($transaction['amount'], 2); ?>
                                    </td>
                                    <td class="text-end">$<?php echo number_format($transaction['balance'], 2); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo 'status-' . $transaction['status']; ?>">
                                            <?php echo ucfirst($transaction['status']); ?>
                                        </span>
                                    </td>
                                    <td class="text-end pe-3">
                                        <small class="text-muted"><?php echo htmlspecialchars($transaction['reference']); ?></small>
                                    </td>
                                    <td class="text-center">
                                        <?php if (!empty($transaction['receipt'])): ?>
                                            <a class="btn btn-sm btn-un-outline" href="history.php?<?php echo htmlspecialchars(http_build_query(['receipt' => $transaction['reference']]), ENT_QUOTES, 'UTF-8'); ?>" aria-label="View receipt for <?php echo htmlspecialchars($transaction['reference'], ENT_QUOTES, 'UTF-8'); ?>">
                                                <i class="bi bi-receipt"></i><span class="visually-hidden">View receipt</span>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" class="text-center py-5">
                                    <i class="bi bi-inbox fs-1 text-muted d-block mb-2"></i>
                                    <p class="text-muted" data-i18n="no_transactions"><?php echo isset($t['no_transactions']) ? $t['no_transactions'] : 'No transactions found matching your criteria.'; ?></p>
                                    <a href="history.php" class="btn btn-un-primary btn-sm" data-i18n="clear_filters"><?php echo isset($t['clear_filters']) ? $t['clear_filters'] : 'Clear Filters'; ?></a>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Pagination (Sample) -->
        <div class="d-flex justify-content-between align-items-center mt-3 animate-on-load animate-on-load-delay-4">
            <span class="text-muted small">Showing <?php echo count($filtered_transactions); ?> transactions</span>
            <nav aria-label="Page navigation">
                <ul class="pagination pagination-sm mb-0">
                    <li class="page-item disabled"><a class="page-link" href="#" tabindex="-1">Previous</a></li>
                    <li class="page-item active"><a class="page-link" href="#">1</a></li>
                    <li class="page-item"><a class="page-link" href="#">2</a></li>
                    <li class="page-item"><a class="page-link" href="#">3</a></li>
                    <li class="page-item"><a class="page-link" href="#">Next</a></li>
                </ul>
            </nav>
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
    <script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
    <script src="receipt-download.js?v=2"></script>
    <script>
        (function() {
            const receipt = document.getElementById('savedReceipt');
            const receiptStatus = document.getElementById('historyReceiptStatus');
            const saveReceiptButton = document.getElementById('saveHistoryReceiptButton');
            const shareReceiptButton = document.getElementById('shareHistoryReceiptButton');
            const cancelReceiptButton = document.getElementById('cancelHistoryReceiptButton');

            function setReceiptStatus(message) {
                if (receiptStatus) {
                    receiptStatus.textContent = message;
                }
            }

            if (receipt && saveReceiptButton) {
                saveReceiptButton.addEventListener('click', async function() {
                    try {
                        await window.saveReceiptAsImage(receipt, receiptStatus, saveReceiptButton);
                    } catch (error) {
                        console.error('Unable to save receipt:', error);
                    }
                });
            }

            if (receipt && cancelReceiptButton) {
                cancelReceiptButton.addEventListener('click', function() {
                    receipt.remove();
                });
            }

            if (receipt && shareReceiptButton) {
                shareReceiptButton.addEventListener('click', async function() {
                    try {
                        await window.shareReceiptAsImage(receipt, receiptStatus, shareReceiptButton);
                    } catch (error) {
                        if (error.name !== 'AbortError') {
                            console.error('Unable to share receipt image:', error);
                            setReceiptStatus(receipt.dataset.shareFailed || 'Could not share the receipt. Please try again.');
                        }
                    }
                });
            }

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
        })();
    </script>
</body>
</html>