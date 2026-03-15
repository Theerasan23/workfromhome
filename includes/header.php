<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'ระบบขออนุญาตปฏิบัติงานนอกสถานที่') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        /* ── Design Tokens ─────────────────────────────────────── */
        :root {
            --brand-dark:   #0d3b6e;
            --brand-mid:    #1a6cb5;
            --brand-light:  #e8f1fb;
            --surface:      #f4f7fb;
            --card-bg:      #ffffff;
            --card-radius:  14px;
            --card-shadow:  0 2px 12px rgba(13,59,110,.09);
            --table-head:   #eef3fb;
            --badge-radius: 6px;
            --font-base:    'Sarabun', 'TH Sarabun New', sans-serif;
            /* Align Bootstrap primary with brand color */
            --bs-primary:          #1a6cb5;
            --bs-primary-rgb:      26, 108, 181;
            --bs-link-color:       #1a6cb5;
            --bs-link-hover-color: #0d3b6e;
        }
        /* Bootstrap bg-primary & text-primary align with brand */
        .bg-primary { background-color: var(--brand-mid) !important; }
        .text-primary { color: var(--brand-mid) !important; }
        .border-primary { border-color: var(--brand-mid) !important; }
        .bg-primary.bg-opacity-10 { background-color: rgba(26,108,181,.1) !important; }

        /* ── Base ───────────────────────────────────────────────── */
        *, *::before, *::after { box-sizing: border-box; }
        body {
            background: var(--surface);
            font-family: var(--font-base);
            font-size: 15.5px;
            color: #1e2d3d;
        }

        /* ── Navbar ─────────────────────────────────────────────── */
        .app-navbar {
            background: linear-gradient(120deg, var(--brand-dark) 0%, var(--brand-mid) 100%);
            box-shadow: 0 2px 8px rgba(13,59,110,.3);
            padding: 0.5rem 0;
        }
        .app-navbar .navbar-brand {
            font-weight: 700;
            font-size: 1.05rem;
            letter-spacing: .01em;
            display: flex;
            align-items: center;
            gap: .5rem;
        }
        .app-navbar .brand-icon {
            width: 36px; height: 36px;
            background: rgba(255,255,255,.15);
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.2rem;
        }
        .app-navbar .nav-user {
            display: flex; align-items: center; gap: .75rem;
        }
        .app-navbar .nav-user__info {
            text-align: right;
            line-height: 1.25;
        }
        .app-navbar .nav-user__name {
            color: #fff;
            font-size: .88rem;
            font-weight: 600;
        }
        .app-navbar .nav-user__role {
            color: rgba(255,255,255,.6);
            font-size: .75rem;
        }
        .user-avatar {
            width: 36px; height: 36px;
            border-radius: 50%;
            background: rgba(255,255,255,.2);
            border: 2px solid rgba(255,255,255,.4);
            color: #fff;
            font-size: .8rem;
            font-weight: 700;
            display: flex; align-items: center; justify-content: center;
            letter-spacing: .02em;
            flex-shrink: 0;
        }
        .btn-logout {
            border: 1.5px solid rgba(255,255,255,.5);
            color: rgba(255,255,255,.9);
            background: transparent;
            border-radius: 8px;
            font-size: .8rem;
            padding: .28rem .7rem;
            transition: all .2s;
        }
        .btn-logout:hover {
            background: rgba(255,255,255,.15);
            color: #fff;
            border-color: rgba(255,255,255,.8);
        }

        /* ── Card ───────────────────────────────────────────────── */
        .card {
            border: none;
            border-radius: var(--card-radius);
            box-shadow: var(--card-shadow);
            background: var(--card-bg);
        }
        .card-header {
            border-radius: var(--card-radius) var(--card-radius) 0 0 !important;
            background: #f5f8fd;
            border-bottom: 1px solid #e6edf7;
            font-weight: 600;
            padding: .75rem 1.25rem;
            font-size: .9rem;
        }
        .section-card {
            background: var(--card-bg);
            border-radius: var(--card-radius);
            box-shadow: var(--card-shadow);
            overflow: hidden;
        }
        .section-card__header {
            background: #f5f8fd;
            border-bottom: 1px solid #e6edf7;
            font-weight: 600;
            padding: .7rem 1.25rem;
            font-size: .88rem;
            color: #3a5a8a;
        }
        .section-card__body {
            padding: 1.2rem 1.25rem;
        }

        /* ── Stat Cards ─────────────────────────────────────────── */
        .stat-card {
            display: flex;
            align-items: center;
            gap: .9rem;
            background: var(--card-bg);
            border-radius: var(--card-radius);
            box-shadow: var(--card-shadow);
            padding: 1rem 1.1rem;
            height: 100%;
            border-left: 4px solid transparent;
            transition: transform .15s, box-shadow .15s;
        }
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(13,59,110,.12);
        }
        .stat-card__icon {
            width: 46px; height: 46px;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.3rem;
            flex-shrink: 0;
        }
        .stat-card__value {
            font-size: 1.65rem;
            font-weight: 700;
            line-height: 1;
        }
        .stat-card__label {
            font-size: .76rem;
            color: #6c84a0;
            margin-top: .2rem;
        }

        .stat-card--primary  { border-left-color: #1a6cb5; }
        .stat-card--primary  .stat-card__icon { background: #e8f1fb; color: #1a6cb5; }
        .stat-card--primary  .stat-card__value { color: #1a6cb5; }

        .stat-card--success  { border-left-color: #1a9e5f; }
        .stat-card--success  .stat-card__icon { background: #e6f7ef; color: #1a9e5f; }
        .stat-card--success  .stat-card__value { color: #1a9e5f; }

        .stat-card--danger   { border-left-color: #d93a3a; }
        .stat-card--danger   .stat-card__icon { background: #faeaea; color: #d93a3a; }
        .stat-card--danger   .stat-card__value { color: #d93a3a; }

        .stat-card--info     { border-left-color: #0e8fa8; }
        .stat-card--info     .stat-card__icon { background: #e0f5f9; color: #0e8fa8; }
        .stat-card--info     .stat-card__value { color: #0e8fa8; }

        .stat-card--warning  { border-left-color: #d4900a; }
        .stat-card--warning  .stat-card__icon { background: #fef5e0; color: #d4900a; }
        .stat-card--warning  .stat-card__value { color: #d4900a; }

        /* ── Table ──────────────────────────────────────────────── */
        .table thead th {
            background: var(--table-head);
            color: #3a5a8a;
            font-weight: 600;
            font-size: .83rem;
            text-transform: uppercase;
            letter-spacing: .04em;
            border-bottom: 2px solid #d7e4f6;
            padding: .7rem 1rem;
        }
        .table tbody tr {
            transition: background .12s;
        }
        .table tbody td {
            padding: .7rem 1rem;
            vertical-align: middle;
            border-color: #eef2f8;
        }
        .table-hover tbody tr:hover {
            background: #f0f6ff;
        }
        .table tbody tr.table-warning td { background: #fffbee; }
        .table tbody tr.table-warning:hover td { background: #fff5d4; }
        .table tbody tr.table-info td { background: #f0f8ff; }
        .table tbody tr.table-info:hover td { background: #ddf0ff; }

        /* ── Badges ─────────────────────────────────────────────── */
        .badge {
            font-size: .75rem;
            font-weight: 600;
            border-radius: var(--badge-radius);
            padding: .3em .6em;
            letter-spacing: .02em;
        }

        /* ── Nav Tabs ───────────────────────────────────────────── */
        .nav-tabs {
            border-bottom: 2px solid #d7e4f6;
            gap: .25rem;
        }
        .nav-tabs .nav-link {
            color: #6c84a0;
            border: none;
            border-radius: 8px 8px 0 0;
            padding: .5rem 1rem;
            font-size: .88rem;
            font-weight: 500;
            transition: background .15s, color .15s;
        }
        .nav-tabs .nav-link:hover {
            background: #e8f1fb;
            color: var(--brand-mid);
        }
        .nav-tabs .nav-link.active {
            background: #fff;
            color: var(--brand-mid);
            font-weight: 700;
            border: 2px solid #d7e4f6;
            border-bottom: 2px solid #fff;
            margin-bottom: -2px;
        }

        /* ── Buttons ────────────────────────────────────────────── */
        .btn {
            border-radius: 8px;
            font-weight: 500;
            font-size: .88rem;
        }
        .btn-primary {
            background: var(--brand-mid);
            border-color: var(--brand-mid);
        }
        .btn-primary:hover, .btn-primary:focus {
            background: var(--brand-dark);
            border-color: var(--brand-dark);
        }
        .btn-outline-primary {
            color: var(--brand-mid);
            border-color: var(--brand-mid);
        }
        .btn-outline-primary:hover {
            background: var(--brand-mid);
        }
        .btn-success { border-radius: 8px; }
        .btn-warning { border-radius: 8px; }
        .btn-sm { border-radius: 6px; font-size: .8rem; }

        /* ── Form ───────────────────────────────────────────────── */
        .form-label { font-weight: 600; font-size: .88rem; color: #3a5a8a; }
        .form-control, .form-select {
            border-color: #cfdaed;
            border-radius: 8px;
            font-size: .9rem;
            transition: border-color .2s, box-shadow .2s;
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--brand-mid);
            box-shadow: 0 0 0 3px rgba(26,108,181,.12);
        }

        /* ── Alert ──────────────────────────────────────────────── */
        .alert {
            border-radius: 10px;
            font-size: .9rem;
            border: none;
        }
        .alert-success { background: #e6f7ef; color: #1a6b42; }
        .alert-danger  { background: #faeaea; color: #8b1a1a; }
        .alert-info    { background: #e0f5f9; color: #0b6477; }
        .alert-warning { background: #fef5e0; color: #7a5700; }

        /* ── Status Timeline ────────────────────────────────────── */
        .status-timeline {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .status-timeline li {
            padding: .6rem 0 .6rem 2rem;
            position: relative;
            border-left: 2px solid #d7e4f6;
            margin-left: .55rem;
        }
        .status-timeline li::before {
            content: '';
            width: 13px; height: 13px;
            border-radius: 50%;
            background: #cfdaed;
            border: 2px solid #fff;
            box-shadow: 0 0 0 2px #cfdaed;
            position: absolute;
            left: -7.5px; top: .85rem;
        }
        .status-timeline li.done {
            border-left-color: #1a9e5f;
        }
        .status-timeline li.done::before {
            background: #1a9e5f;
            box-shadow: 0 0 0 2px #1a9e5f;
        }
        .status-timeline li.current {
            border-left-color: #f0a500;
        }
        .status-timeline li.current::before {
            background: #f0a500;
            box-shadow: 0 0 0 2px #f0a500;
        }
        .status-timeline li strong { font-size: .88rem; }
        .status-timeline li .small { font-size: .78rem; margin-top: .1rem; }

        /* ── Page Header ────────────────────────────────────────── */
        .page-title {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--brand-dark);
        }

        /* ── Misc ───────────────────────────────────────────────── */
        .empty-state {
            padding: 3.5rem 1rem;
            text-align: center;
            color: #9ab0c8;
        }
        .empty-state i { font-size: 3rem; display: block; margin-bottom: .75rem; }
        .empty-state p { font-size: .95rem; margin-bottom: 1rem; }
        hr { border-color: #e0e8f4; }

        @media (max-width: 576px) {
            .stat-card { padding: .75rem .9rem; gap: .65rem; }
            .stat-card__icon { width: 38px; height: 38px; font-size: 1.1rem; }
            .stat-card__value { font-size: 1.35rem; }
        }
    </style>
</head>
<body>

<nav class="app-navbar navbar navbar-expand-lg navbar-dark mb-4">
    <div class="container">
        <a class="navbar-brand text-white" href="/dashboard.php">
            <div class="brand-icon"><i class="bi bi-hospital"></i></div>
            <span>ระบบ WFH&nbsp;<span class="opacity-75 fw-normal">สสจ.นนทบุรี</span></span>
        </a>

        <?php if (!empty($_SESSION['user_id'])): ?>
        <div class="ms-auto nav-user">
            <div class="nav-user__info d-none d-md-block">
                <div class="nav-user__name"><?= htmlspecialchars($_SESSION['full_name']) ?></div>
                <div class="nav-user__role"><?= roleLabel($_SESSION['role']) ?></div>
            </div>
            <div class="user-avatar" title="<?= htmlspecialchars($_SESSION['full_name']) ?>">
                <?= nameInitials($_SESSION['full_name']) ?>
            </div>
            <a href="/logout.php" class="btn-logout btn btn-sm">
                <i class="bi bi-box-arrow-right me-1"></i><span class="d-none d-sm-inline">ออกจากระบบ</span>
            </a>
        </div>
        <?php endif; ?>
    </div>
</nav>

<div class="container pb-5">
