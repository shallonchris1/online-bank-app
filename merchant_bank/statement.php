<?php
// Start session and check login
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
// Include the centralized language configuration
require_once 'language.php';
$statement_support_email = 'merchantbankonline@aol.com';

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
    if ($t['status'] === 'completed') {
        $total_balance += ($t['type'] === 'credit') ? $t['amount'] : -$t['amount'];
    }
}

$categories = array_unique(array_column($transactions, 'category'));

$statement_summary = [
    'total_transactions' => count($filtered_transactions),
    'total_credits' => $total_credits,
    'total_debits' => $total_debits,
    'net_balance' => $total_balance,
    'period' => [
        'from' => !empty($filtered_transactions) ? min(array_column($filtered_transactions, 'date')) : date('Y-m-d'),
        'to' => !empty($filtered_transactions) ? max(array_column($filtered_transactions, 'date')) : date('Y-m-d')
    ]
];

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
    <title>Merchant Bank · <?php echo isset($t['statement_title']) ? $t['statement_title'] : 'Account Statement'; ?></title>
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
        body.dark-mode .transaction-row:hover {
            background: rgba(201,168,76,0.08);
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
        body.dark-mode .type-credit { background: #1a2a1a; color: #51cf66; }
        body.dark-mode .type-debit { background: #2a1a1a; color: #ff6b6b; }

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
        body.dark-mode .status-completed { background: #1a2a1a; color: #51cf66; }
        body.dark-mode .status-pending { background: #2a1a1a; color: #ffa94d; }
        body.dark-mode .status-failed { background: #2a1a1a; color: #ff6b6b; }

        .filter-btn {
            border-radius: 30px;
            padding: 0.3rem 1rem;
            transition: all 0.3s ease;
        }
        .filter-btn.active {
            background: #1a5c9e;
            color: white;
        }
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
            border: 1px solid #e8edf5;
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
        }
        
        .quick-action-item:hover .quick-action-icon-wrapper {
            transform: scale(1.1) rotate(-3deg);
        }
        
        /* Individual icon colors */
        .qa-deposit .quick-action-icon-wrapper {
            background: linear-gradient(135deg, #e8f5e9, #c8e6c9);
            color: #2e7d32;
        }
        .qa-deposit:hover .quick-action-icon-wrapper {
            background: linear-gradient(135deg, #2e7d32, #1b5e20);
            color: #ffffff;
            box-shadow: 0 4px 15px rgba(46,125,50,0.3);
        }
        
        .qa-cards .quick-action-icon-wrapper {
            background: linear-gradient(135deg, #e3f2fd, #bbdefb);
            color: #1565c0;
        }
        .qa-cards:hover .quick-action-icon-wrapper {
            background: linear-gradient(135deg, #1565c0, #0d47a1);
            color: #ffffff;
            box-shadow: 0 4px 15px rgba(21,101,192,0.3);
        }
        
        .qa-invest .quick-action-icon-wrapper {
            background: linear-gradient(135deg, #f3e5f5, #e1bee7);
            color: #7b1fa2;
        }
        .qa-invest:hover .quick-action-icon-wrapper {
            background: linear-gradient(135deg, #7b1fa2, #4a148c);
            color: #ffffff;
            box-shadow: 0 4px 15px rgba(123,31,162,0.3);
        }
        
        .qa-imf-projects .quick-action-icon-wrapper {
            background: linear-gradient(135deg, #fff3e0, #ffe0b2);
            color: #e65100;
        }
        .qa-imf-projects:hover .quick-action-icon-wrapper {
            background: linear-gradient(135deg, #e65100, #bf360c);
            color: #ffffff;
            box-shadow: 0 4px 15px rgba(230,81,0,0.3);
        }
        
        .qa-exchange .quick-action-icon-wrapper {
            background: linear-gradient(135deg, #e0f7fa, #b2ebf2);
            color: #00838f;
        }
        .qa-exchange:hover .quick-action-icon-wrapper {
            background: linear-gradient(135deg, #00838f, #006064);
            color: #ffffff;
            box-shadow: 0 4px 15px rgba(0,131,143,0.3);
        }
        
        .qa-statements .quick-action-icon-wrapper {
            background: linear-gradient(135deg, #fce4ec, #f8bbd0);
            color: #ad1457;
        }
        .qa-statements:hover .quick-action-icon-wrapper {
            background: linear-gradient(135deg, #ad1457, #880e4f);
            color: #ffffff;
            box-shadow: 0 4px 15px rgba(173,20,87,0.3);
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
        
        /* Quick actions card header */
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
        
        /* Dark mode overrides for quick actions */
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
        
        /* Responsive quick actions */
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
        }

        /* Dark mode overrides */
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
        body.dark-mode .table-hover tbody tr:hover { background: rgba(201,168,76,0.05); color: #e0e4ed; }
        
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
        
        /* Print styles */
        @media print {
            .no-print { display: none !important; }
            .card-shadow { box-shadow: none !important; border: 1px solid #ddd !important; }
            body { background: white !important; }
            .table { color: #000 !important; }
            .bg-un-light { background: #f8f9fa !important; }
            .text-muted { color: #6c757d !important; }
            .btn { display: none !important; }
            .nav { display: none !important; }
            .navbar { display: none !important; }
            .footer-un { display: none !important; }
            .top-bar { display: none !important; }
        }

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

    <!-- NAVIGATION - Dashboard style (Cards & Deposit removed from navbar) -->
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
                    <li class="nav-item"><a class="nav-link" href="history.php" data-i18n="nav_history"><i class="bi bi-clock-history me-1"></i> <?php echo isset($t['nav_history']) ? $t['nav_history'] : 'History'; ?></a></li>
                    <li class="nav-item"><a class="nav-link active" href="statement.php" data-i18n="nav_statement"><i class="bi bi-file-earmark-text me-1"></i> <?php echo isset($t['nav_statement']) ? $t['nav_statement'] : 'Statement'; ?></a></li>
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
    <main class="container my-4 flex-grow-1" id="statement-content">
        <!-- Page Header -->
        <div class="row mb-4 animate-on-load">
            <div class="col-12 d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h4 class="fw-bold"><i class="bi bi-file-earmark-text text-un-gold me-2"></i> <span data-i18n="statement_title"><?php echo isset($t['statement_title']) ? $t['statement_title'] : 'Account Statement'; ?></span></h4>
                    <p class="subtitle-text" data-i18n="statement_subtitle"><?php echo isset($t['statement_subtitle']) ? $t['statement_subtitle'] : 'View and manage your transaction history'; ?></p>
                </div>
                <div class="d-flex gap-2 mt-2 mt-sm-0 no-print">
                    <button class="btn btn-un-outline btn-sm" onclick="window.print()">
                        <i class="bi bi-printer me-1"></i> <?php echo isset($t['print_statement']) ? $t['print_statement'] : 'Print'; ?>
                    </button>
                    <button class="btn btn-un-primary btn-sm" onclick="downloadPDF()">
                        <i class="bi bi-file-pdf me-1"></i> <?php echo isset($t['download_pdf']) ? $t['download_pdf'] : 'Download PDF'; ?>
                    </button>
                    <button class="btn btn-un-primary btn-sm" onclick="downloadCSV()">
                        <i class="bi bi-file-earmark-spreadsheet me-1"></i> <?php echo isset($t['download_csv']) ? $t['download_csv'] : 'Download CSV'; ?>
                    </button>
                </div>
            </div>
        </div>

        <!-- Statement Summary -->
        <div class="row g-3 mb-4 animate-on-load animate-on-load-delay-1">
            <div class="col-md-3 col-6">
                <div class="card card-shadow p-3 stat-summary">
                    <div class="stat-value"><?php echo $statement_summary['total_transactions']; ?></div>
                    <div class="stat-label" data-i18n="total_transactions"><?php echo isset($t['total_transactions']) ? $t['total_transactions'] : 'Total Transactions'; ?></div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card card-shadow p-3 stat-summary">
                    <div class="stat-value text-success">$<?php echo number_format($statement_summary['total_credits'], 2); ?></div>
                    <div class="stat-label" data-i18n="total_credits"><?php echo isset($t['total_credits']) ? $t['total_credits'] : 'Total Credits'; ?></div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card card-shadow p-3 stat-summary">
                    <div class="stat-value text-danger">$<?php echo number_format($statement_summary['total_debits'], 2); ?></div>
                    <div class="stat-label" data-i18n="total_debits"><?php echo isset($t['total_debits']) ? $t['total_debits'] : 'Total Debits'; ?></div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card card-shadow p-3 stat-summary">
                    <div class="stat-value <?php echo $statement_summary['net_balance'] >= 0 ? 'text-success' : 'text-danger'; ?>">
                        $<?php echo number_format($statement_summary['net_balance'], 2); ?>
                    </div>
                    <div class="stat-label" data-i18n="net_balance"><?php echo isset($t['net_balance']) ? $t['net_balance'] : 'Net Balance'; ?></div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="card card-shadow p-3 mb-4 animate-on-load animate-on-load-delay-2 no-print">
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
                        <a href="statement.php" class="btn btn-un-outline btn-sm" data-i18n="clear_filters">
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
                                        <?php echo $transaction['type'] === 'credit' ? '+' : '-'; ?> $<?php echo number_format($transaction['amount'], 2); ?>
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
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center py-5">
                                    <i class="bi bi-inbox fs-1 text-muted d-block mb-2"></i>
                                    <p class="text-muted" data-i18n="no_transactions"><?php echo isset($t['no_transactions']) ? $t['no_transactions'] : 'No transactions found matching your criteria.'; ?></p>
                                    <a href="statement.php" class="btn btn-un-primary btn-sm" data-i18n="clear_filters"><?php echo isset($t['clear_filters']) ? $t['clear_filters'] : 'Clear Filters'; ?></a>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Account Summary & Quick Actions -->
        <div class="row mt-4 g-4 animate-on-load animate-on-load-delay-4">
            <div class="col-md-7">
                <div class="card card-shadow p-4">
                    <h6 class="fw-bold mb-3" data-i18n="account_summary"><i class="bi bi-info-circle text-un-gold me-2"></i> <?php echo isset($t['account_summary']) ? $t['account_summary'] : 'Account Summary'; ?></h6>
                    <div class="row g-2">
                        <div class="col-6">
                            <div class="d-flex justify-content-between border-bottom py-2">
                                <span class="text-muted" data-i18n="account_holder"><?php echo isset($t['account_holder']) ? $t['account_holder'] : 'Account Holder'; ?></span>
                                <span class="fw-semibold">Michael J. Doe</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="d-flex justify-content-between border-bottom py-2">
                                <span class="text-muted" data-i18n="account_number_profile"><?php echo isset($t['account_number_profile']) ? $t['account_number_profile'] : 'Account Number'; ?></span>
                                <span class="fw-semibold">**** 8842</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="d-flex justify-content-between border-bottom py-2">
                                <span class="text-muted" data-i18n="statement_period"><?php echo isset($t['statement_period']) ? $t['statement_period'] : 'Statement Period'; ?></span>
                                <span class="fw-semibold"><?php echo date('M d, Y', strtotime($statement_summary['period']['from'])); ?> - <?php echo date('M d, Y', strtotime($statement_summary['period']['to'])); ?></span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="d-flex justify-content-between border-bottom py-2">
                                <span class="text-muted" data-i18n="currency_statement"><?php echo isset($t['currency_statement']) ? $t['currency_statement'] : 'Currency'; ?></span>
                                <span class="fw-semibold">USD</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-5">
                <!-- STYLED QUICK ACTIONS (Cards & Deposit remain here) -->
                <div class="card card-shadow p-4 no-print">
                    <div class="quick-actions-header">
                        <i class="bi bi-grid-3x3-gap-fill"></i>
                        <h6 data-i18n="quick_actions"><?php echo isset($t['quick_actions']) ? $t['quick_actions'] : 'Quick actions'; ?></h6>
                    </div>
                    <div class="quick-actions-grid">
                        <a href="deposit.php" class="quick-action-item qa-deposit">
                            <div class="quick-action-icon-wrapper">
                                <i class="bi bi-cash-stack"></i>
                            </div>
                            <span class="quick-action-label" data-i18n="deposit"><?php echo isset($t['deposit']) ? $t['deposit'] : 'Deposit'; ?></span>
                        </a>
                        <a href="cards.php" class="quick-action-item qa-cards">
                            <div class="quick-action-icon-wrapper">
                                <i class="bi bi-credit-card"></i>
                            </div>
                            <span class="quick-action-label" data-i18n="cards"><?php echo isset($t['cards']) ? $t['cards'] : 'Cards'; ?></span>
                        </a>
                        <a href="invest.php" class="quick-action-item qa-invest">
                            <div class="quick-action-icon-wrapper">
                                <i class="bi bi-graph-up"></i>
                            </div>
                            <span class="quick-action-label" data-i18n="invest"><?php echo isset($t['invest']) ? $t['invest'] : 'Invest'; ?></span>
                        </a>
                        <a href="imf-projects.php" class="quick-action-item qa-imf-projects">
                            <div class="quick-action-icon-wrapper">
                                <i class="bi bi-globe"></i>
                            </div>
                            <span class="quick-action-label" data-i18n="imf_projects"><?php echo isset($t['imf_projects']) ? $t['imf_projects'] : 'IMF Projects'; ?></span>
                        </a>
                        <a href="exchange.php" class="quick-action-item qa-exchange">
                            <div class="quick-action-icon-wrapper">
                                <i class="bi bi-arrow-repeat"></i>
                            </div>
                            <span class="quick-action-label" data-i18n="exchange"><?php echo isset($t['exchange']) ? $t['exchange'] : 'Exchange'; ?></span>
                        </a>
                        <a href="statement.php" class="quick-action-item qa-statements">
                            <div class="quick-action-icon-wrapper">
                                <i class="bi bi-file-earmark-pdf"></i>
                            </div>
                            <span class="quick-action-label" data-i18n="statements"><?php echo isset($t['statements']) ? $t['statements'] : 'Statements'; ?></span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Hidden PDF Content -->
    <div id="pdf-content" style="display: none;">
        <div class="header">
            <h2>🌍 Merchant Bank</h2>
            <p>Account Statement · IMF Associated</p>
            <p style="font-size: 0.9rem; color: #6c757d;">
                Account Holder: Michael J. Doe | Account: **** 8842
            </p>
            <p style="font-size: 0.9rem; color: #6c757d;">
                Period: <?php echo date('M d, Y', strtotime($statement_summary['period']['from'])); ?> - <?php echo date('M d, Y', strtotime($statement_summary['period']['to'])); ?>
            </p>
        </div>
        <div class="summary-grid">
            <div class="summary-item">
                <div class="value"><?php echo $statement_summary['total_transactions']; ?></div>
                <div class="label">Total Transactions</div>
            </div>
            <div class="summary-item">
                <div class="value" style="color: #28a745;">$<?php echo number_format($statement_summary['total_credits'], 2); ?></div>
                <div class="label">Total Credits</div>
            </div>
            <div class="summary-item">
                <div class="value" style="color: #dc3545;">$<?php echo number_format($statement_summary['total_debits'], 2); ?></div>
                <div class="label">Total Debits</div>
            </div>
            <div class="summary-item">
                <div class="value" style="color: <?php echo $statement_summary['net_balance'] >= 0 ? '#28a745' : '#dc3545'; ?>;">$<?php echo number_format($statement_summary['net_balance'], 2); ?></div>
                <div class="label">Net Balance</div>
            </div>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Description</th>
                    <th>Category</th>
                    <th>Type</th>
                    <th style="text-align: right;">Amount</th>
                    <th style="text-align: right;">Balance</th>
                    <th>Status</th>
                    <th style="text-align: right;">Reference</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($filtered_transactions as $transaction): ?>
                    <tr>
                        <td><?php echo date('M d, Y', strtotime($transaction['date'])); ?></td>
                        <td><?php echo htmlspecialchars($transaction['description']); ?></td>
                        <td><?php echo htmlspecialchars($transaction['category']); ?></td>
                        <td><?php echo ucfirst($transaction['type']); ?></td>
                        <td style="text-align: right; <?php echo $transaction['type'] === 'credit' ? 'color: #28a745;' : 'color: #dc3545;'; ?>">
                            <?php echo $transaction['type'] === 'credit' ? '+' : '-'; ?> $<?php echo number_format($transaction['amount'], 2); ?>
                        </td>
                        <td style="text-align: right;">$<?php echo number_format($transaction['balance'], 2); ?></td>
                        <td><?php echo ucfirst($transaction['status']); ?></td>
                        <td style="text-align: right;"><?php echo htmlspecialchars($transaction['reference']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div class="footer">
            <p>This is a computer-generated statement. No signature is required.</p>
            <p>For any questions, please contact <?php echo $statement_support_email; ?> or call +1 (202) 555-0147</p>
            <p>Generated on: <?php echo date('F d, Y H:i:s'); ?></p>
        </div>
    </div>

    <!-- Toast Container -->
    <div class="toast-container" id="toastContainer"></div>

    <!-- FOOTER -->
    <footer class="footer-un py-3 mt-4 no-print">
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
                <i class="bi bi-envelope-fill me-1"></i> <?php echo $statement_support_email; ?>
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

            function showToast(message, type = 'success') {
                const container = document.getElementById('toastContainer');
                const toast = document.createElement('div');
                toast.className = `toast-custom ${type}`;
                const icon = type === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill';
                toast.innerHTML = `
                    <i class="bi ${icon}"></i>
                    <span>${message}</span>
                `;
                container.appendChild(toast);
                
                setTimeout(() => {
                    toast.style.animation = 'slideOut 0.5s ease';
                    setTimeout(() => {
                        toast.remove();
                    }, 500);
                }, 4000);
            }

            function downloadPDF() {
                const element = document.getElementById('pdf-content');
                const opt = {
                    margin:        [10, 10, 10, 10],
                    filename:     'WorldGlabla_Statement_<?php echo date('Y-m-d'); ?>.pdf',
                    image:        { type: 'jpeg', quality: 0.98 },
                    html2canvas:  { scale: 2, letterRendering: true },
                    jsPDF:        { unit: 'mm', format: 'a4', orientation: 'portrait' }
                };
                
                showToast('Generating PDF... Please wait.', 'info');
                
                html2pdf().set(opt).from(element).save().then(function() {
                    showToast('✅ PDF downloaded successfully!', 'success');
                }).catch(function(err) {
                    showToast('❌ Error generating PDF. Please try again.', 'error');
                    console.error(err);
                });
            }

            function downloadCSV() {
                try {
                    const table = document.getElementById('statement-table');
                    const rows = table.querySelectorAll('tr');
                    let csvContent = '';
                    
                    const headers = [];
                    const headerRow = rows[0];
                    const headerCells = headerRow.querySelectorAll('th');
                    headerCells.forEach(cell => {
                        headers.push(cell.textContent.trim());
                    });
                    csvContent += headers.join(',') + '\n';
                    
                    for (let i = 1; i < rows.length; i++) {
                        const row = rows[i];
                        const cells = row.querySelectorAll('td');
                        
                        if (cells.length === 0) continue;
                        
                        const rowData = [];
                        cells.forEach(cell => {
                            let text = cell.textContent.trim();
                            text = text.replace(/,/g, '');
                            text = text.replace(/\$/g, '');
                            rowData.push(text);
                        });
                        csvContent += rowData.join(',') + '\n';
                    }
                    
                    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
                    const link = document.createElement('a');
                    const url = URL.createObjectURL(blob);
                    link.setAttribute('href', url);
                    link.setAttribute('download', `WorldGlabla_Statement_<?php echo date('Y-m-d'); ?>.csv`);
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                    URL.revokeObjectURL(url);
                    
                    showToast('✅ CSV downloaded successfully!', 'success');
                } catch (error) {
                    showToast('❌ Error generating CSV. Please try again.', 'error');
                    console.error(error);
                }
            }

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