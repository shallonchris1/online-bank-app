<?php
session_start();

// ===== Include language =====
require_once 'language.php';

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

require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'user_store.php';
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

// ===== Investment Projects =====
$investment_projects = [
    [
        'id' => 1,
        'name' => 'Economic Resilience Initiative',
        'description' => 'Support policy and financing programs that strengthen economic stability and help countries prepare for external shocks.',
        'min_invest' => 500,
        'expected_return' => '12-15%',
        'duration' => '24 months',
        'risk' => 'Medium',
        'focus_area' => 'Macroeconomic stability',
        'raised' => 450000,
        'goal' => 1000000,
        'investors' => 342
    ],
    [
        'id' => 2,
        'name' => 'Public Finance Modernization',
        'description' => 'Support efforts to improve revenue administration, budget planning, and transparent management of public resources.',
        'min_invest' => 250,
        'expected_return' => '8-10%',
        'duration' => '18 months',
        'risk' => 'Low',
        'focus_area' => 'Fiscal policy and governance',
        'raised' => 275000,
        'goal' => 500000,
        'investors' => 189
    ],
    [
        'id' => 3,
        'name' => 'Climate and Financial Stability',
        'description' => 'Support analysis of climate-related economic risks and policies that strengthen financial-sector resilience.',
        'min_invest' => 100,
        'expected_return' => '6-8%',
        'duration' => '12 months',
        'risk' => 'Low',
        'focus_area' => 'Climate-related financial risk',
        'raised' => 89000,
        'goal' => 200000,
        'investors' => 456
    ],
    [
        'id' => 4,
        'name' => 'Inclusive Growth and Financial Access',
        'description' => 'Support economic policies that broaden access to financial services and expand participation in sustainable growth.',
        'min_invest' => 200,
        'expected_return' => '10-14%',
        'duration' => '36 months',
        'risk' => 'High',
        'focus_area' => 'Inclusive economic growth',
        'raised' => 320000,
        'goal' => 750000,
        'investors' => 267
    ]
];

$investment_success = '';
$investment_error = '';

if (isset($_GET['cancel_investment'])) {
    unset($_SESSION['pending_investment']);
    $_SESSION['show_pin_modal'] = false;
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// ===== Handle Investment with PIN =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Check if it's the investment submission
    if (isset($_POST['invest_project'])) {
        $project_id = intval($_POST['project_id'] ?? 0);
        $amount = floatval($_POST['invest_amount'] ?? 0);
        $_SESSION['pending_investment'] = [
            'project_id' => $project_id,
            'amount' => $amount
        ];
        // Show PIN modal
        $_SESSION['show_pin_modal'] = true;
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
    
    // Check if it's PIN verification
    if (isset($_POST['verify_pin'])) {
        $entered_pin = trim($_POST['pin_code'] ?? '');
        $expected_pin = '2233';
        
        if ($entered_pin === $expected_pin) {
            // PIN is correct - process the investment
            $pending = $_SESSION['pending_investment'] ?? null;
            
            if ($pending) {
                $project_id = $pending['project_id'];
                $amount = $pending['amount'];
                
                $project_found = false;
                $project_name = '';
                
                foreach ($investment_projects as $project) {
                    if ($project['id'] === $project_id) {
                        $project_found = true;
                        $project_name = $project['name'];
                        break;
                    }
                }
                
                if (!$project_found) {
                    $investment_error = $t['invest_error_project'] ?? 'Project not found.';
                } elseif ($amount < 100) {
                    $investment_error = $t['invest_error_min'] ?? 'Minimum investment is $100.00.';
                } elseif ($amount > ($user_info['balance'] ?? 0)) {
                    $investment_error = $t['invest_insufficient'] ?? 'Insufficient funds for investment.';
                } else {
                    // Deduct from balance
                    $user_info['balance'] -= $amount;
                    $user_data[$user_id]['balance'] = $user_info['balance'];
                    saveAllUsersToDatabase($user_data);
                    
                    $investment_success = "✅ $" . number_format($amount, 2) . " invested in " . htmlspecialchars($project_name) . " successfully!";
                    $display_balance = number_format($user_info['balance'] ?? 0, 2);
                }
                
                // Clear pending investment
                unset($_SESSION['pending_investment']);
                $_SESSION['show_pin_modal'] = false;
            }
        } else {
            $investment_error = "❌ Invalid PIN. Please try again.";
            $_SESSION['show_pin_modal'] = true; // Keep modal open
        }
    }
}

// Check if PIN modal should be shown
$show_pin_modal = $_SESSION['show_pin_modal'] ?? false;
?>
<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>" class="<?php echo $dark_mode_class; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $t['invest_title'] ?? 'Investments'; ?></title>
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
        
        .account-number { color: #0a2f5a; font-weight: 700; }
        body.dark-mode .account-number { color: #e0e4ed !important; }
        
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
        body.dark-mode .card-body .fw-bold { color: #e0e4ed !important; }
        body.dark-mode .card-body .fw-semibold { color: #e0e4ed !important; }
        body.dark-mode .card-body small { color: #a8b2c9 !important; }
        body.dark-mode .card-body .text-muted { color: #a8b2c9 !important; }
        body.dark-mode .card-body .stat-label { color: #a8b2c9 !important; }
        body.dark-mode .card-body .stat-value { color: #e0e4ed !important; }
        body.dark-mode .modal-content { background: #1e2638; color: #e0e4ed; }
        body.dark-mode .modal-header { border-bottom: 1px solid #2a3448; }
        body.dark-mode .modal-footer { border-top: 1px solid #2a3448; }
        body.dark-mode .modal-header .btn-close { filter: invert(1); }
        
        .page-title { color: #0a2f5a; font-weight: 700; font-size: 1.8rem; margin-bottom: 0.25rem; }
        .page-subtitle { color: #6c757d; font-size: 0.95rem; margin-bottom: 1.5rem; }
        
        /* ===== Bigger investment cards and typography ===== */
        .invest-card { border-radius: 24px; padding: 2rem; }
        .invest-item {
            border-left: 4px solid #c9a84c;
            padding: 0.35rem;
            border-radius: 18px;
            transition: all 0.3s ease;
            background: #f8faff;
            min-height: 100%;
        }
        .invest-item:hover { background: #f0f4fa; transform: translateY(-3px); }
        body.dark-mode .invest-item { background: #2a3448; }
        body.dark-mode .invest-item:hover { background: #3a4a5a; }
        
        .invest-item .card-body { padding: 1.2rem !important; }
        .invest-item h5 { font-size: 1.18rem !important; font-weight: 700 !important; line-height: 1.35; }
        .invest-item .badge { font-size: 0.75rem !important; }
        .invest-item p { font-size: 0.95rem !important; margin-bottom: 0.85rem !important; line-height: 1.55; }
        .invest-item .row .col-6 span { font-size: 0.8rem !important; }
        .invest-item .row .col-6 div { font-size: 0.95rem !important; font-weight: 600 !important; }
        .invest-item .small { font-size: 0.85rem !important; }
        .invest-item .input-group .form-control { font-size: 0.95rem !important; padding: 0.7rem 0.9rem !important; }
        .invest-item .input-group .btn { font-size: 0.95rem !important; padding: 0.7rem 1rem !important; }
        .invest-item .progress-bar-custom { height: 7px !important; }
        /* ===== END BIGGER CARD STYLES ===== */
        
        /* ===== FIX: IMF badge visible in dark mode ===== */
        .sdg-badge {
            background: #ffc107;
            color: #212529;
            padding: 0.2rem 0.6rem;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
        }
        body.dark-mode .sdg-badge {
            background: #ffd43b;
            color: #1a1a1a;
        }
        /* In the project cards */
        .invest-item .badge.bg-un-gold {
            background: #c9a84c !important;
            color: #0a2f5a !important;
        }
        body.dark-mode .invest-item .badge.bg-un-gold {
            background: #ffd43b !important;
            color: #121826 !important;
        }
        /* ===== END IMF BADGE FIX ===== */
        
        .risk-low { color: #28a745; }
        body.dark-mode .risk-low { color: #51cf66 !important; }
        .risk-medium { color: #ffc107; }
        body.dark-mode .risk-medium { color: #ffd43b !important; }
        .risk-high { color: #dc3545; }
        body.dark-mode .risk-high { color: #ff6b6b !important; }
        
        .progress-bar-custom {
            height: 8px;
            border-radius: 10px;
            background: #e8edf5;
            overflow: hidden;
        }
        .progress-bar-custom .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #c9a84c, #b3923a);
            border-radius: 10px;
            transition: width 1s ease;
        }
        body.dark-mode .progress-bar-custom { background: #3a4a5a; }
        body.dark-mode .progress-bar-custom .progress-fill { background: linear-gradient(90deg, #c9a84c, #e6c84c); }
        
        .stat-value { color: #0a2f5a; }
        body.dark-mode .stat-value { color: #e0e4ed !important; }
        
        /* PIN Modal */
        .pin-input {
            text-align: center;
            font-size: 1.5rem;
            letter-spacing: 10px;
            font-weight: 700;
            padding: 0.5rem;
        }
        
        @media (max-width: 576px) {
            .balance-amount { font-size: 1.8rem; }
            .navbar-brand .bank-match { font-size: 1.2rem !important; }
            .invest-item .card-body { padding: 0.75rem !important; }
            .invest-item h5 { font-size: 0.95rem !important; }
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
                    <li class="nav-item"><a class="nav-link" href="transfer.php"><i class="bi bi-arrow-left-right me-1"></i> <?php echo $t['nav_transfers'] ?? 'Transfers'; ?></a></li>
                    <li class="nav-item"><a class="nav-link" href="history.php"><i class="bi bi-clock-history me-1"></i> <?php echo $t['nav_history'] ?? 'History'; ?></a></li>
                    <li class="nav-item"><a class="nav-link active" href="invest.php"><i class="bi bi-graph-up me-1"></i> <?php echo $t['nav_invest'] ?? 'Invest'; ?></a></li>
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
        <div class="row">
            <div class="col-lg-12">
                <h2 class="page-title"><i class="bi bi-graph-up-arrow text-un-gold me-2"></i> <?php echo $t['invest_title'] ?? 'Investments'; ?></h2>
                <p class="page-subtitle"><?php echo $t['invest_subtitle'] ?? 'Grow your wealth with IMF-backed investments'; ?></p>
            </div>
        </div>

        <!-- Investment Stats -->
        <div class="row g-3 mb-4">
            <div class="col-md-3 col-6">
                <div class="card card-shadow p-3 text-center">
                    <div class="stat-icon"><i class="bi bi-wallet2 fs-2 text-un-gold"></i></div>
                    <div class="stat-value fw-bold" style="font-size:1.3rem;">$<?php echo $display_balance; ?></div>
                    <div class="stat-label text-muted small"><?php echo $t['invest_available_funds'] ?? 'Available Funds'; ?></div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card card-shadow p-3 text-center">
                    <div class="stat-icon"><i class="bi bi-graph-up fs-2 text-success"></i></div>
                    <div class="stat-value fw-bold" style="font-size:1.3rem;color:#28a745;"><?php echo $t['invest_returns'] ?? 'Returns'; ?></div>
                    <div class="stat-label text-muted small"><?php echo $t['invest_roi'] ?? 'ROI'; ?>: 14.2%</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card card-shadow p-3 text-center">
                    <div class="stat-icon"><i class="bi bi-briefcase fs-2 text-un-gold"></i></div>
                    <div class="stat-value fw-bold" style="font-size:1.3rem;">4</div>
                    <div class="stat-label text-muted small"><?php echo $t['invest_projects'] ?? 'Active Projects'; ?></div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card card-shadow p-3 text-center">
                    <div class="stat-icon"><i class="bi bi-people fs-2 text-primary"></i></div>
                    <div class="stat-value fw-bold" style="font-size:1.3rem;">1,254</div>
                    <div class="stat-label text-muted small"><?php echo $t['unprojects_donors'] ?? 'Investors'; ?></div>
                </div>
            </div>
        </div>

        <!-- Investment Projects -->
        <div class="row">
            <div class="col-lg-12">
                <h4 class="mb-3"><i class="bi bi-list-check text-un-gold me-2"></i> <?php echo $t['invest_projects'] ?? 'Available Projects'; ?></h4>
            </div>
            
            <?php if ($investment_success): ?>
                <div class="col-12">
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle-fill me-2"></i> <?php echo $investment_success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if ($investment_error): ?>
                <div class="col-12">
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo $investment_error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php foreach ($investment_projects as $project): ?>
                <div class="col-md-4 col-lg-4 mb-3">
                    <div class="card card-shadow invest-item">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <h5 class="fw-bold mb-0"><?php echo htmlspecialchars($project['name']); ?></h5>
                                <span class="badge bg-un-gold text-dark"><?php echo htmlspecialchars($project['focus_area']); ?></span>
                            </div>
                            <p class="text-muted small mb-2"><?php echo htmlspecialchars($project['description']); ?></p>
                            
                            <div class="row g-1 mb-2">
                                <div class="col-6">
                                    <span class="text-muted small"><?php echo $t['invest_min_invest'] ?? 'Min'; ?></span>
                                    <div class="fw-bold">$<?php echo number_format($project['min_invest']); ?></div>
                                </div>
                                <div class="col-6">
                                    <span class="text-muted small"><?php echo $t['invest_expected_return'] ?? 'Return'; ?></span>
                                    <div class="fw-bold text-success"><?php echo $project['expected_return']; ?></div>
                                </div>
                                <div class="col-6">
                                    <span class="text-muted small"><?php echo $t['invest_duration'] ?? 'Duration'; ?></span>
                                    <div class="fw-bold"><?php echo $project['duration']; ?></div>
                                </div>
                                <div class="col-6">
                                    <span class="text-muted small"><?php echo $t['invest_risk'] ?? 'Risk'; ?></span>
                                    <div class="fw-bold <?php 
                                        echo $project['risk'] === 'Low' ? 'risk-low' : ($project['risk'] === 'Medium' ? 'risk-medium' : 'risk-high'); 
                                    ?>"><?php echo $t['invest_' . strtolower($project['risk'])] ?? $project['risk']; ?></div>
                                </div>
                            </div>
                            
                            <div class="mb-2">
                                <div class="d-flex justify-content-between small">
                                    <span><?php echo $t['unprojects_raised'] ?? 'Raised'; ?>: $<?php echo number_format($project['raised']); ?></span>
                                    <span><?php echo $t['unprojects_goal'] ?? 'Goal'; ?>: $<?php echo number_format($project['goal']); ?></span>
                                </div>
                                <div class="progress-bar-custom">
                                    <div class="progress-fill" style="width: <?php echo min(($project['raised'] / $project['goal']) * 100, 100); ?>%"></div>
                                </div>
                                <div class="d-flex justify-content-between small mt-1">
                                    <span><?php echo round(($project['raised'] / $project['goal']) * 100); ?>%</span>
                                    <span><?php echo $project['investors']; ?> <?php echo $t['unprojects_donors'] ?? 'investors'; ?></span>
                                </div>
                            </div>
                            
                            <form method="POST" action="" class="mt-2">
                                <input type="hidden" name="project_id" value="<?php echo $project['id']; ?>">
                                <input type="hidden" name="invest_project" value="1">
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" name="invest_amount" class="form-control" placeholder="<?php echo $t['invest_amount_placeholder'] ?? 'Amount'; ?>" min="<?php echo $project['min_invest']; ?>" step="1" required>
                                    <button type="submit" class="btn btn-un-gold"><?php echo $t['invest_invest_button'] ?? 'Invest'; ?></button>
                                </div>
                                <small class="text-muted"><?php echo $t['invest_min_invest'] ?? 'Min'; ?>: $<?php echo number_format($project['min_invest']); ?></small>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Quick Links -->
        <div class="row mt-4 g-3">
            <div class="col-md-3">
                <a href="deposit.php" class="text-decoration-none">
                    <div class="card card-shadow p-3 text-center">
                        <i class="bi bi-cash-stack fs-2 text-un-gold"></i>
                        <strong><?php echo $t['deposit'] ?? 'Deposit'; ?></strong>
                    </div>
                </a>
            </div>
            <div class="col-md-3">
                <a href="transfer.php" class="text-decoration-none">
                    <div class="card card-shadow p-3 text-center">
                        <i class="bi bi-send-fill fs-2 text-un-gold"></i>
                        <strong><?php echo $t['nav_transfers'] ?? 'Transfer'; ?></strong>
                    </div>
                </a>
            </div>
            <div class="col-md-3">
                <a href="profile.php" class="text-decoration-none">
                    <div class="card card-shadow p-3 text-center">
                        <i class="bi bi-person-circle fs-2 text-un-gold"></i>
                        <strong><?php echo $t['nav_profile'] ?? 'Profile'; ?></strong>
                    </div>
                </a>
            </div>
            <div class="col-md-3">
                <a href="imf-projects.php" class="text-decoration-none">
                    <div class="card card-shadow p-3 text-center">
                        <i class="bi bi-globe2 fs-2 text-un-gold"></i>
                        <strong><?php echo $t['nav_imf_projects'] ?? 'IMF Projects'; ?></strong>
                    </div>
                </a>
            </div>
        </div>
    </main>

    <!-- ===== PIN VERIFICATION MODAL ===== -->
    <?php if ($show_pin_modal): ?>
    <div class="modal fade show d-block" id="pinModal" tabindex="-1" style="display:block; background:rgba(0,0,0,0.5);" aria-modal="true" role="dialog">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        <i class="bi bi-shield-lock text-un-gold me-2"></i> 
                        <?php echo $t['invest_pin_title'] ?? 'Verify Your PIN'; ?>
                    </h5>
                    <a href="<?php echo $_SERVER['PHP_SELF']; ?>?cancel_investment=1" class="btn-close" aria-label="Close"></a>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <p class="text-muted"><?php echo $t['invest_pin_subtitle'] ?? 'Enter your 4-digit PIN to confirm this investment.'; ?></p>
                        <!-- REMOVED: Default PIN alert box -->
                        <div class="form-group">
                            <label class="form-label fw-semibold"><?php echo $t['invest_pin_label'] ?? 'Enter PIN'; ?></label>
                            <input type="password" name="pin_code" class="form-control pin-input" placeholder="••••" maxlength="4" pattern="[0-9]{4}" inputmode="numeric" required autofocus>
                            <small class="text-muted"><?php echo $t['invest_pin_hint'] ?? '4-digit PIN'; ?></small>
                        </div>
                        <input type="hidden" name="verify_pin" value="1">
                    </div>
                    <div class="modal-footer">
                        <a href="<?php echo $_SERVER['PHP_SELF']; ?>?cancel_investment=1" class="btn btn-admin-outline"><?php echo $t['invest_pin_cancel'] ?? 'Cancel'; ?></a>
                        <button type="submit" class="btn btn-un-gold">
                            <i class="bi bi-check-circle me-2"></i> <?php echo $t['invest_pin_confirm'] ?? 'Confirm Investment'; ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>
    <!-- ===== END PIN MODAL ===== -->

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
        })();
    </script>
</body>
</html>