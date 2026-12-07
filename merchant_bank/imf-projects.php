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

// Sample IMF Projects data
$imf_projects = [
    [
        'id' => 1,
        'title' => 'Macroeconomic Resilience Program',
        'category' => 'Economic stability and crisis preparedness',
        'description' => 'Supporting country-led policies that strengthen economic stability, rebuild financial buffers, and improve preparedness for external shocks.',
        'goal' => 5000000.00,
        'raised' => 3200000.00,
        'donors' => 2847,
        'status' => 'active',
        'image' => 'water',
        'location' => 'Sub-Saharan Africa',
        'sdg' => 'Macroeconomic stability',
        'impact' => 'Stronger policy frameworks and crisis readiness',
        'start_date' => '2025-03-01',
        'end_date' => '2028-03-01'
    ],
    [
        'id' => 2,
        'title' => 'Public Finance Capacity Initiative',
        'category' => 'Fiscal policy and institutional capacity',
        'description' => 'Providing technical assistance to improve budget planning, revenue administration, public financial management, and transparent fiscal reporting.',
        'goal' => 3500000.00,
        'raised' => 2800000.00,
        'donors' => 1956,
        'status' => 'active',
        'image' => 'education',
        'location' => 'South Asia & Africa',
        'sdg' => 'Fiscal governance',
        'impact' => 'Stronger public finance institutions',
        'start_date' => '2025-06-15',
        'end_date' => '2027-12-31'
    ],
    [
        'id' => 3,
        'title' => 'Climate and Financial Stability',
        'category' => 'Climate-related macroeconomic risk',
        'description' => 'Helping policymakers assess climate-related economic risks, strengthen financial-sector resilience, and design fiscally sustainable transition plans.',
        'goal' => 8000000.00,
        'raised' => 4500000.00,
        'donors' => 4123,
        'status' => 'active',
        'image' => 'climate',
        'location' => 'Global',
        'sdg' => 'Climate risk analysis',
        'impact' => 'Improved resilience planning and risk assessment',
        'start_date' => '2025-01-01',
        'end_date' => '2030-01-01'
    ],
    [
        'id' => 4,
        'title' => 'Food Price and External Stability',
        'category' => 'Price stability and targeted policy response',
        'description' => 'Supporting analysis of food-price shocks and their effects on inflation, public finances, and external balances, with policy advice to protect economic stability.',
        'goal' => 6000000.00,
        'raised' => 1800000.00,
        'donors' => 1456,
        'status' => 'active',
        'image' => 'hunger',
        'location' => 'East Africa & South Asia',
        'sdg' => 'Price and balance-of-payments stability',
        'impact' => 'Better-informed responses to economic shocks',
        'start_date' => '2025-04-01',
        'end_date' => '2028-06-30'
    ],
    [
        'id' => 5,
        'title' => 'Inclusive Growth and Opportunity',
        'category' => 'Inclusive economic participation',
        'description' => 'Examining how fiscal, labor-market, and financial-sector policies can broaden access to economic opportunity and support durable, inclusive growth.',
        'goal' => 4500000.00,
        'raised' => 2200000.00,
        'donors' => 1678,
        'status' => 'active',
        'image' => 'gender',
        'location' => 'Global',
        'sdg' => 'Inclusive growth',
        'impact' => 'Policy options that widen participation in the economy',
        'start_date' => '2025-02-15',
        'end_date' => '2028-02-15'
    ],
    [
        'id' => 6,
        'title' => 'Infrastructure Investment and Debt Sustainability',
        'category' => 'Public investment and fiscal sustainability',
        'description' => 'Helping governments evaluate public investment plans, strengthen project appraisal, and manage fiscal risks while preserving debt sustainability.',
        'goal' => 7000000.00,
        'raised' => 1500000.00,
        'donors' => 982,
        'status' => 'coming_soon',
        'image' => 'cities',
        'location' => 'Latin America & Africa',
        'sdg' => 'Public investment management',
        'impact' => 'More transparent investment planning and fiscal-risk management',
        'start_date' => '2026-01-01',
        'end_date' => '2029-12-31'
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

$total_projects = count($imf_projects);
$active_projects = 0;
$total_raised = 0;
$total_goal = 0;
$total_donors = 0;

foreach ($imf_projects as $project) {
    if ($project['status'] === 'active') {
        $active_projects++;
    }
    $total_raised += $project['raised'];
    $total_goal += $project['goal'];
    $total_donors += $project['donors'];
}

$form_data = []; // Initialize form data

// Handle contribution with PIN verification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'contribute') {
        $_SESSION['pending_contribution'] = [
            'project_id' => intval($_POST['project_id'] ?? 0),
            'contributor_name' => trim($_POST['contributor_name'] ?? ''),
            'contributor_email' => trim($_POST['contributor_email'] ?? ''),
            'contribution_amount' => floatval($_POST['contribution_amount'] ?? 0),
            'contribution_message' => trim($_POST['contribution_message'] ?? ''),
            'anonymous' => isset($_POST['anonymous']) ? 'yes' : 'no',
            'project_title' => $_POST['project_title'] ?? ''
        ];
        header("Location: " . $_SERVER['PHP_SELF'] . "?step=pin");
        exit();
    } elseif ($_POST['action'] === 'verify_pin') {
        $entered_pin = trim($_POST['pin'] ?? '');
        $correct_pin = '2233';
        
        $errors = array();
        
        if (empty($entered_pin)) {
            $errors[] = "Please enter your PIN.";
        } elseif (!preg_match("/^[0-9]{4}$/", $entered_pin)) {
            $errors[] = "PIN must be exactly 4 digits.";
        } elseif ($entered_pin !== $correct_pin) {
            $errors[] = "Invalid PIN. Please try again.";
        }
        
        if (empty($errors)) {
            $pending = $_SESSION['pending_contribution'] ?? null;
            if ($pending) {
                $project_title = $pending['project_title'];
                $contribution_amount = $pending['contribution_amount'];
                
                $success_message = "✅ Thank you for your contribution of \$" . number_format($contribution_amount, 2) . " to <strong>" . htmlspecialchars($project_title) . "</strong>!<br>
                <small>PIN verified successfully. Your support helps us advance IMF development initiatives.</small>";
                $_SESSION['success_message'] = $success_message;
                unset($_SESSION['pending_contribution']);
                header("Location: " . strtok($_SERVER['REQUEST_URI'], '?'));
                exit();
            } else {
                $errors[] = "Contribution session expired. Please try again.";
                $_SESSION['error_messages'] = $errors;
                header("Location: " . strtok($_SERVER['REQUEST_URI'], '?'));
                exit();
            }
        } else {
            $_SESSION['error_messages'] = $errors;
            header("Location: " . $_SERVER['PHP_SELF'] . "?step=pin");
            exit();
        }
    }
}

// Handle session messages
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

$show_pin_modal = isset($_GET['step']) && $_GET['step'] === 'pin' && isset($_SESSION['pending_contribution']);
$pending_contribution = $_SESSION['pending_contribution'] ?? null;

// Determine toggle label
$toggle_label = $_SESSION['dark_mode'] ? 'Dark' : 'Light';

// Language helper function with fallbacks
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
    <title>Merchant Bank · <?php echo t('imf_projects_title', 'IMF Projects'); ?></title>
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

        .project-card { transition: all 0.3s ease; overflow: hidden; }
        .project-card:hover { transform: translateY(-6px); }
        .project-icon { font-size: 3rem; margin-bottom: 0.5rem; }
        .funding-progress {
            background: #e9ecef;
            border-radius: 4px;
            overflow: hidden;
        }
        .funding-progress .progress-bar { transition: width 1s ease; }
        .project-status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        .status-active { background: #e8f5e9; color: #28a745; }
        .status-coming-soon { background: #fff3e0; color: #ff9800; }
        body.dark-mode .status-active { background: #1a2a1a; color: #51cf66; }
        body.dark-mode .status-coming-soon { background: #2a1a1a; color: #ffa94d; }

        .stat-card { text-align: center; padding: 1.5rem; }
        .stat-card .stat-value { font-size: 2rem; font-weight: 700; color: #1a5c9e; }
        .stat-card .stat-label { font-size: 0.85rem; color: #6c757d; font-weight: 500; }
        body.dark-mode .stat-card .stat-value { color: #7eb8e6; }
        body.dark-mode .stat-card .stat-label { color: #a8b2c9; }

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
        body.dark-mode .pin-input::placeholder { color: #8a9bb5; }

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
        body.dark-mode .footer-un { background: #121826; }
        body.dark-mode .btn-un-outline { border-color: #c9a84c; color: #c9a84c; }
        body.dark-mode .btn-un-outline:hover { background: #c9a84c; color: #121826; }
        body.dark-mode .support-number { color: #c9a84c; }
        body.dark-mode .text-muted { color: #a8b2c9 !important; }
        body.dark-mode .form-control { background-color: #2a3448; color: #e0e4ed; border-color: #4a5a7a; }
        body.dark-mode .form-control:focus { background-color: #2a3448; color: #e0e4ed; border-color: #c9a84c; box-shadow: 0 0 0 3px rgba(201,168,76,0.1); }
        body.dark-mode .form-control::placeholder { color: #8a9bb5; }
        body.dark-mode .form-select { background-color: #2a3448; color: #e0e4ed; border-color: #4a5a7a; }
        body.dark-mode .form-select:focus { border-color: #c9a84c; box-shadow: 0 0 0 3px rgba(201,168,76,0.1); }
        body.dark-mode .funding-progress { background: #2a3448; }
        body.dark-mode .modal-content { background: #1e2638 !important; color: #e0e4ed !important; border-color: #2a3448 !important; box-shadow: 0 20px 45px rgba(0,0,0,0.45); }
        body.dark-mode .modal-header, body.dark-mode .modal-footer { background: #1a2233 !important; color: #e0e4ed !important; border-color: #2a3448 !important; }
        body.dark-mode .modal-title, body.dark-mode .btn-close { color: #e0e4ed !important; }
        body.dark-mode .pin-modal .modal-content { background: #1e2638 !important; border-color: #c9a84c; }
        body.dark-mode .pin-modal .modal-header { border-color: #c9a84c; }
        body.dark-mode .pin-modal .modal-footer { border-color: #c9a84c; }
        body.dark-mode .modal-content .form-label { color: #e0e4ed !important; }
        body.dark-mode .modal-content .bg-un-light { background: linear-gradient(135deg, #1a2233, #252f44) !important; border: 1px solid #2a3448; }
        body.dark-mode .modal-content .bg-un-light .text-muted { color: #a8b2c9 !important; }
        body.dark-mode .modal-content .bg-un-light .fw-semibold { color: #e0e4ed !important; }
        body.dark-mode .modal-content .alert-info { background: linear-gradient(135deg, #1a2a3a, #0d1f2d) !important; border-color: #1a5c9e !important; color: #b8d4f0 !important; }
        body.dark-mode .modal-content .alert-info i { color: #4a9eff !important; }
        body.dark-mode .modal-content .alert-info span { color: #b8d4f0 !important; }
        body.dark-mode .form-check-label { color: #e0e4ed !important; }
        body.dark-mode .form-check-input { background-color: #2a3448; border-color: #4a5a7a; }
        body.dark-mode .form-check-input:checked { background-color: #c9a84c; border-color: #c9a84c; }
        
        /* LOGOUT BUTTON */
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
        
        .toggle-switch { position: relative; width: 52px; height: 28px; background: #ced4da; border-radius: 30px; cursor: pointer; transition: background 0.4s ease; flex-shrink: 0; }
        .toggle-switch .slider { position: absolute; top: 3px; left: 3px; width: 22px; height: 22px; background: white; border-radius: 50%; transition: transform 0.4s cubic-bezier(0.34, 1.56, 0.64, 1), background 0.3s; box-shadow: 0 2px 4px rgba(0,0,0,0.2); }
        body.dark-mode .toggle-switch { background: #4a5a7a; }
        body.dark-mode .toggle-switch .slider { transform: translateX(24px); background: #c9a84c; }
        .toggle-label { font-size: 0.85rem; font-weight: 500; margin-right: 8px; transition: color 0.3s; }
        
        @media (max-width: 768px) {
            .stat-card .stat-value { font-size: 1.4rem; }
            .pin-input { width: 160px; font-size: 1.6rem; letter-spacing: 0.3rem; }
        }
        @media (max-width: 576px) { 
            .navbar-brand .bank-match { font-size: 1.2rem !important; }
            .stat-card .stat-value { font-size: 1.2rem; }
            .project-icon { font-size: 2rem; }
            .pin-input { width: 140px; font-size: 1.4rem; letter-spacing: 0.2rem; }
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
                    <li class="nav-item"><a class="nav-link" href="history.php"><i class="bi bi-clock-history me-1"></i> <?php echo t('nav_history', 'History'); ?></a></li>
                    <li class="nav-item"><a class="nav-link active" href="imf-projects.php"><i class="bi bi-globe me-1"></i> <?php echo t('nav_imf_projects', 'IMF Projects'); ?></a></li>
                    <li class="nav-item"><a class="nav-link" href="profile.php"><i class="bi bi-person-circle me-1"></i> <?php echo t('nav_profile', 'Profile'); ?></a></li>
                    <li class="nav-item">
                        <a class="btn btn-logout" href="logout.php">
                            <i class="bi bi-box-arrow-right me-1"></i> <?php echo t('nav_logout', 'Logout'); ?>
                        </a>
                    </li>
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
                <h4 class="fw-bold"><i class="bi bi-globe text-un-gold me-2"></i> <span data-i18n="imf_projects_title"><?php echo t('imf_projects_title', 'IMF Projects'); ?></span></h4>
                <p class="subtitle-text" data-i18n="imf_projects_subtitle"><?php echo t('imf_projects_subtitle', 'Explore projects supported by IMF development initiatives.'); ?></p>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row g-3 mb-4 animate-on-load animate-on-load-delay-1">
            <div class="col-md-3 col-6">
                <div class="card card-shadow p-3 stat-card">
                    <div class="stat-value"><?php echo $total_projects; ?></div>
                    <div class="stat-label" data-i18n="total_projects"><?php echo t('total_projects', 'Total Projects'); ?></div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card card-shadow p-3 stat-card">
                    <div class="stat-value"><?php echo $active_projects; ?></div>
                    <div class="stat-label" data-i18n="active_projects"><?php echo t('active_projects', 'Active Projects'); ?></div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card card-shadow p-3 stat-card">
                    <div class="stat-value">$<?php echo number_format($total_raised / 1000000, 1); ?>M</div>
                    <div class="stat-label" data-i18n="total_raised"><?php echo t('total_raised', 'Total Raised'); ?></div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card card-shadow p-3 stat-card">
                    <div class="stat-value"><?php echo number_format($total_donors); ?></div>
                    <div class="stat-label" data-i18n="donors"><?php echo t('donors', 'Donors'); ?></div>
                </div>
            </div>
        </div>

        <!-- Projects Grid -->
        <div class="row g-4">
            <?php foreach ($imf_projects as $project): ?>
                <div class="col-lg-4 col-md-6 animate-on-load animate-on-load-delay-<?php echo ($project['id'] < 4) ? 2 : 3; ?>">
                    <div class="card card-shadow project-card h-100">
                        <div class="card-body">
                            <div class="project-icon">
                                <?php if ($project['image'] === 'water'): ?>💧
                                <?php elseif ($project['image'] === 'education'): ?>📚
                                <?php elseif ($project['image'] === 'climate'): ?>🌿
                                <?php elseif ($project['image'] === 'hunger'): ?>🌾
                                <?php elseif ($project['image'] === 'gender'): ?>⚧️
                                <?php elseif ($project['image'] === 'cities'): ?>🏙️
                                <?php else: ?>🌍<?php endif; ?>
                            </div>
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h6 class="fw-bold mb-0"><?php echo $project['title']; ?></h6>
                                <span class="project-status-badge <?php echo $project['status'] === 'active' ? 'status-active' : 'status-coming-soon'; ?>">
                                    <?php echo $project['status'] === 'active' ? t('contribute_now', 'Contribute Now') : t('coming_soon', 'Coming Soon'); ?>
                                </span>
                            </div>
                            <p class="text-muted small"><?php echo $project['category']; ?></p>
                            <p class="small"><?php echo $project['description']; ?></p>
                            
                            <div class="mb-2">
                                <div class="d-flex justify-content-between small">
                                    <span class="text-muted"><?php echo $project['location']; ?></span>
                                    <span class="text-muted"><?php echo $project['sdg']; ?></span>
                                </div>
                                <div class="d-flex justify-content-between small">
                                    <span class="text-muted"><?php echo t('impact', 'Impact'); ?>: <?php echo $project['impact']; ?></span>
                                </div>
                            </div>

                            <?php if ($project['status'] === 'active'): ?>
                                <div class="funding-progress mb-2">
                                    <div class="progress-bar bg-un-blue" style="width: <?php echo min(($project['raised'] / $project['goal']) * 100, 100); ?>%;"></div>
                                </div>
                                <div class="d-flex justify-content-between small text-muted">
                                    <span>$<?php echo number_format($project['raised'] / 1000000, 1); ?>M <?php echo t('raised', 'raised'); ?></span>
                                    <span><?php echo number_format(($project['raised'] / $project['goal']) * 100, 1); ?>%</span>
                                    <span><?php echo t('goal', 'Goal'); ?>: $<?php echo number_format($project['goal'] / 1000000, 1); ?>M</span>
                                </div>
                                <div class="d-flex justify-content-between small text-muted mt-1">
                                    <span><i class="bi bi-people me-1"></i> <?php echo number_format($project['donors']); ?> <?php echo t('donors', 'donors'); ?></span>
                                    <span><i class="bi bi-calendar me-1"></i> <?php echo date('M Y', strtotime($project['start_date'])); ?></span>
                                </div>
                            <?php endif; ?>

                            <?php if ($project['status'] === 'active'): ?>
                                <button class="btn btn-un-gold w-100 mt-3" data-bs-toggle="modal" data-bs-target="#contributeModal<?php echo $project['id']; ?>">
                                    <i class="bi bi-heart me-1"></i> <?php echo t('contribute_now', 'Contribute Now'); ?>
                                </button>
                            <?php else: ?>
                                <button class="btn btn-un-outline w-100 mt-3" disabled>
                                    <i class="bi bi-clock me-1"></i> <?php echo t('coming_soon', 'Coming Soon'); ?>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <?php if ($project['status'] === 'active'): ?>
                    <div class="modal fade" id="contributeModal<?php echo $project['id']; ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h6 class="modal-title fw-bold">
                                        <i class="bi bi-heart text-un-gold me-2"></i> <?php echo t('contribute_now', 'Contribute Now'); ?> <?php echo $project['title']; ?>
                                    </h6>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                                    <input type="hidden" name="action" value="contribute">
                                    <input type="hidden" name="project_id" value="<?php echo $project['id']; ?>">
                                    <input type="hidden" name="project_title" value="<?php echo $project['title']; ?>">
                                    <div class="modal-body">
                                        <div class="row g-3">
                                            <div class="col-12">
                                                <div class="bg-un-light p-3 rounded-4 mb-3">
                                                    <div class="d-flex justify-content-between">
                                                        <span class="text-muted"><?php echo t('project_details', 'Project Details'); ?></span>
                                                        <span class="fw-semibold"><?php echo $project['title']; ?></span>
                                                    </div>
                                                    <div class="d-flex justify-content-between">
                                                        <span class="text-muted">IMF</span>
                                                        <span><?php echo $project['sdg']; ?></span>
                                                    </div>
                                                    <div class="d-flex justify-content-between">
                                                        <span class="text-muted"><?php echo t('location', 'Location'); ?></span>
                                                        <span><?php echo $project['location']; ?></span>
                                                    </div>
                                                    <div class="d-flex justify-content-between">
                                                        <span class="text-muted"><?php echo t('total_raised', 'Total Raised'); ?></span>
                                                        <span>$<?php echo number_format($project['raised'] / 1000000, 1); ?>M / $<?php echo number_format($project['goal'] / 1000000, 1); ?>M</span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label fw-semibold"><?php echo t('your_name', 'Your Name'); ?></label>
                                                <input type="text" name="contributor_name" class="form-control" placeholder="Full name" value="<?php echo htmlspecialchars($form_data['contributor_name'] ?? ''); ?>">
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label fw-semibold"><?php echo t('your_email', 'Your Email'); ?></label>
                                                <input type="email" name="contributor_email" class="form-control" placeholder="your@email.com" value="<?php echo htmlspecialchars($form_data['contributor_email'] ?? ''); ?>">
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label fw-semibold"><?php echo t('contribution_amount', 'Contribution Amount'); ?></label>
                                                <input type="number" name="contribution_amount" class="form-control" placeholder="<?php echo t('enter_amount', 'Enter amount'); ?>" min="5" max="100000" step="1" value="<?php echo htmlspecialchars($form_data['contribution_amount'] ?? '50'); ?>">
                                                <small class="text-muted"><?php echo t('min_contribution', 'Min'); ?>: $5 | <?php echo t('max_contribution', 'Max'); ?>: $100,000</small>
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label fw-semibold"><?php echo t('your_message', 'Your Message'); ?></label>
                                                <textarea name="contribution_message" class="form-control" rows="3" placeholder="<?php echo t('message_placeholder', 'Share your thoughts...'); ?>"><?php echo htmlspecialchars($form_data['contribution_message'] ?? ''); ?></textarea>
                                            </div>
                                            <div class="col-12">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="anonymous" value="yes" id="anonymous<?php echo $project['id']; ?>">
                                                    <label class="form-check-label small" for="anonymous<?php echo $project['id']; ?>">
                                                        <?php echo t('anonymous', 'Contribute anonymously'); ?>
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-12">
                                                <div class="alert alert-info">
                                                    <i class="bi bi-shield-lock me-2"></i>
                                                    <span><?php echo t('pin_required', 'PIN verification required to complete your contribution.'); ?></span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-un-outline" data-bs-dismiss="modal"><?php echo t('cancel', 'Cancel'); ?></button>
                                        <button type="submit" class="btn btn-un-gold">
                                            <i class="bi bi-heart me-1"></i> <?php echo t('contribute', 'Contribute'); ?>
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </main>

    <!-- FOOTER -->
    <footer class="footer-un py-3 mt-4">
        <div class="container d-flex flex-wrap justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-2">
                <span class="un-emblem-sm">🌍</span>
                <span class="fw-bold text-un-deep"><?php echo t('footer_bank', 'Merchant Bank · IMF affiliated'); ?></span>
                <span class="badge bg-un-gold text-dark"><?php echo t('established', 'Est. 2026'); ?></span>
                <span class="motto-text ms-2 d-none d-md-inline"><?php echo t('footer_motto', '✦ Your future, our priority ✦'); ?></span>
            </div>
            <div class="text-muted small">
                <i class="bi bi-telephone-fill me-1"></i> <?php echo t('support_phone', '+1 (202) 555-0147'); ?>
                <span class="mx-2">|</span> 
                <i class="bi bi-envelope-fill me-1"></i> <?php echo t('support_email', 'merchantbankonline@aol.com'); ?>
            </div>
        </div>
    </footer>

    <?php if ($show_pin_modal && $pending_contribution): ?>
        <div class="modal show d-block pin-modal" id="pinModal" tabindex="-1" role="dialog" style="background: rgba(0,0,0,0.5);" aria-hidden="false">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content" style="animation: fadeSlideUp 0.5s ease;">
                    <div class="modal-header">
                        <h6 class="modal-title fw-bold">
                            <i class="bi bi-shield-lock text-un-gold me-2"></i> <?php echo t('confirm_contribution', 'Confirm Contribution'); ?>
                        </h6>
                        <a href="<?php echo strtok($_SERVER['REQUEST_URI'], '?'); ?>" class="btn-close"></a>
                    </div>
                    <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                        <input type="hidden" name="action" value="verify_pin">
                        <div class="modal-body">
                            <div class="text-center">
                                <div class="mb-3">
                                    <div style="width: 70px; height: 70px; background: rgba(26,92,158,0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto; border: 2px solid #c9a84c;">
                                        <i class="bi bi-heart fs-1 text-un-gold"></i>
                                    </div>
                                </div>
                                <h5 class="fw-bold mb-2"><?php echo t('confirm_contribution', 'Confirm Contribution'); ?></h5>
                                <div class="bg-un-light p-3 rounded-4 mb-3">
                                    <div class="d-flex justify-content-between">
                                        <span class="text-muted"><?php echo t('project_details', 'Project'); ?></span>
                                        <span><?php echo htmlspecialchars($pending_contribution['project_title'] ?? 'N/A'); ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between">
                                        <span class="text-muted"><?php echo t('contribution_amount', 'Amount'); ?></span>
                                        <span class="fw-bold text-success">$<?php echo number_format($pending_contribution['contribution_amount'] ?? 0, 2); ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between">
                                        <span class="text-muted"><?php echo t('your_name', 'Name'); ?></span>
                                        <span><?php echo htmlspecialchars($pending_contribution['contributor_name'] ?? 'Anonymous'); ?></span>
                                    </div>
                                </div>
                                <p class="text-muted small"><?php echo t('enter_pin', 'Enter your 4-digit PIN to confirm.'); ?></p>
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
                            <a href="<?php echo strtok($_SERVER['REQUEST_URI'], '?'); ?>" class="btn btn-un-outline">
                                <i class="bi bi-arrow-left me-1"></i> <?php echo t('cancel', 'Cancel'); ?>
                            </a>
                            <button type="submit" class="btn btn-un-gold">
                                <i class="bi bi-check-circle me-1"></i> <?php echo t('confirm_contribution', 'Confirm Contribution'); ?>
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

            document.querySelectorAll('.modal.show').forEach(function(modalEl) {
                if (window.bootstrap && bootstrap.Modal) {
                    const modalInstance = bootstrap.Modal.getOrCreateInstance(modalEl);
                    setTimeout(function() {
                        modalInstance.hide();
                    }, 180000);
                }
            });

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
    </script>
</body>
</html>