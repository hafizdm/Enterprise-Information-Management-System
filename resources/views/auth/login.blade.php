<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">

    <title>Login | EIMS</title>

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

        .login-page {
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

        /* Soft upper-left atmospheric readability veil while preserving workers, cranes, and sunset */
        .login-page::before {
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

        /* A. Top-left diagonal blue ribbon/triangle */
        .decor-top-left {
            position: absolute;
            top: 0;
            left: 0;
            width: 56px;
            height: 155px;
            z-index: 2;
            pointer-events: none;
        }

        /* B. Bottom-right diagonal blue ribbon/shape behind the login card */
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

        .login-container {
            position: relative;
            z-index: 3;
            width: 100%;
            max-width: 1380px;
            margin: 0 auto;
            padding: 36px 56px;
            min-height: 100vh;
            display: grid;
            grid-template-columns: minmax(0, 1fr) 510px;
            align-items: center;
            gap: 48px;
        }

        /* Left Column */
        .login-left {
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
            max-width: 540px;
        }

        .eims-pill-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 6px 20px;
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
            max-width: 470px;
        }

        /* Right Floating Login Card */
        .login-right {
            display: flex;
            justify-content: flex-end;
            align-items: center;
        }

        .login-card {
            position: relative;
            width: 100%;
            max-width: 510px;
            background: #FFFFFF;
            border-radius: 22px;
            border: 1px solid rgba(226, 232, 240, 0.85);
            box-shadow:
                0 24px 60px -12px rgba(23, 43, 77, 0.16),
                0 8px 24px -6px rgba(37, 99, 235, 0.08);
            padding: 46px 46px 44px;
            overflow: hidden;
        }

        /* C. Curved decorative blue wave on login card top-right */
        .card-wave-decor {
            position: absolute;
            top: 0;
            right: 0;
            width: 245px;
            height: 220px;
            z-index: 0;
            pointer-events: none;
        }

        .login-card-inner {
            position: relative;
            z-index: 1;
        }

        .card-brand-row {
            display: flex;
            align-items: center;
            justify-content: flex-start;
            gap: 14px;
            margin-bottom: 34px;
        }

        .card-brand-icon {
            width: 54px;
            height: 54px;
            flex-shrink: 0;
        }

        .card-brand-title {
            font-size: 32px;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: #0F172A;
            line-height: 1.05;
        }

        .card-brand-sub {
            font-size: 13.5px;
            font-weight: 500;
            color: #334155;
            line-height: 1.3;
            margin-top: 2px;
        }

        .welcome-title {
            font-size: 24px;
            font-weight: 700;
            color: #0F172A;
            margin: 0 0 4px 0;
            letter-spacing: -0.015em;
        }

        .welcome-subtitle {
            font-size: 14px;
            color: var(--eims-text-secondary);
            margin: 0 0 24px 0;
        }

        .login-alert {
            font-size: 13.5px;
            border-radius: 10px;
            padding: 10px 14px;
            margin-bottom: 18px;
        }

        /* Input Fields */
        .input-group-eims {
            position: relative;
            margin-bottom: 16px;
        }

        .input-icon-left {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #64748B;
            font-size: 17px;
            pointer-events: none;
            z-index: 2;
        }

        .eims-input {
            width: 100%;
            height: 48px;
            padding: 10px 14px 10px 44px;
            font-size: 14.5px;
            font-weight: 400;
            color: #0F172A;
            background-color: #FFFFFF;
            border: 1px solid var(--eims-border);
            border-radius: 10px;
            outline: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .eims-input-password {
            padding-right: 46px;
        }

        .eims-input::placeholder {
            color: #64748B;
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
            right: 10px;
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

        .remember-row {
            display: flex;
            align-items: center;
            margin: 6px 0 24px 0;
        }

        .remember-row .form-check-input {
            width: 17px;
            height: 17px;
            margin-top: 0;
            margin-right: 9px;
            border: 1.5px solid #94A3B8;
            border-radius: 4px;
            cursor: pointer;
        }

        .remember-row .form-check-input:checked {
            background-color: var(--eims-primary);
            border-color: var(--eims-primary);
        }

        .remember-row .form-check-label {
            font-size: 13.5px;
            font-weight: 500;
            color: #334155;
            cursor: pointer;
            user-select: none;
        }

        .btn-signin {
            position: relative;
            overflow: hidden;
            width: 100%;
            height: 48px;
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
            from {
                transform: translateY(0);
            }
            to {
                transform: translateY(-2px);
            }
        }

        @keyframes button-shine {
            0% {
                left: -120%;
                opacity: 0;
            }
            20% {
                opacity: 1;
            }
            100% {
                left: 145%;
                opacity: 0;
            }
        }

        @keyframes button-press {
            0% {
                transform: scale(1);
            }
            50% {
                transform: scale(0.98);
            }
            100% {
                transform: scale(1);
            }
        }

        @keyframes loading-spinner {
            to {
                transform: rotate(360deg);
            }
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

        /* Laptop / Medium Desktop */
        @media (max-width: 1199.98px) {
            .login-container {
                padding: 32px 36px;
                grid-template-columns: minmax(0, 1fr) 460px;
                gap: 32px;
            }

            .login-card {
                padding: 38px 36px 36px;
            }
        }

        /* Tablet */
        @media (max-width: 991.98px) {
            .decor-top-left {
                width: 28px;
                height: 82px;
            }

            .login-page {
                background-position: center bottom;
            }

            .login-container {
                grid-template-columns: 1fr;
                padding: 28px 24px 36px;
                gap: 24px;
                align-items: start;
            }

            .login-left {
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

            .login-right {
                justify-content: center;
            }

            .login-card {
                max-width: 480px;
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

            .login-container {
                padding: 20px 16px 28px;
                gap: 18px;
            }

            .company-header {
                gap: 12px;
                margin-bottom: 18px;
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

            .login-card {
                padding: 30px 22px 28px;
                border-radius: 18px;
            }

            .card-brand-row {
                margin-bottom: 24px;
            }

            .card-brand-icon {
                width: 44px;
                height: 44px;
            }

            .card-brand-title {
                font-size: 26px;
            }

            .welcome-title {
                font-size: 21px;
            }
        }
    </style>
</head>

<body>
    <main class="login-page">
        <!-- A. Top-left diagonal blue ribbon/triangle -->
        <svg class="decor-top-left" viewBox="0 0 56 155" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <polygon points="0,0 56,0 0,155" fill="#2563EB" />
            <polygon points="0,0 32,0 0,92" fill="#3B82F6" opacity="0.55" />
        </svg>

        <!-- B. Bottom-right diagonal blue ribbon/shape -->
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

        <div class="login-container">
            <!-- LEFT CONTENT -->
            <section class="login-left" aria-label="Company and System Overview">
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
                    <div class="eims-pill-badge">EIMS</div>
                    <h1 class="hero-heading">
                        Enterprise<br>
                        Information<br>
                        Management System
                    </h1>
                    <p class="hero-description">
                        Integrated solution for project, procurement,<br>
                        finance, and operational management.
                    </p>
                </div>
            </section>

            <!-- RIGHT LOGIN CARD -->
            <section class="login-right" aria-label="Sign In Form">
                <div class="login-card">
                    <!-- C. Login card top-right curved blue wave -->
                    <svg class="card-wave-decor" viewBox="0 0 245 220" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M52,0 C95,62 155,78 245,148 L245,0 Z" fill="#DBEAFE" opacity="0.72" />
                        <path d="M128,0 C158,52 198,84 245,112 L245,0 Z" fill="#EFF6FF" opacity="0.92" />
                        <path d="M74,0 C112,56 168,74 245,132" stroke="#93C5FD" stroke-width="18" stroke-linecap="round" opacity="0.32" />
                    </svg>

                    <div class="login-card-inner">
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

                        <h2 class="welcome-title">Welcome Back</h2>
                        <p class="welcome-subtitle">Sign in to access EIMS</p>

                        @if ($errors->any())
                            <div class="alert alert-danger login-alert" role="alert">
                                {{ $errors->first() }}
                            </div>
                        @endif

                        <form id="loginForm" method="POST" action="{{ route('login.submit') }}" novalidate>
                            @csrf

                            <div class="input-group-eims">
                                <i class="bi bi-person input-icon-left" aria-hidden="true"></i>
                                <label for="username" class="visually-hidden">Username or Email</label>
                                <input
                                    type="text"
                                    class="eims-input @error('username') is-invalid @enderror"
                                    id="username"
                                    name="username"
                                    value="{{ old('username') }}"
                                    placeholder="Username or Email"
                                    autocomplete="username"
                                    required
                                    autofocus
                                >
                                @error('username')
                                    <div class="invalid-feedback d-block mt-1">
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>

                            <div class="input-group-eims">
                                <i class="bi bi-lock input-icon-left" aria-hidden="true"></i>
                                <label for="password" class="visually-hidden">Password</label>
                                <input
                                    type="password"
                                    class="eims-input eims-input-password @error('password') is-invalid @enderror"
                                    id="password"
                                    name="password"
                                    placeholder="Password"
                                    autocomplete="current-password"
                                    required
                                >
                                <button
                                    type="button"
                                    id="togglePasswordBtn"
                                    class="password-toggle-btn"
                                    aria-label="Show password"
                                    aria-pressed="false"
                                >
                                    <i id="togglePasswordIcon" class="bi bi-eye-slash" aria-hidden="true"></i>
                                </button>
                                @error('password')
                                    <div class="invalid-feedback d-block mt-1">
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>

                            <div class="form-check remember-row">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    name="remember"
                                    value="1"
                                    id="remember"
                                    {{ old('remember') ? 'checked' : '' }}
                                >
                                <label class="form-check-label" for="remember">
                                    Remember me
                                </label>
                            </div>

                            <button type="submit" id="signInBtn" class="btn-signin">
                                <span class="btn-signin-content">
                                    <span class="btn-signin-spinner" aria-hidden="true"></span>
                                    <i class="bi bi-box-arrow-in-right btn-signin-icon" aria-hidden="true"></i>
                                    <span id="signInBtnText">Sign In</span>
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
            const passwordInput = document.getElementById('password');
            const toggleBtn = document.getElementById('togglePasswordBtn');
            const toggleIcon = document.getElementById('togglePasswordIcon');
            const loginForm = document.getElementById('loginForm');
            const signInBtn = document.getElementById('signInBtn');
            const signInBtnText = document.getElementById('signInBtnText');
            let isSubmitting = false;

            if (passwordInput && toggleBtn && toggleIcon) {
                toggleBtn.addEventListener('click', function () {
                    const isHidden = passwordInput.getAttribute('type') === 'password';
                    passwordInput.setAttribute('type', isHidden ? 'text' : 'password');
                    toggleIcon.className = isHidden ? 'bi bi-eye' : 'bi bi-eye-slash';
                    toggleBtn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
                    toggleBtn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
                });
            }

            function resetSignInButton() {
                isSubmitting = false;
                if (!signInBtn || !signInBtnText) return;
                signInBtn.disabled = false;
                signInBtn.classList.remove('is-loading', 'is-pressed');
                signInBtn.removeAttribute('aria-busy');
                signInBtnText.textContent = 'Sign In';
            }

            if (loginForm && signInBtn && signInBtnText) {
                loginForm.addEventListener('submit', function (e) {
                    if (isSubmitting) {
                        e.preventDefault();
                        return;
                    }

                    isSubmitting = true;
                    signInBtn.classList.add('is-pressed', 'is-loading');
                    signInBtn.setAttribute('aria-busy', 'true');
                    signInBtnText.textContent = 'Signing In...';
                    signInBtn.disabled = true;
                });
            }

            window.addEventListener('pageshow', function (event) {
                if (event.persisted) {
                    resetSignInButton();
                }
            });
        });
    </script>
</body>

</html>
