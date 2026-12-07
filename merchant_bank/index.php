<?php
// Start session and check login
session_start();

// ===== FIX: Allow admin pages to bypass user login check =====
$current_script = $_SERVER['SCRIPT_NAME'];
$script_name = basename($current_script);
$admin_pages = ['admin_login.php', 'admin_dashboard.php', 'admin_logout.php'];

$show_welcome_splash = false;
if (!in_array($script_name, $admin_pages)) {
    if (!isset($_SESSION['user_id'])) {
        $show_welcome_splash = true;
    }
}
// ===== END FIX =====

// Include the centralized language configuration
require_once 'language.php';

// ===== DARK MODE =====
if (!isset($_SESSION['dark_mode'])) {
    if (isset($_COOKIE['wgDark']) && $_COOKIE['wgDark'] === 'true') {
        $_SESSION['dark_mode'] = true;
    } else {
        $_SESSION['dark_mode'] = false;
    }
}
$dark_mode_class = $_SESSION['dark_mode'] ? 'dark-mode' : '';
// ===== END DARK MODE =====

if ($show_welcome_splash) {
    ?>
    <!DOCTYPE html>
    <html lang="<?php echo $current_lang; ?>" dir="<?php echo $current_lang === 'ar' ? 'rtl' : 'ltr'; ?>" class="<?php echo $dark_mode_class; ?>">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Welcome to Merchant Bank</title>
        <link rel="preconnect" href="https://images.unsplash.com">
        <link rel="preload" as="image" href="https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?auto=format&amp;fit=crop&amp;w=1600&amp;q=75" media="(min-width: 681px)" fetchpriority="high">
        <link rel="preload" as="image" href="https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?auto=format&amp;fit=crop&amp;w=900&amp;q=75" media="(max-width: 680px)" fetchpriority="high">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <style>
            * { font-family: 'Inter', sans-serif; }
            html { min-height: 100%; background: #071728; }
            body {
                margin: 0;
                min-height: 100vh;
                min-height: 100svh;
                background: #071728;
                color: #fff;
            }
            .landing-page {
                position: relative;
                isolation: isolate;
                min-height: 100vh;
                min-height: 100svh;
                overflow: hidden;
                background-color: #10283e;
                background-image:
                    linear-gradient(90deg, rgba(5, 20, 36, 0.94) 0%, rgba(7, 28, 48, 0.83) 44%, rgba(8, 31, 51, 0.42) 100%),
                    linear-gradient(0deg, rgba(5, 19, 33, 0.82) 0%, transparent 46%),
                    url("https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?auto=format&fit=crop&w=1600&q=75");
                background-position: center, center, center 48%;
                background-size: cover;
            }
            .landing-page::after {
                position: absolute;
                z-index: -1;
                inset: 0;
                content: "";
                background: radial-gradient(ellipse at 72% 44%, transparent 0%, rgba(4, 17, 30, 0.08) 42%, rgba(4, 17, 30, 0.45) 100%);
                pointer-events: none;
            }
            .landing-header,
            .landing-hero,
            .landing-footer {
                width: min(100% - 64px, 1240px);
                margin-inline: auto;
            }
            .landing-header {
                position: relative;
                z-index: 1;
                display: flex;
                min-height: 94px;
                align-items: center;
                justify-content: space-between;
                gap: 1rem;
                border-bottom: 1px solid rgba(255,255,255,0.16);
            }
            .landing-brand {
                display: inline-flex;
                align-items: center;
                gap: 0.8rem;
                color: #fff;
                text-decoration: none;
            }
            .landing-brand img {
                width: 48px;
                height: 48px;
                object-fit: contain;
            }
            .landing-brand-name {
                font-size: 1.08rem;
                font-weight: 800;
                letter-spacing: 0.01em;
            }
            .landing-brand-name span { color: #e2c779; }
            .landing-language-selector {
                display: inline-flex;
                align-items: center;
                gap: 0.45rem;
                min-height: 42px;
                padding: 0.35rem 0.7rem;
                border: 1px solid rgba(255,255,255,0.35);
                border-radius: 10px;
                background: rgba(255,255,255,0.1);
                color: #fff;
            }
            .landing-language-selector i { color: #f0d88d; }
            .landing-language-selector select {
                max-width: 130px;
                border: 0;
                outline: 0;
                background: transparent;
                color: #fff;
                font: inherit;
                font-size: 0.84rem;
                cursor: pointer;
            }
            .landing-language-selector select option { color: #102b45; }
            .landing-language-selector:focus-within {
                outline: 3px solid #f2d98b;
                outline-offset: 3px;
            }
            .landing-hero {
                position: relative;
                z-index: 1;
                display: flex;
                min-height: min(690px, calc(100svh - 155px));
                align-items: center;
                justify-content: space-between;
                gap: clamp(2rem, 4vw, 4rem);
                padding-block: 4.5rem 5rem;
            }
            .welcome-copy { width: min(58%, 680px); flex: 0 1 680px; }
            .landing-visual {
                position: relative;
                width: min(40%, 470px);
                height: clamp(330px, 38vw, 470px);
                flex: 0 1 470px;
                overflow: hidden;
                border: 1px solid rgba(255,255,255,0.24);
                border-radius: 28px;
                background: #16334a;
                box-shadow: 0 28px 70px rgba(0,0,0,0.3);
                isolation: isolate;
            }
            .landing-visual::after {
                position: absolute;
                z-index: -1;
                inset: 0;
                content: "";
                background: linear-gradient(180deg, rgba(6,22,37,0.02) 30%, rgba(6,22,37,0.82) 100%), linear-gradient(90deg, rgba(8,28,45,0.08), transparent 70%);
            }
            .landing-visual img {
                position: absolute;
                z-index: -2;
                inset: 0;
                width: 100%;
                height: 100%;
                object-fit: cover;
                object-position: 52% center;
                opacity: 0.68;
            }
            .landing-visual-caption {
                position: absolute;
                right: 1.5rem;
                bottom: 1.5rem;
                left: 1.5rem;
                padding-top: 1.1rem;
                border-top: 1px solid rgba(255,255,255,0.34);
                color: #fff;
            }
            .landing-visual-caption span {
                display: block;
                margin-bottom: 0.4rem;
                color: #f0d88d;
                font-size: 0.67rem;
                font-weight: 700;
                letter-spacing: 0.13em;
                text-transform: uppercase;
            }
            .landing-visual-caption strong {
                display: block;
                max-width: 320px;
                font-size: clamp(1.15rem, 2vw, 1.65rem);
                font-weight: 700;
                letter-spacing: -0.035em;
                line-height: 1.2;
                text-shadow: 0 2px 16px rgba(0,0,0,0.3);
            }
            .top-strip {
                display: inline-flex;
                align-items: center;
                gap: 0.55rem;
                padding: 0.55rem 0.9rem;
                border-radius: 999px;
                background: rgba(255,255,255,0.1);
                border: 1px solid rgba(255,255,255,0.2);
                color: #f0d88d;
                font-size: 0.7rem;
                font-weight: 600;
                letter-spacing: 0.11em;
                text-transform: uppercase;
                margin-bottom: 1.7rem;
            }
            .brand-text h1 {
                max-width: 720px;
                font-size: clamp(3rem, 7.2vw, 6.2rem);
                line-height: 0.99;
                font-weight: 700;
                letter-spacing: -0.065em;
                margin: 0;
                color: #ffffff;
            }
            .brand-text h1 span { color: #d8b65d; }
            .motto {
                margin-top: 1.2rem;
                color: #f0d88d;
                font-size: clamp(1.05rem, 1.7vw, 1.3rem);
                font-weight: 600;
                letter-spacing: 0.01em;
            }
            .welcome-rule {
                width: 64px;
                height: 2px;
                background: #c9a84c;
                margin: 1.8rem 0 1.35rem;
            }
            .subtext {
                max-width: 590px;
                color: rgba(245,248,251,0.86);
                font-size: clamp(1rem, 1.55vw, 1.16rem);
                line-height: 1.85;
                margin: 0;
            }
            .welcome-highlights {
                display: grid;
                grid-template-columns: repeat(3, minmax(0, 1fr));
                gap: 0.7rem;
                max-width: 660px;
                margin-top: 1.5rem;
            }
            .welcome-highlight {
                display: flex;
                min-height: 68px;
                align-items: center;
                gap: 0.65rem;
                padding: 0.75rem 0.85rem;
                border: 1px solid rgba(255,255,255,0.17);
                border-radius: 12px;
                background: rgba(255,255,255,0.08);
                color: rgba(255,255,255,0.92);
                font-size: 0.78rem;
                font-weight: 600;
                line-height: 1.35;
            }
            .welcome-highlight i {
                flex: 0 0 auto;
                color: #e2c779;
                font-size: 1.15rem;
            }
            .welcome-actions {
                display: flex;
                flex-wrap: wrap;
                gap: 0.9rem;
                margin-top: 2rem;
            }
            .welcome-button {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 0.6rem;
                min-height: 52px;
                padding: 0.8rem 1.45rem;
                border: 1px solid transparent;
                border-radius: 10px;
                font: inherit;
                font-weight: 700;
                text-decoration: none;
                transition: transform 0.2s ease, background-color 0.2s ease, border-color 0.2s ease;
                cursor: pointer;
            }
            .welcome-button:hover { transform: translateY(-2px); }
            .welcome-button:focus-visible,
            .welcome-branch-message:focus-visible {
                outline: 3px solid #f2d98b;
                outline-offset: 3px;
            }
            .welcome-button-primary {
                background: #d4b45f;
                color: #102b45;
            }
            .welcome-button-primary:hover { background: #e2c977; color: #102b45; }
            .welcome-button-secondary {
                border-color: rgba(255,255,255,0.48);
                background: rgba(255,255,255,0.1);
                color: #fff;
            }
            .welcome-button-secondary:hover {
                border-color: rgba(255,255,255,0.8);
                background: rgba(255,255,255,0.18);
                color: #fff;
            }
            .welcome-branch-message {
                position: relative;
                display: flex;
                align-items: flex-start;
                gap: 1rem;
                max-width: 590px;
                margin-top: 1rem;
                padding: 1.25rem 1.35rem;
                border: 1px solid rgba(226,201,119,0.72);
                border-left: 5px solid #e2c977;
                border-radius: 16px;
                background: linear-gradient(135deg, rgba(18,48,70,0.96), rgba(8,28,45,0.94));
                color: #fff;
                line-height: 1.55;
                box-shadow: 0 18px 46px rgba(0,0,0,0.32);
                backdrop-filter: blur(14px);
            }
            .welcome-branch-message[hidden] { display: none; }
            .branch-message-icon {
                display: grid;
                width: 46px;
                height: 46px;
                flex: 0 0 46px;
                place-items: center;
                border: 1px solid rgba(226,201,119,0.45);
                border-radius: 14px;
                background: rgba(226,201,119,0.14);
                color: #f2d98b;
                font-size: 1.35rem;
            }
            .branch-message-content { flex: 1; padding-right: 1.5rem; }
            .branch-message-content h2 {
                margin: 0 0 0.35rem;
                color: #f2d98b;
                font-size: 1.08rem;
                font-weight: 800;
                letter-spacing: -0.01em;
            }
            .branch-message-content p { margin: 0; font-weight: 600; }
            .branch-message-dismiss {
                position: absolute;
                top: 0.8rem;
                right: 0.8rem;
                display: grid;
                width: 34px;
                height: 34px;
                place-items: center;
                border: 1px solid rgba(255,255,255,0.24);
                border-radius: 50%;
                background: rgba(255,255,255,0.08);
                color: #fff;
                cursor: pointer;
                transition: background-color 0.2s ease, border-color 0.2s ease;
            }
            .branch-message-dismiss:hover {
                border-color: #f2d98b;
                background: rgba(226,201,119,0.18);
            }
            .branch-message-dismiss:focus-visible {
                outline: 3px solid #f2d98b;
                outline-offset: 3px;
            }
            @media (max-width: 480px) {
                .welcome-branch-message { gap: 0.75rem; padding: 1rem; }
                .branch-message-icon { width: 40px; height: 40px; flex-basis: 40px; }
                .branch-message-content h2 { font-size: 0.98rem; }
            }
            .landing-testimonials {
                position: relative;
                z-index: 1;
                width: min(100% - 64px, 1240px);
                margin: 0 auto;
                padding: 0 0 4rem;
            }
            .testimonials-heading {
                margin-bottom: 1.35rem;
            }
            .testimonials-eyebrow {
                color: #f0d88d;
                font-size: 0.72rem;
                font-weight: 700;
                letter-spacing: 0.12em;
                text-transform: uppercase;
            }
            .testimonials-heading h2 {
                margin: 0.45rem 0 0;
                color: #fff;
                font-size: clamp(1.7rem, 3vw, 2.35rem);
                font-weight: 700;
                letter-spacing: -0.04em;
            }
            .testimonial-card {
                display: grid;
                grid-template-columns: minmax(150px, 0.3fr) minmax(0, 1fr);
                align-items: center;
                gap: clamp(1rem, 3vw, 2.25rem);
                min-height: 164px;
                padding: 1.25rem clamp(1.2rem, 3vw, 2rem);
                border: 1px solid rgba(255,255,255,0.2);
                border-radius: 18px;
                background: linear-gradient(120deg, rgba(13,39,61,0.84), rgba(15,37,55,0.62));
                box-shadow: 0 16px 42px rgba(0,0,0,0.16);
                backdrop-filter: blur(14px);
            }
            .testimonial-card[hidden] { display: none; }
            .testimonial-card.testimonial-enter {
                animation: testimonial-enter-right-to-left 2.5s linear both;
            }
            @keyframes testimonial-enter-right-to-left {
                from { transform: translateX(100%); }
                to { transform: translateX(0); }
            }
            .testimonial-carousel {
                width: min(100%, 680px);
                margin-inline: auto;
                overflow: hidden;
            }
            .testimonial-person {
                display: flex;
                flex-direction: column;
                align-items: center;
                gap: 0.45rem;
                margin-bottom: 0.75rem;
            }
            .testimonial-portrait {
                width: 58px;
                height: 58px;
                flex: 0 0 58px;
                overflow: hidden;
                border: 2px solid rgba(226,201,119,0.85);
                border-radius: 50%;
                background: linear-gradient(135deg, #d8b65d, #1a5c9e);
                box-shadow: 0 8px 24px rgba(0,0,0,0.22);
            }
            .testimonial-portrait img {
                display: block;
                width: 100%;
                height: 100%;
                object-fit: cover;
            }
            .testimonial-person-name {
                margin: 0;
                color: #fff;
                font-size: 0.92rem;
                font-weight: 700;
            }
            .testimonial-quote {
                margin: 0;
                color: #fff;
                font-size: clamp(0.9rem, 1.35vw, 1rem);
                line-height: 1.5;
                text-align: center;
            }
            .testimonial-controls {
                display: flex;
                align-items: center;
                justify-content: flex-end;
                gap: 0.6rem;
                margin-top: 0.7rem;
            }
            .testimonial-control {
                display: inline-flex;
                width: 36px;
                height: 36px;
                align-items: center;
                justify-content: center;
                border: 1px solid rgba(255,255,255,0.38);
                border-radius: 50%;
                background: rgba(255,255,255,0.08);
                color: #fff;
                cursor: pointer;
                transition: background-color 0.2s ease, border-color 0.2s ease;
            }
            .testimonial-control:hover {
                border-color: #e2c779;
                background: rgba(226,201,121,0.16);
            }
            .testimonial-control:focus-visible {
                outline: 3px solid #f2d98b;
                outline-offset: 3px;
            }
            .testimonial-indicator {
                min-width: 4.2rem;
                color: rgba(245,248,251,0.78);
                font-size: 0.8rem;
                text-align: center;
            }
            .landing-footer {
                position: relative;
                z-index: 1;
                display: grid;
                grid-template-columns: minmax(0, 1fr) auto;
                align-items: center;
                gap: 1rem 2rem;
                padding-block: 1.5rem;
                border-top: 1px solid rgba(255,255,255,0.16);
                color: rgba(245,248,251,0.7);
                font-size: 0.8rem;
            }
            .landing-footer > span {
                display: block;
                min-width: 0;
                line-height: 1.5;
                overflow-wrap: anywhere;
            }
            @media (max-width: 720px) {
                .landing-header,
                .landing-hero,
                .landing-footer,
                .landing-testimonials { width: min(100% - 36px, 1240px); }
                .landing-header { min-height: 78px; }
                .landing-footer {
                    grid-template-columns: 1fr;
                    justify-items: center;
                    gap: 0.55rem;
                    padding-block: 1.25rem;
                    text-align: center;
                }
                .landing-brand { gap: 0.55rem; }
                .landing-brand img { width: 40px; height: 40px; }
                .landing-brand-name { font-size: 0.95rem; }
                .landing-language-selector { padding-inline: 0.55rem; }
                .landing-language-selector select { max-width: 112px; }
                .landing-hero {
                    flex-direction: column;
                    align-items: stretch;
                    min-height: calc(100svh - 132px);
                    padding-block: 4rem 4.5rem;
                }
                .welcome-copy { width: 100%; }
                .landing-visual {
                    width: 100%;
                    height: 280px;
                    flex: 0 0 280px;
                    margin-top: 0.5rem;
                    border-radius: 22px;
                }
                .landing-testimonials { padding-bottom: 2.5rem; }
                .testimonial-card {
                    grid-template-columns: 1fr;
                    gap: 0.65rem;
                    min-height: 0;
                    padding: 1rem 1.1rem;
                }
                .testimonial-portrait { width: 54px; height: 54px; flex-basis: 54px; }
                .testimonial-quote { font-size: 0.9rem; }
                .testimonial-controls { justify-content: flex-end; }
                .brand-text h1 { font-size: clamp(3rem, 12vw, 5rem); }
                .landing-page {
                    background-image:
                        linear-gradient(90deg, rgba(5,20,36,0.91), rgba(7,28,48,0.58)),
                        linear-gradient(0deg, rgba(5,19,33,0.86), transparent 60%),
                        url("https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?auto=format&fit=crop&w=900&q=75");
                    background-position: center, center, 58% center;
                }
            }
            @media (max-width: 420px) {
                .landing-header,
                .landing-hero,
                .landing-footer,
                .landing-testimonials { width: min(100% - 28px, 1240px); }
                .landing-header { gap: 0.5rem; }
                .landing-brand-name { display: inline; font-size: 0.9rem; }
                .landing-language-selector select { max-width: 84px; }
                .landing-footer {
                    width: min(100% - 28px, 1240px);
                    gap: 0.65rem;
                    font-size: 0.74rem;
                }
                .welcome-actions { display: grid; grid-template-columns: 1fr; }
                .welcome-button { width: 100%; }
                .welcome-highlights { gap: 0.4rem; }
                .welcome-highlight {
                    min-height: 68px;
                    gap: 0.4rem;
                    padding: 0.55rem 0.5rem;
                    font-size: clamp(0.62rem, 2.2vw, 0.75rem);
                }
                .landing-visual { height: 230px; flex-basis: 230px; }
                .landing-visual-caption { right: 1rem; bottom: 1rem; left: 1rem; padding-top: 0.8rem; }
                .landing-visual-caption strong { font-size: 1.15rem; }
                .testimonial-card {
                    grid-template-columns: 1fr;
                    gap: 0.55rem;
                    min-height: 0;
                }

            }
            @media (prefers-reduced-motion: reduce) {
                *, *::before, *::after { scroll-behavior: auto !important; transition-duration: 0.01ms !important; }
                .testimonial-card.testimonial-enter { animation: none; }
            }
        </style>
    </head>
    <body>
        <div class="landing-page">
            <header class="landing-header">
                <a class="landing-brand" href="index.php" aria-label="Merchant Bank home">
                    <img src="merchant-bank-logo.svg?v=12" alt="">
                    <span class="landing-brand-name">Merchant <span>Bank</span></span>
                </a>
                <label class="landing-language-selector">
                    <i class="bi bi-globe2" aria-hidden="true"></i>
                    <span class="visually-hidden"><?php echo $t['landing_language']; ?></span>
                    <select id="landingLanguageSelect" aria-label="<?php echo $t['landing_language']; ?>">
                        <?php echo getLanguageOptions($current_lang, $available_languages); ?>
                    </select>
                </label>
            </header>
            <main class="landing-hero">
            <section class="welcome-copy" aria-labelledby="welcome-title">
                <div class="top-strip">
                    <i class="bi bi-stars" aria-hidden="true"></i>
                    <?php echo $t['landing_tagline']; ?>
                </div>
                <div class="brand-text">
                    <h1 id="welcome-title"><?php echo $t['landing_title']; ?></h1>
                    <div class="motto"><?php echo $t['banking_motto']; ?></div>
                </div>
                <div class="welcome-rule" aria-hidden="true"></div>
                <p class="subtext"><?php echo $t['landing_intro']; ?></p>
                <div class="welcome-highlights" aria-label="<?php echo $t['landing_account_actions']; ?>">
                    <div class="welcome-highlight"><i class="bi bi-wallet2" aria-hidden="true"></i><span><?php echo $t['landing_everyday']; ?></span></div>
                    <div class="welcome-highlight"><i class="bi bi-arrow-left-right" aria-hidden="true"></i><span><?php echo $t['landing_transfers']; ?></span></div>
                    <div class="welcome-highlight"><i class="bi bi-person-heart" aria-hidden="true"></i><span><?php echo $t['landing_personal_help']; ?></span></div>
                </div>
                <div class="welcome-actions">
                    <a class="welcome-button welcome-button-primary" href="login.php">
                        <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> <?php echo $t['landing_sign_in']; ?>
                    </a>
                    <button class="welcome-button welcome-button-secondary create-account-button" type="button" aria-controls="branchMessage" aria-expanded="false">
                        <i class="bi bi-person-plus" aria-hidden="true"></i> <?php echo $t['landing_create_account']; ?>
                    </button>
                </div>
                <div class="welcome-branch-message" id="branchMessage" role="status" aria-live="polite" tabindex="-1" hidden>
                    <span class="branch-message-icon" aria-hidden="true"><i class="bi bi-building-check"></i></span>
                    <div class="branch-message-content">
                        <h2><?php echo $t['landing_branch_title']; ?></h2>
                        <p><?php echo $t['landing_branch_message']; ?></p>
                    </div>
                    <button class="branch-message-dismiss" id="branchMessageDismiss" type="button" aria-label="<?php echo $t['landing_close_message']; ?>">
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                </div>
            </section>
            <figure class="landing-visual" aria-label="<?php echo $t['landing_visual_alt']; ?>">
                <img src="https://images.unsplash.com/photo-1653762379954-8943c787e78b?auto=format&amp;fit=crop&amp;w=1000&amp;h=1200&amp;q=85" alt="<?php echo $t['landing_visual_image_alt']; ?>" fetchpriority="high">
                <figcaption class="landing-visual-caption">
                    <span><?php echo $t['landing_visual_title']; ?></span>
                    <strong><?php echo $t['landing_visual_caption']; ?></strong>
                </figcaption>
            </figure>
            </main>
            <section class="landing-testimonials" aria-labelledby="testimonialsTitle">
                <div class="testimonials-heading">
                    <span class="testimonials-eyebrow"><?php echo $t['landing_testimonials_eyebrow']; ?></span>
                    <h2 id="testimonialsTitle"><?php echo $t['landing_testimonials_title']; ?></h2>
                    <span class="testimonials-eyebrow"><?php echo $t['landing_fictional_stories']; ?></span>
                </div>
                <div class="testimonial-carousel" aria-roledescription="carousel" aria-label="<?php echo $t['landing_stories_label']; ?>">
                    <article class="testimonial-card" data-testimonial-slide aria-roledescription="slide" aria-label="1 of 14">
                        <div class="testimonial-person">
                            <div class="testimonial-portrait">
                                <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=240&h=240&q=80" alt="Illustrative portrait for fictional story by Maya R." loading="lazy" decoding="async">
                            </div>
                            <div>
                                <h3 class="testimonial-person-name">Maya R.</h3>
                            </div>
                        </div>
                        <div>
                            <p class="testimonial-quote"><?php echo $t['landing_testimonial_quotes'][0]; ?></p>
                        </div>
                    </article>
                    <article class="testimonial-card" data-testimonial-slide aria-roledescription="slide" aria-label="2 of 14" hidden>
                        <div class="testimonial-person">
                            <div class="testimonial-portrait">
                                <img src="https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=240&h=240&q=80" alt="Illustrative portrait for fictional story by Daniel K." loading="lazy" decoding="async">
                            </div>
                            <div>
                                <h3 class="testimonial-person-name">Daniel K.</h3>
                            </div>
                        </div>
                        <div>
                            <p class="testimonial-quote"><?php echo $t['landing_testimonial_quotes'][1]; ?></p>
                        </div>
                    </article>
                    <article class="testimonial-card" data-testimonial-slide aria-roledescription="slide" aria-label="3 of 14" hidden>
                        <div class="testimonial-person">
                            <div class="testimonial-portrait">
                                <img src="https://images.unsplash.com/photo-1531123897727-8f129e1688ce?auto=format&fit=crop&w=240&h=240&q=80" alt="Illustrative portrait for fictional story by Aisha T." loading="lazy" decoding="async">
                            </div>
                            <div>
                                <h3 class="testimonial-person-name">Aisha T.</h3>
                            </div>
                        </div>
                        <div>
                            <p class="testimonial-quote"><?php echo $t['landing_testimonial_quotes'][2]; ?></p>
                        </div>
                    </article>
                    <article class="testimonial-card" data-testimonial-slide aria-roledescription="slide" aria-label="4 of 14" hidden>
                        <div class="testimonial-person">
                            <div class="testimonial-portrait">
                                <img src="https://images.unsplash.com/photo-1506794778202-cad84cf45f1d?auto=format&fit=crop&w=240&h=240&q=80" alt="Illustrative portrait for fictional story by Ethan M." loading="lazy" decoding="async">
                            </div>
                            <div>
                                <h3 class="testimonial-person-name">Ethan M.</h3>
                            </div>
                        </div>
                        <div>
                            <p class="testimonial-quote"><?php echo $t['landing_testimonial_quotes'][3]; ?></p>
                        </div>
                    </article>
                    <article class="testimonial-card" data-testimonial-slide aria-roledescription="slide" aria-label="5 of 14" hidden>
                        <div class="testimonial-person">
                            <div class="testimonial-portrait">
                                <img src="https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&w=240&h=240&q=80" alt="Illustrative portrait for fictional story by Olivia B." loading="lazy" decoding="async">
                            </div>
                            <div>
                                <h3 class="testimonial-person-name">Olivia B.</h3>
                            </div>
                        </div>
                        <div>
                            <p class="testimonial-quote"><?php echo $t['landing_testimonial_quotes'][4]; ?></p>
                        </div>
                    </article>
                    <article class="testimonial-card" data-testimonial-slide aria-roledescription="slide" aria-label="6 of 14" hidden>
                        <div class="testimonial-person">
                            <div class="testimonial-portrait">
                                <img src="https://images.unsplash.com/photo-1501196354995-cbb51c65aaea?auto=format&fit=crop&w=240&h=240&q=80" alt="Illustrative portrait for fictional story by Noah P." loading="lazy" decoding="async">
                            </div>
                            <div>
                                <h3 class="testimonial-person-name">Noah P.</h3>
                            </div>
                        </div>
                        <div>
                            <p class="testimonial-quote"><?php echo $t['landing_testimonial_quotes'][5]; ?></p>
                        </div>
                    </article>
                    <article class="testimonial-card" data-testimonial-slide aria-roledescription="slide" aria-label="7 of 14" hidden>
                        <div class="testimonial-person">
                            <div class="testimonial-portrait">
                                <img src="https://images.unsplash.com/photo-1508214751196-bcfd4ca60f91?auto=format&fit=crop&w=240&h=240&q=80" alt="Illustrative portrait for fictional story by Grace L." loading="lazy" decoding="async">
                            </div>
                            <div>
                                <h3 class="testimonial-person-name">Grace L.</h3>
                            </div>
                        </div>
                        <div>
                            <p class="testimonial-quote"><?php echo $t['landing_testimonial_quotes'][6]; ?></p>
                        </div>
                    </article>
                    <article class="testimonial-card" data-testimonial-slide aria-roledescription="slide" aria-label="8 of 14" hidden>
                        <div class="testimonial-person">
                            <div class="testimonial-portrait">
                                <img src="https://images.unsplash.com/photo-1521119989659-a83eee488004?auto=format&fit=crop&w=240&h=240&q=80" alt="Illustrative portrait for fictional story by Lucas W." loading="lazy" decoding="async">
                            </div>
                            <div>
                                <h3 class="testimonial-person-name">Lucas W.</h3>
                            </div>
                        </div>
                        <div>
                            <p class="testimonial-quote"><?php echo $t['landing_testimonial_quotes'][7]; ?></p>
                        </div>
                    </article>
                    <article class="testimonial-card" data-testimonial-slide aria-roledescription="slide" aria-label="9 of 14" hidden>
                        <div class="testimonial-person">
                            <div class="testimonial-portrait">
                                <img src="https://images.unsplash.com/photo-1517841905240-472988babdf9?auto=format&fit=crop&w=240&h=240&q=80" alt="Illustrative portrait for fictional story by Sofia C." loading="lazy" decoding="async">
                            </div>
                            <div>
                                <h3 class="testimonial-person-name">Sofia C.</h3>
                            </div>
                        </div>
                        <div>
                            <p class="testimonial-quote"><?php echo $t['landing_testimonial_quotes'][8]; ?></p>
                        </div>
                    </article>
                    <article class="testimonial-card" data-testimonial-slide aria-roledescription="slide" aria-label="10 of 14" hidden>
                        <div class="testimonial-person">
                            <div class="testimonial-portrait">
                                <img src="https://images.unsplash.com/photo-1527980965255-d3b416303d12?auto=format&fit=crop&w=240&h=240&q=80" alt="Illustrative portrait for fictional story by Amir D." loading="lazy" decoding="async">
                            </div>
                            <div>
                                <h3 class="testimonial-person-name">Amir D.</h3>
                            </div>
                        </div>
                        <div>
                            <p class="testimonial-quote"><?php echo $t['landing_testimonial_quotes'][9]; ?></p>
                        </div>
                    </article>
                    <article class="testimonial-card" data-testimonial-slide aria-roledescription="slide" aria-label="11 of 14" hidden>
                        <div class="testimonial-person">
                            <div class="testimonial-portrait">
                                <img src="https://images.unsplash.com/photo-1524504388940-b1c1722653e1?auto=format&fit=crop&w=240&h=240&q=80" alt="Illustrative portrait for fictional story by Priya N." loading="lazy" decoding="async">
                            </div>
                            <div>
                                <h3 class="testimonial-person-name">Priya N.</h3>
                            </div>
                        </div>
                        <div>
                            <p class="testimonial-quote"><?php echo $t['landing_testimonial_quotes'][10]; ?></p>
                        </div>
                    </article>
                    <article class="testimonial-card" data-testimonial-slide aria-roledescription="slide" aria-label="12 of 14" hidden>
                        <div class="testimonial-person">
                            <div class="testimonial-portrait">
                                <img src="https://images.unsplash.com/photo-1504593811423-6dd665756598?auto=format&fit=crop&w=240&h=240&q=80" alt="Illustrative portrait for fictional story by Marcus H." loading="lazy" decoding="async">
                            </div>
                            <div>
                                <h3 class="testimonial-person-name">Marcus H.</h3>
                            </div>
                        </div>
                        <div>
                            <p class="testimonial-quote"><?php echo $t['landing_testimonial_quotes'][11]; ?></p>
                        </div>
                    </article>
                    <article class="testimonial-card" data-testimonial-slide aria-roledescription="slide" aria-label="13 of 14" hidden>
                        <div class="testimonial-person">
                            <div class="testimonial-portrait">
                                <img src="https://images.unsplash.com/photo-1488426862026-3ee34a7d66df?auto=format&fit=crop&w=240&h=240&q=80" alt="Illustrative portrait for fictional story by Elena V." loading="lazy" decoding="async">
                            </div>
                            <div>
                                <h3 class="testimonial-person-name">Elena V.</h3>
                            </div>
                        </div>
                        <div>
                            <p class="testimonial-quote"><?php echo $t['landing_testimonial_quotes'][12]; ?></p>
                        </div>
                    </article>
                    <article class="testimonial-card" data-testimonial-slide aria-roledescription="slide" aria-label="14 of 14" hidden>
                        <div class="testimonial-person">
                            <div class="testimonial-portrait">
                                <img src="https://images.unsplash.com/photo-1529139574466-a303027c1d8b?auto=format&fit=crop&w=240&h=240&q=80" alt="Illustrative portrait for fictional story by Theo J." loading="lazy" decoding="async">
                            </div>
                            <div>
                                <h3 class="testimonial-person-name">Theo J.</h3>
                            </div>
                        </div>
                        <div>
                            <p class="testimonial-quote"><?php echo $t['landing_testimonial_quotes'][13]; ?></p>
                        </div>
                    </article>
                    <div class="testimonial-controls" aria-label="Testimonial controls">
                        <button class="testimonial-control" type="button" id="testimonialPrevious" aria-label="<?php echo $t['landing_previous_story']; ?>">
                            <i class="bi bi-chevron-left" aria-hidden="true"></i>
                        </button>
                        <span class="testimonial-indicator" id="testimonialIndicator" aria-live="polite">1 / 14</span>
                        <button class="testimonial-control" type="button" id="testimonialNext" aria-label="<?php echo $t['landing_next_story']; ?>">
                            <i class="bi bi-chevron-right" aria-hidden="true"></i>
                        </button>
                        <button class="testimonial-control" type="button" id="testimonialPause" aria-label="<?php echo $t['landing_pause_stories']; ?>" data-pause-label="<?php echo $t['landing_pause_stories']; ?>" data-resume-label="<?php echo $t['landing_resume_stories']; ?>">
                            <i class="bi bi-pause-fill" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
            </section>
            <footer class="landing-footer">
                <span><i class="bi bi-shield-lock me-1" aria-hidden="true"></i> <?php echo $t['landing_security']; ?></span>
                <span>Merchant Bank · <?php echo $t['banking_motto']; ?></span>
            </footer>
        </div>

        <script>
            const branchMessage = document.getElementById('branchMessage');
            const branchMessageDismiss = document.getElementById('branchMessageDismiss');
            const landingLanguageSelect = document.getElementById('landingLanguageSelect');
            landingLanguageSelect.addEventListener('change', function() {
                const url = new URL(window.location.href);
                url.searchParams.set('lang', landingLanguageSelect.value);
                window.location.href = url.toString();
            });

            document.querySelectorAll('.create-account-button').forEach(function(button) {
                button.addEventListener('click', function() {
                    branchMessage.hidden = false;
                    document.querySelectorAll('.create-account-button').forEach(function(createAccountButton) {
                        createAccountButton.setAttribute('aria-expanded', 'true');
                    });
                    branchMessage.focus();
                });
            });
            branchMessageDismiss.addEventListener('click', function() {
                branchMessage.hidden = true;
                document.querySelectorAll('.create-account-button').forEach(function(createAccountButton) {
                    createAccountButton.setAttribute('aria-expanded', 'false');
                });
            });

            const testimonialSlides = Array.from(document.querySelectorAll('[data-testimonial-slide]'));
            const testimonialIndicator = document.getElementById('testimonialIndicator');
            const testimonialCarousel = document.querySelector('.testimonial-carousel');
            const testimonialPause = document.getElementById('testimonialPause');
            let activeTestimonialIndex = 0;
            let testimonialTimer = null;
            let testimonialsPaused = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            function showTestimonial(index, animate) {
                activeTestimonialIndex = (index + testimonialSlides.length) % testimonialSlides.length;
                testimonialSlides.forEach(function(slide, slideIndex) {
                    const isActive = slideIndex === activeTestimonialIndex;
                    slide.hidden = !isActive;
                    slide.setAttribute('aria-hidden', String(!isActive));
                    slide.classList.remove('testimonial-enter');
                    if (isActive && animate) {
                        void slide.offsetWidth;
                        slide.classList.add('testimonial-enter');
                    }
                });
                testimonialIndicator.textContent = (activeTestimonialIndex + 1) + ' / ' + testimonialSlides.length;
            }

            function stopTestimonialRotation() {
                if (testimonialTimer !== null) {
                    window.clearInterval(testimonialTimer);
                    testimonialTimer = null;
                }
            }

            function startTestimonialRotation() {
                stopTestimonialRotation();
                if (!testimonialsPaused && testimonialSlides.length > 1) {
                    testimonialTimer = window.setInterval(function() {
                        showTestimonial(activeTestimonialIndex + 1, true);
                    }, 4000);
                }
            }

            document.getElementById('testimonialPrevious').addEventListener('click', function() {
                showTestimonial(activeTestimonialIndex - 1, true);
                startTestimonialRotation();
            });
            document.getElementById('testimonialNext').addEventListener('click', function() {
                showTestimonial(activeTestimonialIndex + 1, true);
                startTestimonialRotation();
            });
            testimonialPause.addEventListener('click', function() {
                testimonialsPaused = !testimonialsPaused;
                const icon = testimonialPause.querySelector('i');
                icon.className = testimonialsPaused ? 'bi bi-play-fill' : 'bi bi-pause-fill';
                testimonialPause.setAttribute('aria-label', testimonialsPaused ? testimonialPause.dataset.resumeLabel : testimonialPause.dataset.pauseLabel);
                startTestimonialRotation();
            });
            showTestimonial(0, false);
            startTestimonialRotation();
        </script>
    </body>
    </html>
    <?php
    exit;
}

require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'user_store.php';
$user_data = loadAllUsersFromDatabase();

$user_id = $_SESSION['user_id'] ?? null;
$user_info = [];
 
if ($user_id && isset($user_data[$user_id])) {
    $user_info = $user_data[$user_id];
}

$display_name = ($user_info['first_name'] ?? 'User') . ' ' . ($user_info['last_name'] ?? '');
$display_account = $user_info['account_number'] ?? '**** 8842';
$profile_picture = basename((string) ($user_info['profile_picture'] ?? ''));
$profile_picture_url = null;
if ($profile_picture !== '' && is_file(__DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $profile_picture)) {
    $profile_picture_url = 'uploads/' . rawurlencode($profile_picture);
}
$balance_exchange_rates = [
    'USD' => 1.0000, 'EUR' => 0.9200, 'GBP' => 0.7800, 'JPY' => 149.5000,
    'CNY' => 7.2500, 'CHF' => 0.8800, 'CAD' => 1.3700, 'AUD' => 1.5200,
    'NGN' => 1650.0000, 'ZAR' => 18.5000, 'INR' => 83.5000, 'BRL' => 5.4000,
    'AED' => 3.6700, 'SGD' => 1.3400, 'NZD' => 1.6400, 'MXN' => 17.2000,
    'SEK' => 10.5000, 'NOK' => 10.8000, 'DKK' => 6.8500, 'TRY' => 32.0000,
    'SAR' => 3.7500, 'EGP' => 48.5000, 'KES' => 155.0000, 'GHS' => 15.2000,
    'TZS' => 2550.0000
];
$balance_currency_symbols = [
    'USD' => '$', 'EUR' => '€', 'GBP' => '£', 'JPY' => '¥', 'CNY' => '¥',
    'CHF' => 'Fr', 'CAD' => 'C$', 'AUD' => 'A$', 'NGN' => '₦', 'ZAR' => 'R',
    'INR' => '₹', 'BRL' => 'R$', 'AED' => 'د.إ', 'SGD' => 'S$', 'NZD' => 'NZ$',
    'MXN' => 'MX$', 'SEK' => 'kr', 'NOK' => 'kr', 'DKK' => 'kr', 'TRY' => '₺',
    'SAR' => '﷼', 'EGP' => 'E£', 'KES' => 'KSh', 'GHS' => '₵', 'TZS' => 'TSh'
];
$display_currency = strtoupper(trim((string) ($user_info['display_currency'] ?? 'USD')));
if (!isset($balance_exchange_rates[$display_currency])) {
    $display_currency = 'USD';
}
$balance_in_selected_currency = (float) ($user_info['balance'] ?? 0) * $balance_exchange_rates[$display_currency];
$display_balance = number_format($balance_in_selected_currency, 2);
$display_balance_symbol = $balance_currency_symbols[$display_currency];
$display_account_type = $user_info['account_type'] ?? 'Standard Checking';
$display_savings = $display_balance_symbol . number_format(189345.56 * $balance_exchange_rates[$display_currency], 2);
$display_rewards = '1,280';
// ===== END USER DATA =====
?>
<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>" class="<?php echo $dark_mode_class; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Merchant Bank · IMF Digital Banking</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="topbar-responsive.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&display=swap" rel="stylesheet">
    
    <style>
        * { font-family: 'Inter', sans-serif; }
        body { background: #f0f4fa; min-height: 100vh; display: flex; flex-direction: column; }
        
        /* IMF palette */
        .bg-un-deep { background-color: #0a2f5a; }
        .bg-un-blue { background-color: #1a5c9e; }
        .text-un-gold { color: #c9a84c; }
        .btn-un-primary { background: #1a5c9e; border: none; color: #fff; }
        .btn-un-primary:hover { background: #0f4a7a; color: #fff; }
        .btn-un-outline { background: transparent; border: 2px solid #1a5c9e; color: #1a5c9e; }
        .btn-un-outline:hover { background: #1a5c9e; color: #fff; }
        .btn-un-gold { background: #c9a84c; border: none; color: #0a2f5a; font-weight: 600; }
        .btn-un-gold:hover { background: #b3923a; color: #0a2f5a; }
        .card-shadow { box-shadow: 0 10px 30px rgba(10, 47, 90, 0.08); border: none; border-radius: 24px; }
        .un-emblem-sm { width: 36px; height: 36px; background: #1a5c9e; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-size: 18px; font-weight: 700; border: 2px solid #c9a84c; }
        .navbar-brand img { height: 44px; }
        .navbar-brand .bank-match { font-size: 1.5rem !important; font-weight: 700 !important; color: #c9a84c !important; background: transparent !important; -webkit-text-fill-color: #c9a84c !important; letter-spacing: 0; margin-left: 0; padding: 0; line-height: 1.2; }
        .support-number { font-weight: 600; color: #1a5c9e; }
        .footer-un { border-top: 3px solid #c9a84c; background: #f0f4fa; }
        .footer-un .footer-content {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 1rem 2rem;
            min-width: 0;
        }
        .footer-un .footer-brand {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.5rem;
            flex: 1 1 28rem;
            min-width: 0;
        }
        .footer-un .footer-contact {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.5rem;
            flex: 0 1 auto;
            min-width: 0;
        }
        .footer-un .footer-contact > span {
            min-width: 0;
            overflow-wrap: anywhere;
        }
        .footer-un .footer-motto { font-size: 0.9rem; }
        .dashboard-welcome-profile {
            display: flex;
            min-width: 0;
            align-items: center;
            gap: 1rem;
        }
        .dashboard-welcome-avatar {
            display: grid;
            width: 76px;
            height: 76px;
            flex: 0 0 76px;
            place-items: center;
            overflow: hidden;
            border: 3px solid #c9a84c;
            border-radius: 50%;
            background: #1a5c9e;
            color: #fff;
            font-size: 2rem;
        }
        .dashboard-welcome-avatar img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .dashboard-welcome-details { min-width: 0; }
        .dashboard-welcome-details h4 { overflow-wrap: anywhere; }
        .motto-text { font-weight: 800; font-size: 1.2rem; color: #c9a84c; display: inline-block; letter-spacing: 0.5px; }
        .balance-amount { font-size: 2.4rem; font-weight: 700; color: #0a2f5a; letter-spacing: -0.5px; }
        .stat-card { border-radius: 24px; padding: 1.2rem; }
        .transaction-item { border-left: 4px solid #c9a84c; padding-left: 1rem; }
        .transaction-item:hover { background: rgba(201,168,76,0.08); border-radius: 8px; padding-left: 1.2rem; }
        
        /* Dark mode */
        body.dark-mode { background: #121826; color: #e0e4ed; }
        body.dark-mode .card-shadow { background: #1e2638; color: #e0e4ed; box-shadow: 0 10px 30px rgba(0,0,0,0.4); }
        body.dark-mode .footer-un { background: #121826; }
        body.dark-mode .support-number { color: #c9a84c; }
        body.dark-mode .text-muted { color: #a8b2c9 !important; }
        body.dark-mode .balance-amount { color: #f0f4fa; }
        body.dark-mode .language-selector select { background-color: #2a3448; color: #e0e4ed; border-color: #4a5a7a; }
        body.dark-mode .language-selector select:focus { border-color: #c9a84c; box-shadow: 0 0 0 4px rgba(201,168,76,0.25); }
        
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
        
        .toggle-switch { position: relative; width: 52px; height: 28px; background: #ced4da; border-radius: 30px; cursor: pointer; flex-shrink: 0; }
        .toggle-switch .slider { position: absolute; top: 3px; left: 3px; width: 22px; height: 22px; background: white; border-radius: 50%; box-shadow: 0 2px 4px rgba(0,0,0,0.2); }
        body.dark-mode .toggle-switch { background: #4a5a7a; }
        body.dark-mode .toggle-switch .slider { transform: translateX(24px); background: #c9a84c; }
        .toggle-label { font-size: 0.85rem; font-weight: 500; margin-right: 8px; }
        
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
            text-decoration: none;
            color: inherit;
            cursor: pointer;
            min-height: 85px;
        }
        .quick-action-item:hover {
            border-color: #c9a84c;
            background: #f8faff;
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
            border: 2px solid transparent;
        }
        .qa-deposit .quick-action-icon-wrapper {
            background: linear-gradient(135deg, #e8f5e9, #a5d6a7);
            color: #1b5e20;
            border-color: #66bb6a;
        }
        .qa-deposit:hover .quick-action-icon-wrapper {
            background: linear-gradient(135deg, #2e7d32, #1b5e20);
            color: #ffffff;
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
            border-color: #f48fb1;
        }
        .quick-action-label {
            font-size: 0.75rem;
            font-weight: 600;
            color: #1a3b5e;
            text-align: center;
            letter-spacing: 0.3px;
        }
        .quick-action-item:hover .quick-action-label { color: #0a2f5a; }
        .quick-actions-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 16px;
        }
        .quick-actions-header i { color: #c9a84c; font-size: 1.3rem; }
        .quick-actions-header h6 { margin: 0; font-weight: 700; color: #0a2f5a; }
        
        body.dark-mode .quick-action-item {
            background: #1e2638;
            border-color: #2a3448;
        }
        body.dark-mode .quick-action-item:hover {
            background: #252f44;
            border-color: #c9a84c;
        }
        body.dark-mode .quick-action-label { color: #a8b2c9; }
        body.dark-mode .quick-action-item:hover .quick-action-label { color: #e0e4ed; }
        body.dark-mode .quick-actions-header h6 { color: #e0e4ed; }
        
        .service-card {
            background: #ffffff !important;
            border: none !important;
            box-shadow: 0 10px 30px rgba(10, 47, 90, 0.08) !important;
            border-radius: 24px !important;
        }
        .service-card .service-title { color: #a8862c; font-weight: 700; font-size: 1.1rem; }
        .service-card .service-desc { color: #a8862c; font-weight: 500; font-size: 0.95rem; }
        
        .un-association-card {
            background: #ffffff !important;
            border: none !important;
            box-shadow: 0 10px 30px rgba(10, 47, 90, 0.08) !important;
            border-radius: 24px !important;
        }
        body.dark-mode .un-association-card {
            background: #1e2638 !important;
            box-shadow: 0 10px 30px rgba(0,0,0,0.4) !important;
        }
        body.dark-mode .un-association-card h6 { color: #e0e4ed !important; }
        body.dark-mode .un-association-card .text-muted { color: #a8b2c9 !important; }
        
        .support-card {
            background: #ffffff !important;
            border: none !important;
            box-shadow: 0 10px 30px rgba(10, 47, 90, 0.08) !important;
            border-radius: 24px !important;
        }

        body:not(.dark-mode) { background: #d9dee4; }
        body:not(.dark-mode) .card-shadow,
        body:not(.dark-mode) .service-card,
        body:not(.dark-mode) .un-association-card,
        body:not(.dark-mode) .support-card {
            background: #e6e9ec !important;
            border: 1px solid #cbd2d9 !important;
            box-shadow: 0 6px 18px rgba(10, 47, 90, 0.1) !important;
        }
        body:not(.dark-mode) .quick-action-item { background-color: #e1e5e9; border-color: #cbd2d9; }
        body:not(.dark-mode) .quick-action-item:hover { background-color: #d7dde3; }
        body:not(.dark-mode) .footer-un { background: #d9dee4; }
        body:not(.dark-mode) .language-selector select { background-color: #e1e5e9; }
        body.dark-mode .support-card {
            background: #1e2638 !important;
            box-shadow: 0 10px 30px rgba(0,0,0,0.4) !important;
        }
        
        @media (max-width: 576px) {
            .balance-amount { font-size: 1.8rem; }
            .navbar-brand .bank-match { font-size: 1.2rem !important; }
            .quick-actions-grid { gap: 6px; }
            .quick-action-icon-wrapper { width: 38px; height: 38px; font-size: 1rem; border-radius: 10px; }
            .quick-action-label { font-size: 0.55rem; }
            .quick-action-item { padding: 10px 2px; border-radius: 12px; min-height: 62px; }
            .btn-logout { font-size: 0.7rem !important; padding: 0.2rem 0.6rem !important; }
            .footer-un { padding-block: 1rem !important; }
            .footer-un .footer-content { gap: 0.85rem; }
            .footer-un .footer-brand,
            .footer-un .footer-contact { width: 100%; }
            .footer-un .footer-brand { line-height: 1.4; }
            .footer-un .footer-motto { max-width: 100%; }
            .footer-un .footer-contact { font-size: 0.75rem; }
        }
        @media (max-width: 991.98px) {
            .dashboard-welcome-profile { gap: 0.75rem; }
            .dashboard-welcome-avatar { width: 64px; height: 64px; flex-basis: 64px; }
            .footer-un .footer-content {
                flex-direction: column;
                justify-content: center;
                text-align: center;
            }
            .footer-un .footer-content { gap: 0.75rem; }
            .footer-un .footer-brand {
                width: 100%;
                flex: 0 1 auto;
                justify-content: center;
                gap: 0.35rem;
                line-height: 1.4;
            }
            .footer-un .footer-contact {
                width: 100%;
                flex-direction: column;
                justify-content: center;
                gap: 0.35rem;
                max-width: 100%;
                overflow-wrap: anywhere;
            }
            .footer-un .footer-motto { font-size: 0.8rem; }
            .footer-un .footer-contact .footer-contact-divider { display: none; }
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
                    <span class="un-association">IMF · International Monetary Fund</span>
                    <span class="sdg-badge">IMF Partner</span>
                    <span class="motto-text-top">✦ Your future, our priority ✦</span>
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
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-2">
                    <li class="nav-item"><a class="nav-link active" href="index.php"><i class="bi bi-house-door-fill me-1"></i> <?php echo $t['nav_dashboard']; ?></a></li>
                    <li class="nav-item"><a class="nav-link" href="transfer.php"><i class="bi bi-arrow-left-right me-1"></i> <?php echo $t['nav_transfers']; ?></a></li>
                    <li class="nav-item"><a class="nav-link" href="history.php"><i class="bi bi-clock-history me-1"></i> <?php echo $t['nav_history']; ?></a></li>
                    <li class="nav-item"><a class="nav-link" href="profile.php"><i class="bi bi-person-circle me-1"></i> <?php echo $t['nav_profile']; ?></a></li>
                    <li class="nav-item">
                        <a class="btn btn-logout" href="logout.php">
                            <i class="bi bi-box-arrow-right me-1"></i> <?php echo $t['nav_logout']; ?>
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
        <!-- Welcome Row -->
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card card-shadow p-4 d-flex flex-wrap align-items-center justify-content-between">
                    <div class="dashboard-welcome-profile">
                        <div class="dashboard-welcome-avatar">
                            <?php if ($profile_picture_url !== null): ?>
                                <img src="<?php echo htmlspecialchars($profile_picture_url, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($display_name, ENT_QUOTES, 'UTF-8'); ?>">
                            <?php else: ?>
                                <i class="bi bi-person-fill" aria-hidden="true"></i>
                            <?php endif; ?>
                        </div>
                        <div class="dashboard-welcome-details">
                            <span class="badge bg-un-blue text-white mb-2"><i class="bi bi-shield-check me-1"></i> <?php echo $t['verified']; ?></span>
                            <h4 class="fw-normal"><?php echo $t['welcome_back']; ?>, <strong><?php echo $display_name; ?></strong></h4>
                            <div class="d-flex gap-3 mt-1 flex-wrap">
                                <span class="text-muted"><?php echo $t['account']; ?> · <?php echo $display_account; ?></span>
                                <span class="text-un-gold fw-bold">●</span>
                                <span class="text-muted"><?php echo $display_account_type; ?></span>
                                <span class="badge bg-success bg-opacity-10 text-success"><i class="bi bi-check-circle"></i> <?php echo $t['active']; ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="mt-2 mt-sm-0">
                        <span class="badge bg-white text-dark border border-un-gold p-2"><i class="bi bi-globe2 me-1 text-un-gold"></i> <?php echo $t['un_global_partner']; ?></span>
                    </div>
                </div>

                <!-- Balance + Stats -->
                <div class="row mt-4 g-3">
                    <div class="col-md-4">
                        <div class="card card-shadow p-3 stat-card h-100">
                            <span class="text-muted"><?php echo $t['available']; ?></span>
                            <h2 class="balance-amount"><?php echo htmlspecialchars($display_balance_symbol, ENT_QUOTES, 'UTF-8'); ?><?php echo $display_balance; ?> <small class="balance-currency-code"><?php echo htmlspecialchars($display_currency, ENT_QUOTES, 'UTF-8'); ?></small></h2>
                            <span class="badge bg-success bg-opacity-10 text-success"><i class="bi bi-arrow-up-short"></i> +2.4%</span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card card-shadow p-3 stat-card h-100">
                            <span class="text-muted"><?php echo $t['savings']; ?></span>
                            <h2 class="balance-amount"><?php echo htmlspecialchars($display_savings, ENT_QUOTES, 'UTF-8'); ?> <small class="balance-currency-code"><?php echo htmlspecialchars($display_currency, ENT_QUOTES, 'UTF-8'); ?></small></h2>
                            <span class="badge bg-un-blue bg-opacity-10 text-un-blue"><i class="bi bi-piggy-bank"></i> <?php echo $t['un_savings']; ?></span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card card-shadow p-3 stat-card h-100">
                            <span class="text-muted"><?php echo $t['rewards']; ?></span>
                            <h2 class="balance-amount"><?php echo $display_rewards; ?></h2>
                            <span class="badge bg-un-gold bg-opacity-10 text-un-gold"><i class="bi bi-star-fill"></i> <?php echo $t['un_points']; ?></span>
                        </div>
                    </div>
                </div>

                <!-- Make Transfer Card -->
                <div class="card card-shadow mt-4 p-4">
                    <h5 class="mb-3"><i class="bi bi-send-fill text-un-gold me-2"></i> <?php echo $t['make_transfer']; ?></h5>
                    <p class="text-muted"><?php echo $t['transfer_desc']; ?></p>
                    
                    <a href="transfer.php" class="text-decoration-none d-block">
                        <button class="btn btn-un-primary w-100 py-3">
                            <i class="bi bi-arrow-right-circle me-2"></i> <?php echo $t['go_to_transfer']; ?>
                            <i class="bi bi-chevron-right ms-2"></i>
                        </button>
                    </a>
                    
                    <hr class="my-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <h6 class="mb-0"><i class="bi bi-clock-history me-2 text-un-gold"></i> <?php echo $t['recent_activity']; ?></h6>
                        <a href="statement.php" class="text-un-blue text-decoration-none fw-bold"><?php echo $t['view_all']; ?> <i class="bi bi-arrow-right ms-1"></i></a>
                    </div>
                    <div class="mt-2">
                        <div class="transaction-item d-flex justify-content-between py-1">
                            <span><i class="bi bi-arrow-up-right-circle text-danger me-2"></i> Sent to UNHCR</span>
                            <span class="fw-semibold">-$450.00</span>
                        </div>
                        <div class="transaction-item d-flex justify-content-between py-1">
                            <span><i class="bi bi-arrow-down-left-circle text-success me-2"></i> Received from WHO</span>
                            <span class="fw-semibold">+$1,200.00</span>
                        </div>
                        <div class="transaction-item d-flex justify-content-between py-1">
                            <span><i class="bi bi-arrow-up-right-circle text-danger me-2"></i> Sent to UNDP</span>
                            <span class="fw-semibold">-$75.00</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- RIGHT PANEL -->
            <div class="col-lg-4">
                <!-- Quick Actions -->
                <div class="card card-shadow p-4 mb-4">
                    <div class="quick-actions-header">
                        <i class="bi bi-grid-3x3-gap-fill"></i>
                        <h6><?php echo $t['quick_actions']; ?></h6>
                    </div>
                    <div class="quick-actions-grid">
                        <a href="deposit.php" class="quick-action-item qa-deposit">
                            <div class="quick-action-icon-wrapper"><i class="bi bi-cash-stack"></i></div>
                            <span class="quick-action-label"><?php echo $t['deposit']; ?></span>
                        </a>
                        <a href="cards.php" class="quick-action-item qa-cards">
                            <div class="quick-action-icon-wrapper"><i class="bi bi-credit-card"></i></div>
                            <span class="quick-action-label"><?php echo $t['cards']; ?></span>
                        </a>
                        <a href="invest.php" class="quick-action-item qa-invest">
                            <div class="quick-action-icon-wrapper"><i class="bi bi-graph-up"></i></div>
                            <span class="quick-action-label"><?php echo $t['invest']; ?></span>
                        </a>
                        <a href="imf-projects.php" class="quick-action-item qa-imf-projects">
                            <div class="quick-action-icon-wrapper"><i class="bi bi-globe"></i></div>
                            <span class="quick-action-label"><?php echo $t['imf_projects']; ?></span>
                        </a>
                        <a href="exchange.php" class="quick-action-item qa-exchange">
                            <div class="quick-action-icon-wrapper"><i class="bi bi-arrow-repeat"></i></div>
                            <span class="quick-action-label"><?php echo $t['exchange']; ?></span>
                        </a>
                        <a href="statement.php" class="quick-action-item qa-statements">
                            <div class="quick-action-icon-wrapper"><i class="bi bi-file-earmark-pdf"></i></div>
                            <span class="quick-action-label"><?php echo $t['statements']; ?></span>
                        </a>
                    </div>
                </div>

                <!-- Support -->
                <div class="card support-card p-4 mb-4">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="un-emblem-sm">🌐</span>
                        <div><h6 class="mb-0 fw-bold"><?php echo $t['support']; ?></h6><span class="text-muted small"><?php echo $t['un_partner_assistance']; ?></span></div>
                    </div>
                    <hr>
                    <div class="d-flex flex-column gap-2">
                        <span><i class="bi bi-telephone-fill text-un-gold me-2"></i> <strong><?php echo $t['support_phone']; ?></strong></span>
                        <span><i class="bi bi-envelope-fill text-un-gold me-2"></i> <?php echo $t['support_email']; ?></span>
                        <span><i class="bi bi-clock me-2 text-un-gold"></i> 24/7 · 365</span>
                    </div>
                    <div class="mt-3"><button class="btn btn-un-gold w-100"><i class="bi bi-chat-dots me-1"></i> <?php echo $t['chat_now']; ?></button></div>
                </div>

                <!-- IMF Association -->
                <div class="card un-association-card p-4">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-shield-check fs-2 text-un-gold"></i>
                        <div><h6 class="mb-0 fw-bold"><?php echo $t['un_association_card']; ?></h6><small class="text-muted"><?php echo $t['supporting_sdg']; ?></small></div>
                    </div>
                    <div class="mt-2 d-flex gap-2 flex-wrap">
                        <span class="badge bg-un-blue">🌍 <?php echo $t['un_global_compact']; ?></span>
                        <span class="badge bg-un-gold text-dark"><?php echo $t['sdg_goals']; ?></span>
                    </div>
                    <div class="mt-3 small"><i class="bi bi-check-circle-fill text-success me-1"></i> <?php echo $t['un_funding']; ?></div>
                </div>
            </div>
        </div>

        <!-- Services Row -->
        <div class="row mt-4 g-3">
            <div class="col-md-4">
                <div class="service-card p-3 d-flex align-items-center gap-3">
                    <i class="bi bi-house-heart fs-2 text-un-gold"></i>
                    <div>
                        <strong class="service-title"><?php echo $t['mortgage']; ?></strong><br>
                        <span class="service-desc"><?php echo $t['un_rate']; ?></span>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="service-card p-3 d-flex align-items-center gap-3">
                    <i class="bi bi-shield-plus fs-2 text-un-gold"></i>
                    <div>
                        <strong class="service-title"><?php echo $t['insurance']; ?></strong><br>
                        <span class="service-desc"><?php echo $t['un_global_coverage']; ?></span>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="service-card p-3 d-flex align-items-center gap-3">
                    <i class="bi bi-newspaper fs-2 text-un-gold"></i>
                    <div>
                        <strong class="service-title"><?php echo $t['un_news']; ?></strong><br>
                        <span class="service-desc"><?php echo $t['sustainable_finance']; ?></span>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- FOOTER -->
    <footer class="footer-un py-3 mt-4">
        <div class="container footer-content">
            <div class="footer-brand">
                <span class="un-emblem-sm">🌍</span>
                <span class="fw-bold text-un-deep"><?php echo $t['footer_bank_name']; ?></span>
                <span class="badge bg-un-gold text-dark"><?php echo $t['est']; ?> 2026</span>
                <span class="motto-text footer-motto"><?php echo $t['footer_motto']; ?></span>
            </div>
            <div class="text-muted small footer-contact">
                <span><i class="bi bi-telephone-fill me-1"></i><?php echo $t['support_phone']; ?></span>
                <span class="footer-contact-divider">|</span>
                <span><i class="bi bi-envelope-fill me-1"></i><?php echo $t['support_email']; ?></span>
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