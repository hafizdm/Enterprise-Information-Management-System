<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">

    <title>Change Password | EIMS</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        :root {
            --eims-primary: #2563EB;
            --eims-primary-hover: #1D4ED8;
            --eims-secondary: #60A5FA;
            --eims-light-blue: #DBEAFE;
            --eims-navy: #172B4D;
            --eims-bg: #F5F7FB;
            --eims-border: #E2E8F0;
            --eims-text-secondary: #64748B;
        }

        * {
            box-sizing: border-box;
        }

        html, body {
            margin: 0;
            padding: 0;
            min-height: 100%;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: var(--eims-bg);
            color: var(--eims-navy);
            -webkit-font-smoothing: antialiased;
        }

        .auth-page {
            position: relative;
            min-height: 100vh;
            width: 100%;
            overflow: hidden;
            display: flex;
            align-items: center;
            background-color: #EDF3FB;
            background-image: url("{{ asset('images/login/bg-construction.png') }}");
            background-size: cover;
            background-position: left bottom;
            background-repeat: no-repeat;
        }

        .auth-page::before {
            content: '';
            position: absolute;
            inset: 0;
            z-index: 1;
            pointer-events: none;
            background:
                linear-gradient(125deg,
                    rgba(244, 248, 255, 0.94) 0%,
                    rgba(241, 246, 255, 0.80) 34%,
                    rgba(241, 246, 255, 0.32) 58%,
                    rgba(241, 246, 255, 0.06) 80%);
        }

        .decor-top-left {
            position: absolute;
            top: 0;
            left: 0;
            width: 56px;
            height: 155px;
            z-index: 2;
            pointer-events: none;
        }

        .decor-bottom-right {
            position: absolute;
            right: 0;
            bottom: 0;
            width: 58vw;
            max-width: 820px;
            height: 62vh;
            max-height: 540px;
            z-index: 2;
            pointer-events: none;
        }

        .auth-container {
            position: relative;
            z-index: 3;
            width: 100%;
            max-width: 1380px;
            margin: 0 auto;
            padding: 36px 56px;
            min-height: 100vh;
            display: grid;
            grid-template-columns: minmax(0, 1fr) 520px;
            align-items: center;
            gap: 48px;
        }

        /* Left Column */
        .auth-left {
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
            align-self: stretch;
            padding-top: 4px;
            padding-bottom: 180px;
        }

        .company-header {
            display: flex;
            align-items: center;
            gap: 18px;
            margin-bottom: 58px;
        }

        .company-logo {
            height: 44px;
            width: auto;
            object-fit: contain;
            display: block;
        }

        .company-divider {
            width: 1.5px;
            height: 40px;
            background-color: #94A3B8;
            flex-shrink: 0;
        }

        .company-meta-name {
            font-size: 16px;
            font-weight: 700;
            color: var(--eims-navy);
            line-height: 1.3;
        }

        .company-meta-role {
            font-size: 13.5px;
            font-weight: 500;
            color: #475569;
            line-height: 1.35;
        }

        .hero-copy {
            max-width: 520px;
        }

        .eims-pill-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 6px 18px;
            border-radius: 999px;
            background: linear-gradient(135deg, #2563EB 0%, #3B82F6 100%);
            color: #FFFFFF;
            font-size: 15px;
            font-weight: 700;
            letter-spacing: 0.03em;
            margin-bottom: 18px;
            box-shadow: 0 4px 14px rgba(37, 99, 235, 0.22);
        }

        .hero-heading {
            font-size: clamp(36px, 3.6vw, 50px);
            font-weight: 700;
            line-height: 1.13;
            letter-spacing: -0.025em;
            color: var(--eims-navy);
            margin: 0 0 18px 0;
        }

        .hero-description {
            font-size: 17px;
            font-weight: 400;
            line-height: 1.55;
            color: #334155;
            margin: 0;
            max-width: 460px;
        }

        /* Right Floating Card */
        .auth-right {
            display: flex;
            justify-content: flex-end;
            align-items: center;
        }

        .auth-card {
            position: relative;
            width: 100%;
            max-width: 520px;
            background: #FFFFFF;
            border-radius: 22px;
            border: 1px solid rgba(226, 232, 240, 0.85);
            box-shadow:
                0 24px 60px -12px rgba(23, 43, 77, 0.16),
                0 8px 24px -6px rgba(37, 99, 235, 0.08);
            padding: 40px 44px 38px;
            overflow: hidden;
        }

        .card-wave-decor {
            position: absolute;
            top: 0;
            right: 0;
            width: 245px;
            height: 220px;
            z-index: 0;
            pointer-events: none;
        }

        .auth-card-inner {
            position: relative;
            z-index: 1;
        }

        .card-brand-row {
            display: flex;
            align-items: center;
            justify-content: flex-start;
            gap: 14px;
            margin-bottom: 24px;
        }

        .card-brand-icon {
            width: 50px;
            height: 50px;
            flex-shrink: 0;
        }

        .card-brand-title {
            font-size: 30px;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: #0F172A;
            line-height: 1.05;
        }

        .card-brand-sub {
            font-size: 13px;
            font-weight: 500;
            color: #334155;
            line-height: 1.3;
            margin-top: 2px;
        }

        .card-heading {
            font-size: 23px;
            font-weight: 700;
            color: #0F172A;
            margin: 0 0 4px 0;
            letter-spacing: -0.015em;
        }

        .card-subtitle {
            font-size: 14px;
            color: var(--eims-text-secondary);
            margin: 0 0 18px 0;
        }

        /* Security Notice Banner */
        .security-banner {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            background-color: var(--eims-light-blue);
            border-left: 4px solid var(--eims-primary);
            border-radius: 10px;
            padding: 11px 14px;
            margin-bottom: 18px;
            color: var(--eims-navy);
            font-size: 13px;
            font-weight: 500;
            line-height: 1.45;
        }

        .security-banner i {
            color: var(--eims-primary);
            font-size: 16px;
            margin-top: 1px;
            flex-shrink: 0;
        }

        .auth-alert {
            font-size: 13px;
            border-radius: 10px;
            padding: 10px 14px;
            margin-bottom: 16px;
        }

        /* Input Fields */
        .field-group {
            margin-bottom: 14px;
        }

        .field-label {
            display: block;
            font-size: 12.5px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 5px;
        }

        .input-group-eims {
            position: relative;
        }

        .input-icon-left {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #64748B;
            font-size: 16px;
            pointer-events: none;
            z-index: 2;
        }

        .eims-input {
            width: 100%;
            height: 46px;
            padding: 10px 44px 10px 42px;
            font-size: 14px;
            font-weight: 400;
            color: var(--eims-navy);
            background-color: #FFFFFF;
            border: 1px solid var(--eims-border);
            border-radius: 10px;
            outline: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .eims-input::placeholder {
            color: #94A3B8;
        }

        .eims-input:focus {
            border-color: var(--eims-primary);
            box-shadow: 0 0 0 3.5px rgba(37, 99, 235, 0.14);
        }

        .eims-input.is-invalid {
            border-color: #DC2626;
        }

        .password-toggle-btn {
            position: absolute;
            right: 9px;
            top: 50%;
            transform: translateY(-50%);
            width: 32px;
            height: 32px;
            border: none;
            background: transparent;
            color: #475569;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
            cursor: pointer;
            z-index: 2;
            transition: color 0.15s ease, background-color 0.15s ease;
        }

        .password-toggle-btn:hover {
            color: var(--eims-primary);
            background-color: #F1F5F9;
        }

        /* Password Strength Indicator */
        .strength-wrap {
            margin-top: 8px;
        }

        .strength-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12px;
            margin-bottom: 5px;
        }

        .strength-caption {
            color: var(--eims-text-secondary);
            font-weight: 500;
        }

        .strength-label {
            font-weight: 600;
            color: var(--eims-text-secondary);
        }

        .strength-label.is-weak { color: #DC2626; }
        .strength-label.is-medium { color: #D97706; }
        .strength-label.is-strong { color: #16A34A; }

        .strength-bars {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 6px;
            margin-bottom: 7px;
        }

        .strength-bar {
            height: 4px;
            border-radius: 999px;
            background-color: #E2E8F0;
            transition: background-color 0.2s ease;
        }

        .strength-bar.active-weak { background-color: #DC2626; }
        .strength-bar.active-medium { background-color: #D97706; }
        .strength-bar.active-strong { background-color: #16A34A; }

        .password-guidance {
            display: flex;
            flex-wrap: wrap;
            gap: 6px 14px;
            font-size: 11.5px;
            color: var(--eims-text-secondary);
            margin-top: 4px;
        }

        .guidance-item {
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .guidance-item i {
            font-size: 12px;
            color: #94A3B8;
        }

        .guidance-item.is-met {
            color: #15803D;
        }

        .guidance-item.is-met i {
            color: #16A34A;
        }

        /* Primary Submit Button (Matching Login Micro-Interactions) */
        .btn-signin {
            position: relative;
            overflow: hidden;
            width: 100%;
            height: 48px;
            margin-top: 8px;
            border: none;
            border-radius: 10px;
            background-color: var(--eims-primary);
            color: #FFFFFF;
            font-size: 15px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
            box-shadow: 0 6px 18px rgba(37, 99, 235, 0.24);
            transition:
                background-color 280ms cubic-bezier(0.22, 1, 0.36, 1),
                transform 280ms cubic-bezier(0.22, 1, 0.36, 1),
                box-shadow 280ms cubic-bezier(0.22, 1, 0.36, 1);
            will-change: transform;
        }

        .btn-signin::after {
            content: '';
            position: absolute;
            top: 0;
            left: -120%;
            width: 65%;
            height: 100%;
            background: linear-gradient(
                110deg,
                transparent 0%,
                rgba(255, 255, 255, 0.28) 50%,
                transparent 100%
            );
            transform: skewX(-20deg);
            pointer-events: none;
            opacity: 0;
        }

        .btn-signin-content {
            position: relative;
            z-index: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-signin-icon {
            display: inline-flex;
            align-items: center;
            font-size: 16px;
            transition: transform 280ms cubic-bezier(0.22, 1, 0.36, 1);
        }

        .btn-signin-spinner {
            display: none;
            width: 16px;
            height: 16px;
            border: 2px solid rgba(255, 255, 255, 0.35);
            border-top-color: #FFFFFF;
            border-radius: 50%;
            flex-shrink: 0;
        }

        .btn-signin:focus-visible {
            outline: 2px solid #93C5FD;
            outline-offset: 2px;
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.22);
        }

        @media (hover: hover) and (pointer: fine) {
            .btn-signin:not(:disabled):not(.is-loading):hover {
                background-color: var(--eims-primary-hover);
                transform: translateY(-2px);
                box-shadow: 0 12px 26px rgba(37, 99, 235, 0.34);
                animation: button-hover-lift 280ms cubic-bezier(0.22, 1, 0.36, 1) forwards;
            }

            .btn-signin:not(:disabled):not(.is-loading):hover::after {
                opacity: 1;
                animation: button-shine 680ms cubic-bezier(0.22, 1, 0.36, 1) forwards;
            }

            .btn-signin:not(:disabled):not(.is-loading):hover .btn-signin-icon {
                transform: translateX(3px);
            }
        }

        .btn-signin:not(:disabled):not(.is-loading):active {
            transform: scale(0.98);
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.24);
        }

        .btn-signin.is-pressed {
            animation: button-press 180ms cubic-bezier(0.22, 1, 0.36, 1);
        }

        .btn-signin.is-loading,
        .btn-signin:disabled {
            background-color: var(--eims-primary);
            color: #FFFFFF;
            opacity: 0.94;
            cursor: wait;
            transform: none;
            box-shadow: 0 6px 18px rgba(37, 99, 235, 0.24);
        }

        .btn-signin.is-loading .btn-signin-icon {
            display: none;
        }

        .btn-signin.is-loading .btn-signin-spinner {
            display: inline-block;
            animation: loading-spinner 0.75s linear infinite;
        }

        @keyframes button-hover-lift {
            from { transform: translateY(0); }
            to { transform: translateY(-2px); }
        }

        @keyframes button-shine {
            0% { left: -120%; opacity: 0; }
            20% { opacity: 1; }
            100% { left: 145%; opacity: 0; }
        }

        @keyframes button-press {
            0% { transform: scale(1); }
            50% { transform: scale(0.98); }
            100% { transform: scale(1); }
        }

        @keyframes loading-spinner {
            to { transform: rotate(360deg); }
        }

        @media (prefers-reduced-motion: reduce) {
            .btn-signin,
            .btn-signin-icon {
                transition: background-color 150ms ease, box-shadow 150ms ease;
            }
            .btn-signin:hover,
            .btn-signin:active,
            .btn-signin.is-pressed {
                transform: none !important;
                animation: none !important;
            }
            .btn-signin:hover::after {
                display: none;
                animation: none !important;
            }
            .btn-signin:hover .btn-signin-icon {
                transform: none !important;
            }
            .btn-signin.is-loading .btn-signin-spinner {
                animation: loading-spinner 1.4s linear infinite;
            }
        }

        /* Laptop */
        @media (max-width: 1199.98px) {
            .auth-container {
                padding: 32px 36px;
                grid-template-columns: minmax(0, 1fr) 470px;
                gap: 32px;
            }

            .auth-card {
                padding: 34px 34px 32px;
            }
        }

        /* Tablet */
        @media (max-width: 991.98px) {
            .decor-top-left {
                width: 28px;
                height: 82px;
            }

            .auth-page {
                background-position: center bottom;
            }

            .auth-container {
                grid-template-columns: 1fr;
                padding: 28px 24px 36px;
                gap: 24px;
                align-items: start;
            }

            .auth-left {
                padding-bottom: 0;
            }

            .company-header {
                margin-bottom: 24px;
                padding-left: 14px;
            }

            .hero-heading {
                font-size: 32px;
                margin-bottom: 10px;
            }

            .hero-description {
                font-size: 15px;
            }

            .auth-right {
                justify-content: center;
            }

            .auth-card {
                max-width: 500px;
            }
        }

        /* Mobile */
        @media (max-width: 575.98px) {
            .decor-top-left {
                width: 20px;
                height: 58px;
            }

            .decor-bottom-right {
                width: 85vw;
                height: 36vh;
            }

            .auth-container {
                padding: 20px 16px 28px;
                gap: 18px;
            }

            .company-header {
                gap: 12px;
                margin-bottom: 16px;
                padding-left: 10px;
            }

            .company-logo {
                height: 32px;
            }

            .company-divider {
                height: 28px;
            }

            .company-meta-name {
                font-size: 13.5px;
            }

            .company-meta-role {
                font-size: 12px;
            }

            .hero-copy {
                display: none;
            }

            .auth-card {
                padding: 28px 20px 26px;
                border-radius: 18px;
            }

            .card-brand-row {
                margin-bottom: 20px;
            }

            .card-brand-icon {
                width: 42px;
                height: 42px;
            }

            .card-brand-title {
                font-size: 25px;
            }

            .card-heading {
                font-size: 20px;
            }
        }
    </style>
</head>

<body>
    <main class="auth-page">
        <!-- Top-left diagonal blue ribbon -->
        <svg class="decor-top-left" viewBox="0 0 56 155" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <polygon points="0,0 56,0 0,155" fill="#2563EB" />
            <polygon points="0,0 32,0 0,92" fill="#3B82F6" opacity="0.55" />
        </svg>

        <!-- Bottom-right diagonal blue ribbon -->
        <svg class="decor-bottom-right" viewBox="0 0 820 540" preserveAspectRatio="none" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <defs>
                <linearGradient id="eimsBottomBlue" x1="0%" y1="100%" x2="100%" y2="0%">
                    <stop offset="0%" stop-color="#2563EB" />
                    <stop offset="55%" stop-color="#60A5FA" />
                    <stop offset="100%" stop-color="#93C5FD" />
                </linearGradient>
            </defs>
            <polygon points="150,540 820,40 820,540" fill="url(#eimsBottomBlue)" opacity="0.88" />
            <polygon points="122,540 820,12 820,44 156,540" fill="#2563EB" />
        </svg>

        <div class="auth-container">
            <!-- LEFT CONTENT -->
            <section class="auth-left" aria-label="Company and Account Security Overview">
                <header class="company-header">
                    <img
                        src="{{ asset('images/company-logo.png') }}"
                        alt="RAPID INFRASTRUKTUR"
                        class="company-logo"
                    >
                    <span class="company-divider" aria-hidden="true"></span>
                    <div>
                        <div class="company-meta-name">PT Rapid Infrastruktur Indonesia</div>
                        <div class="company-meta-role">EPC Contractor</div>
                    </div>
                </header>

                <div class="hero-copy">
                    <div class="eims-pill-badge">
                        <i class="bi bi-shield-check" aria-hidden="true"></i>
                        <span>EIMS</span>
                    </div>
                    <h1 class="hero-heading">
                        Secure Your<br>
                        Account
                    </h1>
                    <p class="hero-description">
                        Keep your account protected by creating a strong and secure password.
                    </p>
                </div>
            </section>

            <!-- RIGHT CHANGE PASSWORD CARD -->
            <section class="auth-right" aria-label="Change Password Form">
                <div class="auth-card">
                    <svg class="card-wave-decor" viewBox="0 0 245 220" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M52,0 C95,62 155,78 245,148 L245,0 Z" fill="#DBEAFE" opacity="0.72" />
                        <path d="M128,0 C158,52 198,84 245,112 L245,0 Z" fill="#EFF6FF" opacity="0.92" />
                        <path d="M74,0 C112,56 168,74 245,132" stroke="#93C5FD" stroke-width="18" stroke-linecap="round" opacity="0.32" />
                    </svg>

                    <div class="auth-card-inner">
                        <div class="card-brand-row">
                            <svg class="card-brand-icon" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                <path d="M32 8L56 20L32 32L8 20L32 8Z" fill="#2563EB" />
                                <path d="M8 29L32 41L56 29L56 34.5L32 46.5L8 34.5V29Z" fill="#3B82F6" />
                                <path d="M8 40.5L32 52.5L56 40.5L56 46L32 58L8 46V40.5Z" fill="#1D4ED8" />
                            </svg>
                            <div>
                                <div class="card-brand-title">EIMS</div>
                                <div class="card-brand-sub">
                                    Enterprise Information<br>
                                    Management System
                                </div>
                            </div>
                        </div>

                        <h2 class="card-heading">Change Your Password</h2>
                        <p class="card-subtitle">Secure your account with a new password.</p>

                        <div class="security-banner" role="status">
                            <i class="bi bi-shield-check" aria-hidden="true"></i>
                            <span>For security, you must change your temporary password before continuing.</span>
                        </div>

                        @if ($errors->any())
                            <div class="alert alert-danger auth-alert" role="alert">
                                <ul class="mb-0 ps-3">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form id="changePasswordForm" method="POST" action="{{ route('password.change.update') }}" novalidate>
                            @csrf

                            <!-- Current Password -->
                            <div class="field-group">
                                <label for="current_password" class="field-label">Current Password</label>
                                <div class="input-group-eims">
                                    <i class="bi bi-lock input-icon-left" aria-hidden="true"></i>
                                    <input
                                        type="password"
                                        class="eims-input @error('current_password') is-invalid @enderror"
                                        id="current_password"
                                        name="current_password"
                                        placeholder="Enter your temporary or current password"
                                        autocomplete="current-password"
                                        required
                                        autofocus
                                    >
                                    <button
                                        type="button"
                                        class="password-toggle-btn js-toggle-password"
                                        data-target="current_password"
                                        aria-label="Show current password"
                                        aria-pressed="false"
                                    >
                                        <i class="bi bi-eye-slash" aria-hidden="true"></i>
                                    </button>
                                </div>
                                @error('current_password')
                                    <div class="invalid-feedback d-block mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- New Password -->
                            <div class="field-group">
                                <label for="password" class="field-label">New Password</label>
                                <div class="input-group-eims">
                                    <i class="bi bi-lock input-icon-left" aria-hidden="true"></i>
                                    <input
                                        type="password"
                                        class="eims-input @error('password') is-invalid @enderror"
                                        id="password"
                                        name="password"
                                        placeholder="Minimum 8 characters"
                                        autocomplete="new-password"
                                        required
                                    >
                                    <button
                                        type="button"
                                        class="password-toggle-btn js-toggle-password"
                                        data-target="password"
                                        aria-label="Show new password"
                                        aria-pressed="false"
                                    >
                                        <i class="bi bi-eye-slash" aria-hidden="true"></i>
                                    </button>
                                </div>
                                @error('password')
                                    <div class="invalid-feedback d-block mt-1">{{ $message }}</div>
                                @enderror

                                <div class="strength-wrap" aria-live="polite">
                                    <div class="strength-header">
                                        <span class="strength-caption">Password strength</span>
                                        <span id="strengthLabel" class="strength-label">—</span>
                                    </div>
                                    <div class="strength-bars">
                                        <div id="strengthBar1" class="strength-bar"></div>
                                        <div id="strengthBar2" class="strength-bar"></div>
                                        <div id="strengthBar3" class="strength-bar"></div>
                                    </div>
                                    <div class="password-guidance">
                                        <span id="reqMinLength" class="guidance-item">
                                            <i class="bi bi-circle" aria-hidden="true"></i>
                                            <span>Minimum 8 characters</span>
                                        </span>
                                        <span id="reqMix" class="guidance-item">
                                            <i class="bi bi-circle" aria-hidden="true"></i>
                                            <span>Mix letters, numbers &amp; symbols recommended</span>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Confirm New Password -->
                            <div class="field-group mb-3">
                                <label for="password_confirmation" class="field-label">Confirm New Password</label>
                                <div class="input-group-eims">
                                    <i class="bi bi-lock input-icon-left" aria-hidden="true"></i>
                                    <input
                                        type="password"
                                        class="eims-input @error('password_confirmation') is-invalid @enderror"
                                        id="password_confirmation"
                                        name="password_confirmation"
                                        placeholder="Re-enter your new password"
                                        autocomplete="new-password"
                                        required
                                    >
                                    <button
                                        type="button"
                                        class="password-toggle-btn js-toggle-password"
                                        data-target="password_confirmation"
                                        aria-label="Show confirm password"
                                        aria-pressed="false"
                                    >
                                        <i class="bi bi-eye-slash" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>

                            <button type="submit" id="changePasswordBtn" class="btn-signin">
                                <span class="btn-signin-content">
                                    <span class="btn-signin-spinner" aria-hidden="true"></span>
                                    <i class="bi bi-shield-check btn-signin-icon" aria-hidden="true"></i>
                                    <span id="changePasswordBtnText">Change Password</span>
                                </span>
                            </button>
                        </form>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Show/Hide password toggles for all 3 password inputs
            document.querySelectorAll('.js-toggle-password').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const inputId = btn.getAttribute('data-target');
                    const input = document.getElementById(inputId);
                    const icon = btn.querySelector('i');
                    if (!input || !icon) return;

                    const isHidden = input.getAttribute('type') === 'password';
                    input.setAttribute('type', isHidden ? 'text' : 'password');
                    icon.className = isHidden ? 'bi bi-eye' : 'bi bi-eye-slash';
                    btn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
                });
            });

            // Password Strength Indicator & Guidance
            const newPasswordInput = document.getElementById('password');
            const strengthLabel = document.getElementById('strengthLabel');
            const bars = [
                document.getElementById('strengthBar1'),
                document.getElementById('strengthBar2'),
                document.getElementById('strengthBar3')
            ];
            const reqMinLength = document.getElementById('reqMinLength');
            const reqMix = document.getElementById('reqMix');

            function updateGuidanceItem(el, met) {
                if (!el) return;
                el.classList.toggle('is-met', met);
                const icon = el.querySelector('i');
                if (icon) {
                    icon.className = met ? 'bi bi-check-circle-fill' : 'bi bi-circle';
                }
            }

            function evaluatePasswordStrength(val) {
                bars.forEach(function (b) {
                    if (b) b.className = 'strength-bar';
                });
                if (strengthLabel) {
                    strengthLabel.className = 'strength-label';
                }

                const hasMinLen = val.length >= 8;
                const hasLowerAndUpper = /[a-z]/.test(val) && /[A-Z]/.test(val);
                const hasNumber = /\d/.test(val);
                const hasSymbol = /[^A-Za-z0-9]/.test(val);
                const hasMix = (hasLowerAndUpper || /[a-zA-Z]/.test(val)) && (hasNumber || hasSymbol);

                updateGuidanceItem(reqMinLength, hasMinLen);
                updateGuidanceItem(reqMix, hasMinLen && hasMix);

                if (!val.length) {
                    if (strengthLabel) strengthLabel.textContent = '—';
                    return;
                }

                let score = 0;
                if (hasMinLen) score++;
                if (hasMix) score++;
                if (val.length >= 10 && hasLowerAndUpper && hasNumber && hasSymbol) score++;

                if (!hasMinLen || score <= 1) {
                    if (bars[0]) bars[0].classList.add('active-weak');
                    if (strengthLabel) {
                        strengthLabel.textContent = 'Weak';
                        strengthLabel.classList.add('is-weak');
                    }
                } else if (score === 2) {
                    if (bars[0]) bars[0].classList.add('active-medium');
                    if (bars[1]) bars[1].classList.add('active-medium');
                    if (strengthLabel) {
                        strengthLabel.textContent = 'Medium';
                        strengthLabel.classList.add('is-medium');
                    }
                } else {
                    bars.forEach(function (b) {
                        if (b) b.classList.add('active-strong');
                    });
                    if (strengthLabel) {
                        strengthLabel.textContent = 'Strong';
                        strengthLabel.classList.add('is-strong');
                    }
                }
            }

            if (newPasswordInput) {
                newPasswordInput.addEventListener('input', function () {
                    evaluatePasswordStrength(newPasswordInput.value);
                });
            }

            // Form Submit Loading & Duplicate Prevention
            const form = document.getElementById('changePasswordForm');
            const submitBtn = document.getElementById('changePasswordBtn');
            const submitText = document.getElementById('changePasswordBtnText');
            let isSubmitting = false;

            function resetSubmitButton() {
                isSubmitting = false;
                if (!submitBtn || !submitText) return;
                submitBtn.disabled = false;
                submitBtn.classList.remove('is-loading', 'is-pressed');
                submitBtn.removeAttribute('aria-busy');
                submitText.textContent = 'Change Password';
            }

            if (form && submitBtn && submitText) {
                form.addEventListener('submit', function (e) {
                    if (isSubmitting) {
                        e.preventDefault();
                        return;
                    }
                    isSubmitting = true;
                    submitBtn.classList.add('is-pressed', 'is-loading');
                    submitBtn.setAttribute('aria-busy', 'true');
                    submitText.textContent = 'Updating Password...';
                    submitBtn.disabled = true;
                });
            }

            window.addEventListener('pageshow', function (event) {
                if (event.persisted) {
                    resetSubmitButton();
                }
            });
        });
    </script>
</body>

</html>
