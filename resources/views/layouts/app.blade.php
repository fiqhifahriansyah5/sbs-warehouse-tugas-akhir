<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') &mdash; SBS Warehouse</title>
    <script>
        (function() {
            var theme = localStorage.getItem('sbs_theme') || 'dark';
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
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
            --info:          #3b82f6;
            --bg:            #0d111f;
            --bg-sidebar:    #080c18;
            --bg-card:       rgba(255,255,255,0.04);
            --bg-card-hover: rgba(255,255,255,0.07);
            --border:        rgba(255,255,255,0.08);
            --text-primary:  #f1f5f9;
            --text-muted:    #64748b;
            --text-light:    #94a3b8;
            --input-bg:      rgba(13,17,31,0.7);
            --input-border:  rgba(255,255,255,0.08);
            --header-bg:     rgba(13,17,31,0.85);
            --dropdown-bg:   #131b2e;
            --sidebar-w:     260px;
            --header-h:      64px;
        }

        [data-theme="light"] {
            --primary:       #1d6fa4;
            --primary-dark:  #155a84;
            --primary-light: #2a90d0;
            --accent:        #0891b2;
            --success:       #16a34a;
            --danger:        #dc2626;
            --warning:       #d97706;
            --info:          #2563eb;
            --bg:            #f8fafc;
            --bg-sidebar:    #ffffff;
            --bg-card:       #ffffff;
            --bg-card-hover: #f1f5f9;
            --border:        #e2e8f0;
            --text-primary:  #0f172a;
            --text-muted:    #64748b;
            --text-light:    #334155;
            --input-bg:      #ffffff;
            --input-border:  #cbd5e1;
            --header-bg:     rgba(255,255,255,0.92);
            --dropdown-bg:   #ffffff;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg);
            color: var(--text-primary);
            display: flex;
            min-height: 100vh;
            transition: background-color 0.25s ease, color 0.25s ease;
        }

        /* ─── SIDEBAR ─── */
        .sidebar {
            width: var(--sidebar-w); min-height: 100vh;
            background: var(--bg-sidebar);
            border-right: 1px solid var(--border);
            display: flex; flex-direction: column;
            position: fixed; left: 0; top: 0; bottom: 0; z-index: 100;
            transition: transform 0.3s ease;
        }

        .sidebar-brand {
            padding: 20px 24px;
            border-bottom: 1px solid var(--border);
            display: flex; align-items: center; gap: 12px;
        }
        .sidebar-brand .brand-icon {
            width: 40px; height: 40px; border-radius: 10px;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            display: flex; align-items: center; justify-content: center;
            font-size: 18px; color: white;
            box-shadow: 0 4px 16px rgba(0,194,203,0.3);
        }
        .sidebar-brand .brand-name { font-size: 16px; font-weight: 800; letter-spacing: -0.3px; }
        .sidebar-brand .brand-sub  { font-size: 10px; color: var(--text-muted); letter-spacing: 1px; text-transform: uppercase; }

        .sidebar-nav { flex: 1; padding: 16px 12px; overflow-y: auto; }

        .nav-section-label {
            font-size: 10px; font-weight: 700; color: var(--text-muted);
            text-transform: uppercase; letter-spacing: 1.5px;
            padding: 16px 12px 8px;
        }

        .nav-item {
            display: flex; align-items: center; gap: 12px;
            padding: 11px 14px; border-radius: 10px;
            text-decoration: none; color: var(--text-light);
            font-size: 13.5px; font-weight: 500;
            transition: all 0.2s; position: relative; margin-bottom: 2px;
        }
        .nav-item:hover { background: var(--bg-card); color: var(--text-primary); }
        .nav-item.active {
            background: linear-gradient(135deg, rgba(29,111,164,0.25), rgba(0,194,203,0.1));
            color: var(--text-primary);
            border: 1px solid rgba(29,111,164,0.25);
        }
        .nav-item.active::before {
            content: ''; position: absolute; left: 0; top: 25%; bottom: 25%;
            width: 3px; border-radius: 0 4px 4px 0;
            background: linear-gradient(to bottom, var(--primary-light), var(--accent));
        }
        .nav-item .nav-icon { width: 20px; text-align: center; font-size: 14px; opacity: 0.8; }
        .nav-item.active .nav-icon { opacity: 1; color: var(--accent); }
        .nav-badge {
            margin-left: auto; min-width: 20px; height: 20px;
            background: var(--danger); border-radius: 10px;
            font-size: 10px; font-weight: 700; color: white;
            display: flex; align-items: center; justify-content: center; padding: 0 6px;
        }

        .sidebar-footer {
            padding: 16px 12px; border-top: 1px solid var(--border);
        }
        .user-card {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 12px; border-radius: 10px;
            background: var(--bg-card);
        }
        .user-avatar {
            width: 36px; height: 36px; border-radius: 10px;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            display: flex; align-items: center; justify-content: center;
            font-size: 14px; font-weight: 700; color: white; flex-shrink: 0;
        }
        .user-info .user-name { font-size: 13px; font-weight: 600; }
        .user-info .user-role {
            font-size: 11px; color: var(--text-muted); text-transform: capitalize;
            margin-top: 1px;
        }
        .logout-btn {
            margin-left: auto; background: none; border: none;
            color: var(--text-muted); cursor: pointer; padding: 4px 6px;
            border-radius: 6px; transition: all 0.2s; font-size: 14px;
        }
        .logout-btn:hover { color: var(--danger); background: rgba(239,68,68,0.1); }

        /* ─── MAIN CONTENT ─── */
        .main { margin-left: var(--sidebar-w); flex: 1; display: flex; flex-direction: column; min-height: 100vh; }

        /* ─── HEADER ─── */
        .header {
            height: var(--header-h); position: sticky; top: 0; z-index: 50;
            background: var(--header-bg); backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--border);
            display: flex; align-items: center; justify-content: space-between;
            padding: 0 28px;
        }
        .header-left h2 { font-size: 18px; font-weight: 700; }
        .header-left .breadcrumb { font-size: 12px; color: var(--text-muted); margin-top: 2px; }
        .header-right { display: flex; align-items: center; gap: 12px; }

        .header-btn {
            width: 38px; height: 38px; border-radius: 10px;
            background: var(--bg-card); border: 1px solid var(--border);
            display: flex; align-items: center; justify-content: center;
            color: var(--text-light); cursor: pointer; transition: all 0.2s;
            text-decoration: none; position: relative; font-size: 15px;
        }
        .header-btn:hover { background: var(--bg-card-hover); color: var(--text-primary); border-color: rgba(255,255,255,0.15); }
        .header-btn .badge-dot {
            position: absolute; top: 6px; right: 6px;
            width: 8px; height: 8px; border-radius: 50%; background: var(--danger);
            border: 2px solid var(--bg);
        }

        /* ─── NOTIFICATION DROPDOWN ─── */
        .notif-dropdown-wrapper { position: relative; }
        .notif-badge-count {
            position: absolute; top: -5px; right: -5px;
            background: #ef4444; color: #fff;
            font-size: 10px; font-weight: 800;
            border-radius: 10px; padding: 1px 5px;
            min-width: 17px; height: 17px;
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 2px 6px rgba(239,68,68,0.5);
            border: 2px solid var(--bg);
        }
        .notif-dropdown-menu {
            display: none; position: absolute; top: calc(100% + 10px); right: 0;
            width: 380px; max-width: 90vw; background: var(--dropdown-bg);
            border: 1px solid var(--border); border-radius: 14px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.5), 0 0 0 1px rgba(255,255,255,0.05); z-index: 1000;
            overflow: hidden;
        }
        .notif-dropdown-menu.show {
            display: block; animation: notifFadeIn 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        }
        @keyframes notifFadeIn {
            from { opacity: 0; transform: translateY(-8px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .notif-dropdown-header {
            padding: 12px 16px; border-bottom: 1px solid var(--border);
            display: flex; align-items: center; justify-content: space-between;
            background: rgba(255,255,255,0.02);
        }
        .notif-mark-all-btn {
            background: none; border: none; color: var(--accent);
            font-size: 11.5px; font-weight: 600; cursor: pointer;
            display: flex; align-items: center; gap: 4px; padding: 4px 8px; border-radius: 6px;
        }
        .notif-mark-all-btn:hover { background: rgba(0,194,203,0.1); }
        .notif-dropdown-body { max-height: 380px; overflow-y: auto; }
        .notif-item {
            display: flex; gap: 12px; padding: 12px 16px;
            border-bottom: 1px solid var(--border); transition: background 0.15s;
        }
        .notif-item.unread { background: rgba(29,111,164,0.08); }
        .notif-item:hover { background: var(--bg-card-hover); }
        .notif-icon {
            width: 34px; height: 34px; border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0; font-size: 14px;
        }
        .notif-icon.notif-stok_habis { background: rgba(239,68,68,0.25); color: #f87171; }
        .notif-icon.notif-stok_kritis { background: rgba(239,68,68,0.15); color: #fca5a5; }
        .notif-icon.notif-stok_warning { background: rgba(245,158,11,0.15); color: #fde68a; }
        .notif-icon.notif-stok_aman { background: rgba(34,197,94,0.15); color: #86efac; }
        .notif-content { flex: 1; min-width: 0; }
        .notif-title-row {
            display: flex; justify-content: space-between; align-items: baseline;
            gap: 8px; margin-bottom: 3px;
        }
        .notif-title { font-size: 13px; font-weight: 700; color: var(--text-primary); }
        .notif-time { font-size: 10.5px; color: var(--text-muted); white-space: nowrap; }
        .notif-desc { font-size: 12px; color: var(--text-light); line-height: 1.4; margin-bottom: 6px; word-break: break-word; }
        .notif-actions { display: flex; align-items: center; gap: 8px; }
        .notif-link-btn {
            font-size: 11px; padding: 3px 8px; border-radius: 6px;
            background: rgba(255,255,255,0.06); border: 1px solid var(--border);
            color: var(--text-light); text-decoration: none; cursor: pointer;
            display: inline-flex; align-items: center; gap: 4px;
        }
        .notif-link-btn:hover { background: rgba(255,255,255,0.12); color: var(--text-primary); }
        .notif-empty-state { padding: 32px 16px; text-align: center; color: var(--text-muted); }
        .notif-empty-icon { font-size: 32px; margin-bottom: 8px; opacity: 0.5; }
        .notif-empty-title { font-size: 14px; font-weight: 700; color: var(--text-primary); margin-bottom: 4px; }
        .notif-empty-desc { font-size: 12px; max-width: 260px; margin: 0 auto; }
        .notif-dropdown-footer {
            padding: 10px 16px; text-align: center;
            border-top: 1px solid var(--border); background: rgba(255,255,255,0.02);
        }
        .notif-view-all {
            font-size: 12px; color: var(--primary-light); text-decoration: none;
            font-weight: 600; display: inline-flex; align-items: center; gap: 6px;
        }
        .notif-view-all:hover { color: var(--accent); }

        /* ─── PAGE CONTENT ─── */
        .content { padding: 28px; flex: 1; }

        /* ─── STAT CARDS ─── */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-bottom: 28px; }

        .stat-card {
            background: var(--bg-card); border: 1px solid var(--border);
            border-radius: 16px; padding: 22px 24px;
            transition: all 0.3s; position: relative; overflow: hidden;
        }
        .stat-card:hover { background: var(--bg-card-hover); transform: translateY(-2px); box-shadow: 0 8px 24px rgba(0,0,0,0.3); }
        .stat-card::after {
            content: ''; position: absolute; top: 0; left: 0; right: 0; height: 2px;
            background: var(--card-color, var(--primary-light));
        }
        .stat-card .card-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; }
        .stat-card .card-icon {
            width: 44px; height: 44px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 18px;
        }
        .stat-card .card-label { font-size: 12px; color: var(--text-muted); font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
        .stat-card .card-value { font-size: 30px; font-weight: 800; letter-spacing: -0.5px; line-height: 1; margin-bottom: 6px; }
        .stat-card .card-sub { font-size: 12px; color: var(--text-muted); }
        .stat-card .card-sub span { color: var(--success); font-weight: 600; }

        /* Card color variants */
        .stat-primary { --card-color: var(--primary-light); }
        .stat-primary .card-icon { background: rgba(29,111,164,0.15); color: var(--primary-light); }
        .stat-success { --card-color: var(--success); }
        .stat-success .card-icon { background: rgba(34,197,94,0.15); color: var(--success); }
        .stat-warning { --card-color: var(--warning); }
        .stat-warning .card-icon { background: rgba(245,158,11,0.15); color: var(--warning); }
        .stat-danger  { --card-color: var(--danger); }
        .stat-danger  .card-icon { background: rgba(239,68,68,0.15); color: var(--danger); }
        .stat-info    { --card-color: var(--info); }
        .stat-info    .card-icon { background: rgba(59,130,246,0.15); color: var(--info); }
        .stat-accent  { --card-color: var(--accent); }
        .stat-accent  .card-icon { background: rgba(0,194,203,0.15); color: var(--accent); }

        /* ─── SECTION GRID ─── */
        .section-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 28px; }

        /* ─── CARD ─── */
        .card {
            background: var(--bg-card); border: 1px solid var(--border);
            border-radius: 16px; overflow: hidden;
        }
        .card-title-bar {
            padding: 18px 24px; border-bottom: 1px solid var(--border);
            display: flex; align-items: center; justify-content: space-between;
        }
        .card-title-bar h3 { font-size: 14px; font-weight: 700; }
        .card-title-bar .see-all { font-size: 12px; color: var(--primary-light); text-decoration: none; }
        .card-title-bar .see-all:hover { color: var(--accent); }
        .card-body { padding: 20px 24px; }

        /* ─── TABLE ─── */
        .table-responsive { overflow-x: auto; }
        .tbl { width: 100%; border-collapse: collapse; }
        .tbl th { font-size: 11px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; padding: 10px 14px; text-align: left; }
        .tbl td { padding: 12px 14px; font-size: 13px; border-top: 1px solid var(--border); }
        .tbl tr:hover td { background: var(--bg-card-hover); }

        /* Badge */
        .badge {
            display: inline-flex; align-items: center; gap: 4px;
            padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 700;
        }
        .badge-success { background: rgba(34,197,94,0.15);  color: #86efac; }
        .badge-warning { background: rgba(245,158,11,0.15); color: #fde68a; }
        .badge-danger  { background: rgba(239,68,68,0.15);  color: #fca5a5; }
        .badge-info    { background: rgba(59,130,246,0.15); color: #93c5fd; }
        .badge-primary { background: rgba(29,111,164,0.15); color: #93c5fd; }

        /* ─── CHART container ─── */
        .chart-wrapper { position: relative; height: 220px; }

        /* ─── BUTTONS ─── */
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            padding: 9px 18px; border-radius: 10px; font-size: 13.5px; font-weight: 600;
            cursor: pointer; text-decoration: none; border: 1px solid transparent; transition: all 0.2s;
            font-family: inherit; line-height: 1.4;
        }
        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: #fff; box-shadow: 0 4px 14px rgba(29,111,164,0.35);
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, var(--primary-light), var(--accent));
            transform: translateY(-1px); box-shadow: 0 6px 18px rgba(0,194,203,0.3); color: #fff;
        }
        .btn-secondary {
            background: var(--bg-card); border-color: var(--border); color: var(--text-light);
        }
        .btn-secondary:hover { background: var(--bg-card-hover); color: var(--text-primary); border-color: rgba(255,255,255,0.2); }
        .btn-success { background: rgba(34,197,94,0.2); border-color: rgba(34,197,94,0.4); color: #86efac; }
        .btn-success:hover { background: rgba(34,197,94,0.3); color: #fff; }
        .btn-danger { background: rgba(239,68,68,0.2); border-color: rgba(239,68,68,0.4); color: #fca5a5; }
        .btn-danger:hover { background: rgba(239,68,68,0.3); color: #fff; }
        .btn-sm { padding: 6px 12px; font-size: 12px; border-radius: 8px; }
        .btn-icon { width: 34px; height: 34px; padding: 0; border-radius: 8px; }

        /* ─── FORMS ─── */
        .form-group { margin-bottom: 18px; }
        .form-group label {
            display: block; font-size: 12.5px; font-weight: 600; color: var(--text-light);
            margin-bottom: 7px;
        }
        .form-control {
            width: 100%; padding: 10px 14px; border-radius: 10px;
            background: var(--input-bg); border: 1px solid var(--input-border);
            color: var(--text-primary); font-size: 13.5px; font-family: inherit;
            outline: none; transition: border-color 0.2s, box-shadow 0.2s;
        }
        .form-control:focus {
            border-color: var(--primary-light); box-shadow: 0 0 0 3px rgba(42,144,208,0.2);
        }
        .form-control::placeholder { color: #475569; }
        select.form-control { cursor: pointer; }
        select.form-control option { background: var(--dropdown-bg); color: var(--text-primary); }

        /* ─── PAGINATION ─── */
        .pagination-bar {
            display: flex; align-items: center; justify-content: space-between;
            padding: 16px 24px; border-top: 1px solid var(--border); font-size: 13px; color: var(--text-muted);
        }

        /* ─── Responsive ─── */
        @media (max-width: 1024px) { .section-grid { grid-template-columns: 1fr; } }
        @media (max-width: 768px)  {
            .sidebar { transform: translateX(-100%); }
            .main { margin-left: 0; }
        }

        /* ─── Scrollbar ─── */
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.1); border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: rgba(255,255,255,0.2); }

        /* ─── THEME TOGGLE BUTTON ─── */
        .theme-toggle-btn {
            position: relative;
            overflow: hidden;
            transition: all 0.25s ease;
        }
        .theme-toggle-btn i {
            font-size: 15px;
            transition: transform 0.35s cubic-bezier(0.34, 1.56, 0.64, 1), color 0.25s ease;
        }
        .theme-toggle-btn:hover i {
            transform: rotate(20deg) scale(1.15);
        }
        .theme-toggle-btn:active i {
            transform: rotate(60deg) scale(0.9);
        }

        /* ─── LIGHT MODE RULES & OVERRIDES ─── */
        [data-theme="light"] {
            color-scheme: light;
        }
        [data-theme="dark"] {
            color-scheme: dark;
        }

        [data-theme="light"] .sidebar {
            background: var(--bg-sidebar);
            border-right: 1px solid var(--border);
            box-shadow: 2px 0 12px rgba(0, 0, 0, 0.03);
        }

        [data-theme="light"] .header {
            background: var(--header-bg);
            border-bottom: 1px solid var(--border);
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
        }

        [data-theme="light"] .header-btn {
            background: #ffffff;
            border-color: #cbd5e1;
            color: var(--text-light);
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
        }
        [data-theme="light"] .header-btn:hover {
            background: #f1f5f9;
            color: var(--text-primary);
            border-color: #94a3b8;
        }

        [data-theme="light"] .card,
        [data-theme="light"] .stat-card {
            background: #ffffff;
            border: 1px solid var(--border);
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05), 0 1px 2px rgba(0, 0, 0, 0.03);
        }

        [data-theme="light"] .stat-card:hover {
            background: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
        }

        [data-theme="light"] .card-title-bar {
            background: #ffffff;
            border-bottom: 1px solid var(--border);
        }

        [data-theme="light"] .tbl th {
            background: #f8fafc !important;
            color: #475569 !important;
            border-bottom: 1px solid var(--border);
        }

        [data-theme="light"] .tbl td {
            border-top: 1px solid var(--border);
            color: var(--text-primary);
        }

        [data-theme="light"] .tbl tr:hover td {
            background: #f8fafc !important;
        }

        [data-theme="light"] .tbl tfoot tr {
            background: #f8fafc !important;
        }

        [data-theme="light"] .form-control {
            background: #ffffff !important;
            border-color: #cbd5e1 !important;
            color: #0f172a !important;
        }
        [data-theme="light"] .form-control:focus {
            border-color: var(--primary-light) !important;
            box-shadow: 0 0 0 3px rgba(42, 144, 208, 0.15) !important;
        }
        [data-theme="light"] .form-control::placeholder {
            color: #94a3b8 !important;
        }
        [data-theme="light"] select.form-control option {
            background: #ffffff !important;
            color: #0f172a !important;
        }

        [data-theme="light"] .btn-secondary {
            background: #ffffff;
            border-color: #cbd5e1;
            color: #334155;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
        }
        [data-theme="light"] .btn-secondary:hover {
            background: #f8fafc;
            border-color: #94a3b8;
            color: #0f172a;
        }

        [data-theme="light"] .nav-item {
            color: #475569;
        }
        [data-theme="light"] .nav-item:hover {
            background: #f1f5f9;
            color: #0f172a;
        }
        [data-theme="light"] .nav-item.active {
            background: rgba(29, 111, 164, 0.1);
            color: var(--primary);
            border: 1px solid rgba(29, 111, 164, 0.25);
        }
        [data-theme="light"] .nav-item.active .nav-icon {
            color: var(--primary);
        }

        [data-theme="light"] .user-card {
            background: #f8fafc;
            border: 1px solid var(--border);
        }

        [data-theme="light"] .notif-dropdown-menu {
            background: #ffffff;
            border-color: #e2e8f0;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.12);
        }
        [data-theme="light"] .notif-dropdown-header,
        [data-theme="light"] .notif-dropdown-footer {
            background: #f8fafc;
            border-color: var(--border);
        }
        [data-theme="light"] .notif-item {
            border-bottom-color: var(--border);
        }
        [data-theme="light"] .notif-item.unread {
            background: #f0f9ff;
        }
        [data-theme="light"] .notif-item:hover {
            background: #f8fafc;
        }
        [data-theme="light"] .notif-link-btn {
            background: #f1f5f9;
            border-color: var(--border);
            color: var(--text-light);
        }
        [data-theme="light"] .notif-link-btn:hover {
            background: #e2e8f0;
            color: var(--text-primary);
        }

        [data-theme="light"] .badge-success { background: #dcfce7; color: #15803d; }
        [data-theme="light"] .badge-warning { background: #fef3c7; color: #b45309; }
        [data-theme="light"] .badge-danger  { background: #fee2e2; color: #b91c1c; }
        [data-theme="light"] .badge-info    { background: #dbeafe; color: #1d4ed8; }
        [data-theme="light"] .badge-primary { background: #e0f2fe; color: #0369a1; }

        [data-theme="light"] #modalConfirmDelete {
            background: rgba(15, 23, 42, 0.5);
        }
        [data-theme="light"] #modalConfirmDelete .card {
            background: #ffffff;
            border-color: #fecaca;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.15);
        }
        [data-theme="light"] #modalConfirmDelete .card-title-bar h3 {
            color: #dc2626;
        }
        [data-theme="light"] #deleteModalMessage {
            color: #334155;
        }

        [data-theme="light"] ::-webkit-scrollbar-thumb {
            background: rgba(0, 0, 0, 0.16);
        }
        [data-theme="light"] ::-webkit-scrollbar-thumb:hover {
            background: rgba(0, 0, 0, 0.28);
        }

        /* Contrast boosters for inline colors in light mode */
        [data-theme="light"] [style*="color:#86efac"] { color: #16a34a !important; }
        [data-theme="light"] [style*="color:#93c5fd"] { color: #2563eb !important; }
        [data-theme="light"] [style*="color:#fca5a5"] { color: #dc2626 !important; }
        [data-theme="light"] [style*="color:#f87171"] { color: #dc2626 !important; }
        [data-theme="light"] [style*="color:#fde68a"] { color: #d97706 !important; }

        /* Background helpers for inline translucent cards in light mode */
        [data-theme="light"] [style*="background:rgba(255,255,255,0.02)"] { background: #f8fafc !important; }
        [data-theme="light"] [style*="background:rgba(255,255,255,0.03)"] { background: #f8fafc !important; }
        [data-theme="light"] [style*="background:rgba(255,255,255,0.04)"] { background: #f1f5f9 !important; }
        [data-theme="light"] [style*="background:rgba(255,255,255,0.08)"] { background: #e2e8f0 !important; color: #1e293b !important; }

        [data-theme="light"] [style*="background:rgba(34,197,94,0.12)"] { background: #f0fdf4 !important; border-color: #bbf7d0 !important; color: #15803d !important; }
        [data-theme="light"] [style*="background:rgba(239,68,68,0.12)"] { background: #fef2f2 !important; border-color: #fecaca !important; color: #b91c1c !important; }
        [data-theme="light"] [style*="background:rgba(239,68,68,0.15)"] { background: #fef2f2 !important; border-color: #fecaca !important; color: #b91c1c !important; }
        [data-theme="light"] [style*="background:rgba(245,158,11,0.15)"] { background: #fffbeb !important; border-color: #fde68a !important; color: #b45309 !important; }
        [data-theme="light"] [style*="background:rgba(29,111,164,0.25)"] { background: #f0f9ff !important; border-color: #bae6fd !important; }
        [data-theme="light"] .welcome-bar { background: linear-gradient(135deg, #e0f2fe 0%, #e0fbfb 100%) !important; border: 1px solid #bae6fd !important; }
        [data-theme="light"] .welcome-bar h3 { color: #0f172a !important; }
        [data-theme="light"] .welcome-bar p { color: #334155 !important; }
    </style>
    @stack('styles')
</head>
<body>

<!-- SIDEBAR -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon"><i class="fas fa-boxes-stacked"></i></div>
        <div>
            <div class="brand-name">SBS Warehouse</div>
            <div class="brand-sub">Management System</div>
        </div>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section-label">Utama</div>
        <a href="{{ route('dashboard') }}" class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i class="fas fa-gauge-high nav-icon"></i> Dashboard
        </a>

        <div class="nav-section-label">Master Data</div>
        <a href="{{ route('barang.index') }}" class="nav-item {{ request()->routeIs('barang.*') ? 'active' : '' }}">
            <i class="fas fa-box nav-icon"></i> Data Barang
        </a>
        <a href="{{ route('jenis-barang.index') }}" class="nav-item {{ request()->routeIs('jenis-barang.*') ? 'active' : '' }}">
            <i class="fas fa-tags nav-icon"></i> Jenis Barang
        </a>
        <a href="{{ route('supplier.index') }}" class="nav-item {{ request()->routeIs('supplier.*') ? 'active' : '' }}">
            <i class="fas fa-truck nav-icon"></i> Supplier
        </a>

        <div class="nav-section-label">Transaksi</div>
        <a href="{{ route('barang-masuk.index') }}" class="nav-item {{ request()->routeIs('barang-masuk.*') ? 'active' : '' }}">
            <i class="fas fa-arrow-down-to-line nav-icon"></i> Barang Masuk
        </a>
        <a href="{{ route('barang-keluar.index') }}" class="nav-item {{ request()->routeIs('barang-keluar.*') ? 'active' : '' }}">
            <i class="fas fa-arrow-up-from-line nav-icon"></i> Barang Keluar
        </a>
        <a href="{{ route('adjustment.index') }}" class="nav-item {{ request()->routeIs('adjustment.*') ? 'active' : '' }}">
            <i class="fas fa-sliders nav-icon"></i> Adjustment Stok
        </a>
        <a href="{{ route('retur-masuk.index') }}" class="nav-item {{ request()->routeIs('retur-masuk.*') ? 'active' : '' }}">
            <i class="fas fa-rotate-left nav-icon"></i> Retur Masuk
        </a>
        <a href="{{ route('retur-keluar.index') }}" class="nav-item {{ request()->routeIs('retur-keluar.*') ? 'active' : '' }}">
            <i class="fas fa-rotate-right nav-icon"></i> Retur Keluar
        </a>

        @if(auth()->user()->isAdmin())
        <div class="nav-section-label">Pengendalian</div>
        <a href="{{ route('peramalan.index') }}" class="nav-item {{ request()->routeIs('peramalan.*') ? 'active' : '' }}">
            <i class="fas fa-chart-line nav-icon"></i> Peramalan SES
        </a>
        <a href="{{ route('pengendalian-persediaan.index') }}" class="nav-item {{ request()->routeIs('pengendalian-persediaan.*') ? 'active' : '' }}">
            <i class="fas fa-shield-halved nav-icon"></i> Safety Stock & ROP
        </a>

        <div class="nav-section-label">Laporan</div>
        <a href="{{ route('laporan.stok') }}" class="nav-item {{ request()->routeIs('laporan.stok') ? 'active' : '' }}">
            <i class="fas fa-file-chart-column nav-icon"></i> Laporan Stok
        </a>
        <a href="{{ route('laporan.barang-masuk') }}" class="nav-item {{ request()->routeIs('laporan.barang-masuk') ? 'active' : '' }}">
            <i class="fas fa-file-lines nav-icon"></i> Lap. Barang Masuk
        </a>
        <a href="{{ route('laporan.barang-keluar') }}" class="nav-item {{ request()->routeIs('laporan.barang-keluar') ? 'active' : '' }}">
            <i class="fas fa-file-export nav-icon"></i> Lap. Barang Keluar
        </a>
        <a href="{{ route('laporan.adjustment') }}" class="nav-item {{ request()->routeIs('laporan.adjustment') ? 'active' : '' }}">
            <i class="fas fa-file-circle-check nav-icon"></i> Lap. Adjustment
        </a>
        <a href="{{ route('laporan.retur-masuk') }}" class="nav-item {{ request()->routeIs('laporan.retur-masuk') ? 'active' : '' }}">
            <i class="fas fa-file-circle-plus nav-icon"></i> Lap. Retur Masuk
        </a>
        <a href="{{ route('laporan.retur-keluar') }}" class="nav-item {{ request()->routeIs('laporan.retur-keluar') ? 'active' : '' }}">
            <i class="fas fa-file-circle-minus nav-icon"></i> Lap. Retur Keluar
        </a>

        <div class="nav-section-label">Pengaturan</div>
        <a href="{{ route('pengguna.index') }}" class="nav-item {{ request()->routeIs('pengguna.*') ? 'active' : '' }}">
            <i class="fas fa-users-gear nav-icon"></i> Manajemen Pengguna
        </a>
        @else
        <div class="nav-section-label">Laporan</div>
        <a href="{{ route('laporan.stok') }}" class="nav-item {{ request()->routeIs('laporan.stok') ? 'active' : '' }}">
            <i class="fas fa-file-chart-column nav-icon"></i> Laporan Stok
        </a>
        <a href="{{ route('laporan.barang-masuk') }}" class="nav-item {{ request()->routeIs('laporan.barang-masuk') ? 'active' : '' }}">
            <i class="fas fa-file-lines nav-icon"></i> Lap. Barang Masuk
        </a>
        <a href="{{ route('laporan.barang-keluar') }}" class="nav-item {{ request()->routeIs('laporan.barang-keluar') ? 'active' : '' }}">
            <i class="fas fa-file-export nav-icon"></i> Lap. Barang Keluar
        </a>
        <a href="{{ route('laporan.adjustment') }}" class="nav-item {{ request()->routeIs('laporan.adjustment') ? 'active' : '' }}">
            <i class="fas fa-file-circle-check nav-icon"></i> Lap. Adjustment
        </a>
        <a href="{{ route('laporan.retur-masuk') }}" class="nav-item {{ request()->routeIs('laporan.retur-masuk') ? 'active' : '' }}">
            <i class="fas fa-file-circle-plus nav-icon"></i> Lap. Retur Masuk
        </a>
        <a href="{{ route('laporan.retur-keluar') }}" class="nav-item {{ request()->routeIs('laporan.retur-keluar') ? 'active' : '' }}">
            <i class="fas fa-file-circle-minus nav-icon"></i> Lap. Retur Keluar
        </a>
        @endif
    </nav>

    <div class="sidebar-footer">
        <div class="user-card">
            <div class="user-avatar">{{ strtoupper(substr(auth()->user()->nama, 0, 1)) }}</div>
            <div class="user-info">
                <div class="user-name">{{ auth()->user()->nama }}</div>
                <div class="user-role">{{ auth()->user()->role === 'admin' ? '🔑 Admin' : '👷 Petugas Gudang' }}</div>
            </div>
            <form action="{{ route('logout') }}" method="POST" style="margin:0">
                @csrf
                <button type="submit" class="logout-btn" title="Logout">
                    <i class="fas fa-right-from-bracket"></i>
                </button>
            </form>
        </div>
    </div>
</aside>

<!-- MAIN -->
<div class="main">
    <!-- HEADER -->
    <header class="header">
        <div class="header-left">
            <h2>@yield('page-title', 'Dashboard')</h2>
            <div class="breadcrumb">@yield('breadcrumb', 'SBS Warehouse / Dashboard')</div>
        </div>
        <div class="header-right">
            <!-- TEMA TOGGLE BUTTON (DARK / LIGHT) -->
            <button type="button" class="header-btn theme-toggle-btn" id="themeToggleBtn" aria-label="Ganti Tema (Dark / Light)" title="Ganti Tema (Dark / Light)">
                <i class="fas fa-moon" id="themeToggleIcon"></i>
            </button>

            <div class="notif-dropdown-wrapper">
                <button type="button" class="header-btn" id="notifDropdownBtn" aria-expanded="false" aria-haspopup="true" title="Notifikasi Stok & ROP">
                    <i class="fas fa-bell"></i>
                    @if(isset($notifikasiUnread) && $notifikasiUnread > 0)
                        <span class="notif-badge-count">{{ $notifikasiUnread > 99 ? '99+' : $notifikasiUnread }}</span>
                    @endif
                </button>
                <div class="notif-dropdown-menu" id="notifDropdownMenu">
                    <div class="notif-dropdown-header">
                        <div style="display:flex;align-items:center;gap:8px;">
                            <span style="font-weight:700;font-size:14px;color:var(--text-primary);">Notifikasi</span>
                            @if(isset($notifikasiUnread) && $notifikasiUnread > 0)
                                <span class="badge badge-danger" style="font-size:10px;padding:2px 7px;">{{ $notifikasiUnread }} Baru</span>
                            @endif
                        </div>
                        @if(isset($notifikasiUnread) && $notifikasiUnread > 0)
                            <form action="{{ route('notifikasi.read-all') }}" method="POST" style="margin:0;">
                                @csrf
                                <button type="submit" class="notif-mark-all-btn" title="Tandai semua telah dibaca">
                                    <i class="fas fa-check-double"></i> Tandai Dibaca
                                </button>
                            </form>
                        @endif
                    </div>
                    <div class="notif-dropdown-body">
                        @forelse($notifikasiTerbaru ?? [] as $notif)
                            <div class="notif-item {{ $notif->is_read ? 'read' : 'unread' }}">
                                <div class="notif-icon notif-{{ $notif->tipe }}">
                                    @if($notif->tipe === 'stok_habis')
                                        <i class="fas fa-ban"></i>
                                    @elseif($notif->tipe === 'stok_kritis')
                                        <i class="fas fa-triangle-exclamation"></i>
                                    @elseif($notif->tipe === 'stok_warning')
                                        <i class="fas fa-bell"></i>
                                    @else
                                        <i class="fas fa-circle-check"></i>
                                    @endif
                                </div>
                                <div class="notif-content">
                                    <div class="notif-title-row">
                                        <span class="notif-title">{{ $notif->judul }}</span>
                                        <span class="notif-time">{{ $notif->created_at->diffForHumans() }}</span>
                                    </div>
                                    <div class="notif-desc">{{ $notif->pesan }}</div>
                                    <div class="notif-actions">
                                        @if($notif->barang)
                                            <a href="{{ route('barang.show', $notif->barang_id) }}" class="notif-link-btn">
                                                <i class="fas fa-box"></i> Detail Produk
                                            </a>
                                        @endif
                                        @if(!$notif->is_read)
                                            <form action="{{ route('notifikasi.read', $notif->id) }}" method="POST" style="margin:0;">
                                                @csrf
                                                <button type="submit" class="notif-link-btn" title="Tandai telah dibaca">
                                                    <i class="fas fa-check"></i> Sudah Dibaca
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="notif-empty-state">
                                <div class="notif-empty-icon"><i class="fas fa-bell-slash"></i></div>
                                <div class="notif-empty-title">Belum Ada Notifikasi</div>
                                <div class="notif-empty-desc">Semua stok barang berada dalam kondisi terkendali dan aman.</div>
                            </div>
                        @endforelse
                    </div>
                    <div class="notif-dropdown-footer">
                        <a href="{{ route('pengendalian-persediaan.index') }}" class="notif-view-all">
                            <i class="fas fa-chart-line"></i> Buka Pengendalian Persediaan & ROP
                        </a>
                    </div>
                </div>
            </div>
            <div style="font-size:13px;color:var(--text-muted)">
                {{ now()->isoFormat('dddd, D MMMM Y') }}
            </div>
        </div>
    </header>

    <!-- PAGE CONTENT -->
    <div class="content">
        @if(session('success'))
            <div style="padding:12px 18px;background:rgba(34,197,94,0.12);border:1px solid rgba(34,197,94,0.3);border-radius:12px;color:#86efac;font-size:13.5px;margin-bottom:20px;display:flex;align-items:center;gap:10px;">
                <i class="fas fa-circle-check"></i> {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div style="padding:12px 18px;background:rgba(239,68,68,0.12);border:1px solid rgba(239,68,68,0.3);border-radius:12px;color:#fca5a5;font-size:13.5px;margin-bottom:20px;display:flex;align-items:center;gap:10px;">
                <i class="fas fa-triangle-exclamation"></i> {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div style="padding:12px 18px;background:rgba(239,68,68,0.12);border:1px solid rgba(239,68,68,0.3);border-radius:12px;color:#fca5a5;font-size:13px;margin-bottom:20px;">
                <div style="font-weight:700;margin-bottom:4px;"><i class="fas fa-circle-xmark"></i> Terjadi kesalahan input:</div>
                <ul style="margin-left:20px;">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </div>
</div>

<!-- MODAL KONFIRMASI HAPUS GLOBAL -->
<div id="modalConfirmDelete" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.75); backdrop-filter:blur(8px); z-index:9999; align-items:center; justify-content:center;">
    <div class="card" style="width:100%; max-width:440px; box-shadow:0 25px 60px rgba(0,0,0,0.6); border:1px solid rgba(239,68,68,0.3);">
        <div class="card-title-bar" style="border-bottom:1px solid var(--border);">
            <h3 style="color:#fca5a5; display:flex; align-items:center; gap:8px;">
                <i class="fas fa-triangle-exclamation"></i> Konfirmasi Penghapusan
            </h3>
            <button type="button" onclick="closeDeleteModal()" style="background:none; border:none; color:var(--text-muted); cursor:pointer; font-size:18px;">&times;</button>
        </div>
        <div class="card-body" style="padding:22px 24px;">
            <p id="deleteModalMessage" style="font-size:13.5px; color:var(--text-light); line-height:1.6; margin-bottom:24px;">
                Apakah Anda yakin ingin menghapus data ini? Tindakan ini tidak dapat dibatalkan.
            </p>
            <div style="display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" onclick="closeDeleteModal()" class="btn btn-secondary">
                    Batal
                </button>
                <form id="globalDeleteForm" method="POST" style="margin:0;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger" style="background:#ef4444; color:white;">
                        <i class="fas fa-trash-can"></i> Ya, Hapus Sekarang
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
    function confirmDelete(url, message) {
        const modal = document.getElementById('modalConfirmDelete');
        const form = document.getElementById('globalDeleteForm');
        const msgEl = document.getElementById('deleteModalMessage');
        
        form.action = url;
        if (message) {
            msgEl.textContent = message;
        } else {
            msgEl.textContent = 'Apakah Anda yakin ingin menghapus data ini? Tindakan ini tidak dapat dibatalkan.';
        }
        modal.style.display = 'flex';
    }

    function closeDeleteModal() {
        document.getElementById('modalConfirmDelete').style.display = 'none';
    }

    // Dropdown Notifikasi Interaktif
    document.addEventListener('DOMContentLoaded', function () {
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
                window.dispatchEvent(new CustomEvent('themeChanged', { detail: { theme: theme } }));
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

        const notifBtn = document.getElementById('notifDropdownBtn');
        const notifMenu = document.getElementById('notifDropdownMenu');
        if (notifBtn && notifMenu) {
            notifBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                const isExpanded = notifBtn.getAttribute('aria-expanded') === 'true';
                notifBtn.setAttribute('aria-expanded', !isExpanded);
                notifMenu.classList.toggle('show');
            });
            document.addEventListener('click', function (e) {
                if (!notifMenu.contains(e.target) && !notifBtn.contains(e.target)) {
                    notifMenu.classList.remove('show');
                    notifBtn.setAttribute('aria-expanded', 'false');
                }
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    notifMenu.classList.remove('show');
                    notifBtn.setAttribute('aria-expanded', 'false');
                }
            });
        }
    });
</script>
@stack('scripts')
</body>
</html>
