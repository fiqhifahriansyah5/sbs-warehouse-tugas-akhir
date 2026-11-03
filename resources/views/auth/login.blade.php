<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Login - SBS Warehouse Management System, Sistem Pengendalian Persediaan CV Sari Bumi Sakti">
    <title>Login &mdash; SBS Warehouse</title>
    <script>
        (function() {
            var theme = localStorage.getItem('sbs_theme') || 'dark';
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root, [data-theme="dark"] {
            --primary:       #1d6fa4;
            --primary-dark:  #155a84;
            --primary-light: #2a90d0;
            --accent:        #00c2cb;
            --success:       #22c55e;
            --danger:        #ef4444;
            --warning:       #f59e0b;
            --bg-dark:       #0a0e1a;
            --bg-card:       rgba(255,255,255,0.04);
            --border:        rgba(255,255,255,0.10);
            --text-primary:  #f1f5f9;
            --text-muted:    #94a3b8;
            --shadow-glow:   0 0 60px rgba(29,111,164,0.35);
        }

        [data-theme="light"] {
            --primary:       #1d6fa4;
            --primary-dark:  #155a84;
            --primary-light: #2a90d0;
            --accent:        #0891b2;
            --success:       #16a34a;
            --danger:        #dc2626;
            --warning:       #d97706;
            --bg-dark:       #f8fafc;
            --bg-card:       #ffffff;
            --border:        #e2e8f0;
            --text-primary:  #0f172a;
            --text-muted:    #64748b;
            --shadow-glow:   0 20px 40px rgba(29,111,164,0.08);
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg-dark);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            color: var(--text-primary);
            transition: background-color 0.25s ease, color 0.25s ease;
        }

        /* ─── Animated Background ─── */
        .bg-scene {
            position: fixed; inset: 0; z-index: 0;
            background: radial-gradient(ellipse at 20% 20%, rgba(29,111,164,0.25) 0%, transparent 55%),
                        radial-gradient(ellipse at 80% 80%, rgba(0,194,203,0.20) 0%, transparent 55%),
                        radial-gradient(ellipse at 50% 50%, #0a0e1a 0%, #060914 100%);
        }
        .bg-grid {
            position: fixed; inset: 0; z-index: 0;
            background-image:
                linear-gradient(rgba(255,255,255,0.025) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,0.025) 1px, transparent 1px);
            background-size: 60px 60px;
            mask-image: radial-gradient(ellipse at center, black 30%, transparent 80%);
        }

        /* Floating orbs */
        .orb { position: fixed; border-radius: 50%; filter: blur(80px); animation: floatOrb 12s ease-in-out infinite; z-index: 0; }
        .orb-1 { width: 380px; height: 380px; background: rgba(29,111,164,0.18); top: -10%; left: -8%; animation-delay: 0s; }
        .orb-2 { width: 280px; height: 280px; background: rgba(0,194,203,0.15); bottom: 5%; right: -5%; animation-delay: -4s; }
        .orb-3 { width: 220px; height: 220px; background: rgba(42,144,208,0.12); top: 50%; right: 15%; animation-delay: -8s; }

        @keyframes floatOrb {
            0%, 100% { transform: translate(0, 0) scale(1); }
            33%       { transform: translate(20px, -30px) scale(1.05); }
            66%       { transform: translate(-15px, 20px) scale(0.95); }
        }

        /* ─── Layout ─── */
        .page-wrapper {
            position: relative; z-index: 10;
            display: grid;
            grid-template-columns: 1fr 1fr;
            max-width: 1000px; width: 95%;
            min-height: 580px;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 32px 80px rgba(0,0,0,0.6), var(--shadow-glow);
            border: 1px solid var(--border);
        }

        /* ─── Left Panel (Branding) ─── */
        .panel-left {
            background: linear-gradient(145deg, rgba(29,111,164,0.6) 0%, rgba(0,194,203,0.3) 60%, rgba(10,14,26,0.8) 100%);
            padding: 56px 48px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }
        .panel-left::before {
            content: '';
            position: absolute; inset: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.04'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }

        .brand-logo {
            display: flex; align-items: center; gap: 14px;
        }
        .brand-logo .logo-icon {
            width: 52px; height: 52px;
            background: linear-gradient(135deg, var(--primary-light), var(--accent));
            border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            font-size: 24px; color: white;
            box-shadow: 0 8px 24px rgba(0,194,203,0.4);
        }
        .brand-logo .logo-text .app-name {
            font-size: 20px; font-weight: 800; letter-spacing: -0.3px;
        }
        .brand-logo .logo-text .app-sub {
            font-size: 11px; color: rgba(255,255,255,0.6); text-transform: uppercase; letter-spacing: 1.5px;
        }

        .panel-content { flex: 1; display: flex; flex-direction: column; justify-content: center; padding: 32px 0; }
        .panel-content h1 {
            font-size: 36px; font-weight: 800; line-height: 1.2;
            margin-bottom: 16px;
            background: linear-gradient(135deg, #fff 0%, rgba(255,255,255,0.7) 100%);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;
        }
        .panel-content p {
            font-size: 15px; color: rgba(255,255,255,0.65); line-height: 1.7; max-width: 340px;
        }

        .feature-list { margin-top: 32px; display: flex; flex-direction: column; gap: 14px; }
        .feature-item {
            display: flex; align-items: center; gap: 12px;
            font-size: 13.5px; color: rgba(255,255,255,0.8);
        }
        .feature-item .fi-icon {
            width: 32px; height: 32px; border-radius: 8px;
            background: rgba(255,255,255,0.10);
            display: flex; align-items: center; justify-content: center;
            font-size: 14px; color: var(--accent); flex-shrink: 0;
        }

        .panel-footer { font-size: 12px; color: rgba(255,255,255,0.4); }

        /* ─── Right Panel (Form) ─── */
        .panel-right {
            background: rgba(10, 14, 26, 0.85);
            backdrop-filter: blur(24px);
            padding: 56px 48px;
            display: flex; flex-direction: column; justify-content: center;
        }

        .form-header { margin-bottom: 36px; }
        .form-header h2 { font-size: 26px; font-weight: 700; letter-spacing: -0.3px; }
        .form-header p { font-size: 14px; color: var(--text-muted); margin-top: 6px; }

        /* Alert */
        .alert {
            padding: 12px 16px; border-radius: 10px; margin-bottom: 24px;
            font-size: 13.5px; display: flex; align-items: flex-start; gap: 10px;
            animation: slideDown 0.3s ease;
        }
        .alert-success { background: rgba(34,197,94,0.12); border: 1px solid rgba(34,197,94,0.3); color: #86efac; }
        .alert-error   { background: rgba(239,68,68,0.12);  border: 1px solid rgba(239,68,68,0.3);  color: #fca5a5; }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-8px); } to { opacity: 1; transform: translateY(0); } }

        /* Form Group */
        .form-group { margin-bottom: 22px; position: relative; }
        .form-label {
            display: block; font-size: 13px; font-weight: 600;
            color: var(--text-muted); margin-bottom: 8px; letter-spacing: 0.3px;
        }
        .input-wrapper { position: relative; }
        .input-icon {
            position: absolute; left: 16px; top: 50%; transform: translateY(-50%);
            color: var(--text-muted); font-size: 15px; pointer-events: none;
            transition: color 0.2s;
        }
        .form-control {
            width: 100%; padding: 14px 16px 14px 44px;
            background: rgba(255,255,255,0.05);
            border: 1.5px solid rgba(255,255,255,0.10);
            border-radius: 12px; color: var(--text-primary);
            font-family: 'Inter', sans-serif; font-size: 14.5px;
            transition: all 0.25s;
            outline: none;
        }
        .form-control::placeholder { color: rgba(255,255,255,0.25); }
        .form-control:focus {
            border-color: var(--primary-light);
            background: rgba(29,111,164,0.08);
            box-shadow: 0 0 0 4px rgba(29,111,164,0.15);
        }
        .form-control:focus ~ .input-icon,
        .input-wrapper:focus-within .input-icon { color: var(--primary-light); }
        .form-control.is-invalid { border-color: var(--danger); }
        .form-control.is-invalid:focus { box-shadow: 0 0 0 4px rgba(239,68,68,0.15); }
        .invalid-feedback { font-size: 12px; color: #fca5a5; margin-top: 6px; }

        /* Toggle Password */
        .toggle-password {
            position: absolute; right: 14px; top: 50%; transform: translateY(-50%);
            background: none; border: none; cursor: pointer;
            color: var(--text-muted); font-size: 15px;
            transition: color 0.2s; padding: 4px;
        }
        .toggle-password:hover { color: var(--text-primary); }

        /* Remember & Forgot */
        .form-options {
            display: flex; align-items: center; justify-content: space-between;
            margin-bottom: 28px;
        }
        .custom-check { display: flex; align-items: center; gap: 8px; cursor: pointer; }
        .custom-check input[type="checkbox"] {
            width: 16px; height: 16px; accent-color: var(--primary-light); cursor: pointer;
        }
        .custom-check span { font-size: 13px; color: var(--text-muted); }
        .forgot-link { font-size: 13px; color: var(--primary-light); text-decoration: none; transition: color 0.2s; }
        .forgot-link:hover { color: var(--accent); }

        /* Submit Button */
        .btn-login {
            width: 100%; padding: 15px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            border: none; border-radius: 12px;
            color: white; font-family: 'Inter', sans-serif;
            font-size: 15px; font-weight: 700; letter-spacing: 0.3px;
            cursor: pointer; transition: all 0.3s;
            position: relative; overflow: hidden;
            box-shadow: 0 8px 24px rgba(29,111,164,0.4);
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 32px rgba(29,111,164,0.55);
        }
        .btn-login:active { transform: translateY(0); }
        .btn-login .btn-content { display: flex; align-items: center; justify-content: center; gap: 8px; }
        .btn-login .btn-shine {
            position: absolute; top: 0; left: -100%;
            width: 60%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.15), transparent);
            transition: left 0.5s;
        }
        .btn-login:hover .btn-shine { left: 150%; }

        /* Demo credentials */
        .demo-creds {
            margin-top: 24px; padding: 14px 16px;
            background: rgba(255,255,255,0.03); border: 1px solid var(--border);
            border-radius: 10px;
        }
        .demo-creds h4 { font-size: 11px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 10px; }
        .demo-creds table { width: 100%; border-collapse: collapse; }
        .demo-creds td { font-size: 12px; padding: 3px 0; color: var(--text-muted); }
        .demo-creds td:first-child { color: rgba(255,255,255,0.5); width: 80px; }
        .demo-creds td strong { color: var(--accent); font-weight: 600; cursor: pointer; }
        .demo-creds td strong:hover { text-decoration: underline; }

        /* Responsive */
        @media (max-width: 768px) {
            .page-wrapper { grid-template-columns: 1fr; max-width: 460px; }
            .panel-left { display: none; }
            .panel-right { padding: 48px 36px; }
            .theme-toggle-floating { top: 16px; right: 16px; width: 40px; height: 40px; }
        }

        /* ─── Floating Theme Toggle Button ─── */
        .theme-toggle-floating {
            position: fixed;
            top: 24px;
            right: 28px;
            z-index: 100;
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: rgba(255,255,255,0.08);
            border: 1px solid rgba(255,255,255,0.14);
            color: #38bdf8;
            backdrop-filter: blur(12px);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 4px 16px rgba(0,0,0,0.25);
            transition: all 0.25s ease;
        }
        .theme-toggle-floating:hover {
            transform: scale(1.08);
            background: rgba(255,255,255,0.14);
        }
        .theme-toggle-floating i {
            font-size: 16px;
            transition: transform 0.35s cubic-bezier(0.34, 1.56, 0.64, 1), color 0.25s ease;
        }
        .theme-toggle-floating:hover i {
            transform: rotate(20deg) scale(1.15);
        }
        .theme-toggle-floating:active i {
            transform: rotate(60deg) scale(0.9);
        }

        /* ─── Light Mode Overrides ─── */
        [data-theme="light"] {
            color-scheme: light;
        }
        [data-theme="dark"] {
            color-scheme: dark;
        }

        [data-theme="light"] body {
            background: #f1f5f9;
            color: #0f172a;
        }

        [data-theme="light"] .theme-toggle-floating {
            background: #ffffff;
            border-color: #cbd5e1;
            color: #f59e0b;
            box-shadow: 0 4px 16px rgba(15,23,42,0.08);
        }
        [data-theme="light"] .theme-toggle-floating:hover {
            background: #fef3c7;
            border-color: #f59e0b;
        }

        [data-theme="light"] .bg-scene {
            background: radial-gradient(ellipse at 20% 20%, rgba(29,111,164,0.15) 0%, transparent 60%),
                        radial-gradient(ellipse at 80% 80%, rgba(0,194,203,0.15) 0%, transparent 60%),
                        radial-gradient(ellipse at 50% 50%, #f8fafc 0%, #e2e8f0 100%);
        }

        [data-theme="light"] .bg-grid {
            background-image:
                linear-gradient(rgba(15,23,42,0.04) 1px, transparent 1px),
                linear-gradient(90deg, rgba(15,23,42,0.04) 1px, transparent 1px);
        }

        [data-theme="light"] .orb-1 { background: rgba(29,111,164,0.12); }
        [data-theme="light"] .orb-2 { background: rgba(0,194,203,0.10); }
        [data-theme="light"] .orb-3 { background: rgba(42,144,208,0.08); }

        [data-theme="light"] .page-wrapper {
            background: #ffffff;
            border-color: #e2e8f0;
            box-shadow: 0 25px 60px rgba(15,23,42,0.12), 0 0 40px rgba(29,111,164,0.06);
        }

        [data-theme="light"] .panel-right {
            background: #ffffff;
        }

        [data-theme="light"] .form-header h2 {
            color: #0f172a;
        }
        [data-theme="light"] .form-header p {
            color: #64748b;
        }

        [data-theme="light"] .form-label {
            color: #334155;
        }

        [data-theme="light"] .form-control {
            background: #f8fafc;
            border-color: #cbd5e1;
            color: #0f172a;
        }
        [data-theme="light"] .form-control::placeholder {
            color: #94a3b8;
        }
        [data-theme="light"] .form-control:focus {
            background: #ffffff;
            border-color: var(--primary-light);
            box-shadow: 0 0 0 4px rgba(29,111,164,0.15);
            color: #0f172a;
        }

        [data-theme="light"] .input-icon {
            color: #64748b;
        }

        [data-theme="light"] .toggle-password {
            color: #64748b;
        }
        [data-theme="light"] .toggle-password:hover {
            color: #0f172a;
        }

        [data-theme="light"] .custom-check span {
            color: #475569;
        }

        [data-theme="light"] .alert-success {
            background: #f0fdf4;
            border-color: #bbf7d0;
            color: #15803d;
        }
        [data-theme="light"] .alert-error {
            background: #fef2f2;
            border-color: #fecaca;
            color: #b91c1c;
        }
        [data-theme="light"] .invalid-feedback {
            color: #dc2626;
        }

        [data-theme="light"] .demo-creds {
            background: #f8fafc;
            border-color: #e2e8f0;
        }
        [data-theme="light"] .demo-creds h4 {
            color: #64748b;
        }
        [data-theme="light"] .demo-creds td {
            color: #475569;
        }
        [data-theme="light"] .demo-creds td:first-child {
            color: #64748b;
        }
        [data-theme="light"] .demo-creds td strong {
            color: #0284c7;
        }
    </style>
</head>
<body>
<!-- Floating Theme Toggle (Dark / Light) -->
<button type="button" class="theme-toggle-floating" id="themeToggleBtn" aria-label="Ganti Tema (Dark / Light)" title="Ganti Tema (Dark / Light)">
    <i class="fas fa-moon" id="themeToggleIcon"></i>
</button>

<div class="bg-scene"></div>
<div class="bg-grid"></div>
<div class="orb orb-1"></div>
<div class="orb orb-2"></div>
<div class="orb orb-3"></div>

<div class="page-wrapper">
    <!-- Left Branding Panel -->
    <div class="panel-left">
        <div class="brand-logo">
            <div class="logo-icon"><i class="fas fa-boxes-stacked"></i></div>
            <div class="logo-text">
                <div class="app-name">SBS Warehouse</div>
                <div class="app-sub">Management System</div>
            </div>
        </div>

        <div class="panel-content">
            <h1>Sistem Pengendalian Persediaan Cerdas</h1>
            <p>Platform berbasis web untuk mengelola persediaan minyak herbal CV Sari Bumi Sakti secara efisien dan akurat.</p>
            <div class="feature-list">
                <div class="feature-item">
                    <div class="fi-icon"><i class="fas fa-chart-line"></i></div>
                    <span>Peramalan dengan Single Exponential Smoothing</span>
                </div>
                <div class="feature-item">
                    <div class="fi-icon"><i class="fas fa-shield-halved"></i></div>
                    <span>Safety Stock & Reorder Point otomatis</span>
                </div>
                <div class="feature-item">
                    <div class="fi-icon"><i class="fas fa-bell"></i></div>
                    <span>Notifikasi stok kritis real-time</span>
                </div>
                <div class="feature-item">
                    <div class="fi-icon"><i class="fas fa-file-pdf"></i></div>
                    <span>Laporan PDF & ekspor Excel</span>
                </div>
            </div>
        </div>

        <div class="panel-footer">
            &copy; {{ date('Y') }} CV Sari Bumi Sakti &mdash; Palmerah, Jakarta Barat
        </div>
    </div>

    <!-- Right Form Panel -->
    <div class="panel-right">
        <div class="form-header">
            <h2>Selamat Datang 👋</h2>
            <p>Silakan masuk untuk mengakses sistem pergudangan</p>
        </div>

        {{-- Flash Messages --}}
        @if(session('success'))
            <div class="alert alert-success">
                <i class="fas fa-circle-check"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-error">
                <i class="fas fa-circle-xmark"></i>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <form id="loginForm" action="{{ route('login.post') }}" method="POST" novalidate>
            @csrf

            {{-- Username --}}
            <div class="form-group">
                <label class="form-label" for="username">Username atau Email</label>
                <div class="input-wrapper">
                    <i class="fas fa-user input-icon"></i>
                    <input
                        id="username"
                        type="text"
                        name="username"
                        class="form-control @error('username') is-invalid @enderror"
                        placeholder="Masukkan username atau email"
                        value="{{ old('username') }}"
                        autocomplete="username"
                        autofocus
                    >
                </div>
                @error('username')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Password --}}
            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <div class="input-wrapper">
                    <i class="fas fa-lock input-icon"></i>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        class="form-control @error('password') is-invalid @enderror"
                        placeholder="Masukkan password"
                        autocomplete="current-password"
                    >
                    <button type="button" class="toggle-password" id="togglePassword" title="Tampilkan/Sembunyikan password">
                        <i class="fas fa-eye" id="toggleIcon"></i>
                    </button>
                </div>
                @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Options --}}
            <div class="form-options">
                <label class="custom-check">
                    <input type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                    <span>Ingat saya</span>
                </label>
            </div>

            {{-- Submit --}}
            <button type="submit" class="btn-login" id="btnLogin">
                <div class="btn-shine"></div>
                <div class="btn-content">
                    <i class="fas fa-right-to-bracket"></i>
                    <span>Masuk ke Sistem</span>
                </div>
            </button>
        </form>

        {{-- Demo Credentials --}}
        <div class="demo-creds">
            <h4><i class="fas fa-key" style="margin-right:6px;color:var(--accent)"></i>Akun Demo</h4>
            <table>
                <tr>
                    <td>Admin</td>
                    <td>: <strong onclick="fillCredentials('admin', 'admin123')">admin</strong> / <strong onclick="fillCredentials('admin', 'admin123')">admin123</strong></td>
                </tr>
                <tr>
                    <td>Petugas</td>
                    <td>: <strong onclick="fillCredentials('budi.santoso', 'petugas123')">budi.santoso</strong> / <strong onclick="fillCredentials('budi.santoso', 'petugas123')">petugas123</strong></td>
                </tr>
            </table>
        </div>
    </div>
</div>

<script>
    // Theme Switcher (Dark Mode / Light Mode)
    (function () {
        const THEME_KEY = 'sbs_theme';
        const toggleBtn = document.getElementById('themeToggleBtn');
        const toggleIcon = document.getElementById('themeToggleIcon');

        function updateToggleIcon(theme) {
            if (!toggleIcon || !toggleBtn) return;
            if (theme === 'light') {
                toggleIcon.className = 'fas fa-sun';
                toggleIcon.style.color = '#f59e0b';
                toggleBtn.setAttribute('title', 'Beralih ke Dark Mode');
                toggleBtn.setAttribute('aria-label', 'Beralih ke Dark Mode');
            } else {
                toggleIcon.className = 'fas fa-moon';
                toggleIcon.style.color = '#38bdf8';
                toggleBtn.setAttribute('title', 'Beralih ke Light Mode');
                toggleBtn.setAttribute('aria-label', 'Beralih ke Light Mode');
            }
        }

        function applyTheme(theme) {
            document.documentElement.setAttribute('data-theme', theme);
            localStorage.setItem(THEME_KEY, theme);
            updateToggleIcon(theme);
        }

        const currentTheme = document.documentElement.getAttribute('data-theme') || localStorage.getItem(THEME_KEY) || 'dark';
        updateToggleIcon(currentTheme);

        if (toggleBtn) {
            toggleBtn.addEventListener('click', function () {
                const active = document.documentElement.getAttribute('data-theme') || 'dark';
                applyTheme(active === 'dark' ? 'light' : 'dark');
            });
        }
    })();

    // Toggle password visibility
    const toggleBtn  = document.getElementById('togglePassword');
    const toggleIcon = document.getElementById('toggleIcon');
    const pwdField   = document.getElementById('password');

    toggleBtn.addEventListener('click', () => {
        const isPass = pwdField.type === 'password';
        pwdField.type = isPass ? 'text' : 'password';
        toggleIcon.className = isPass ? 'fas fa-eye-slash' : 'fas fa-eye';
    });

    // Fill demo credentials on click
    function fillCredentials(username, password) {
        document.getElementById('username').value = username;
        document.getElementById('password').value = password;
        document.getElementById('username').focus();
    }

    // Loading state on submit
    document.getElementById('loginForm').addEventListener('submit', function() {
        const btn  = document.getElementById('btnLogin');
        const span = btn.querySelector('.btn-content span');
        const icon = btn.querySelector('.btn-content i');
        btn.disabled = true;
        icon.className = 'fas fa-spinner fa-spin';
        span.textContent = 'Memproses...';
    });
</script>
</body>
</html>
