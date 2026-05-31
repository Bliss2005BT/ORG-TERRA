<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
$flash = getFlash();
$currentAdminPage = basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'dashboard.php'));
$notificationCount = isset($adminNotificationCount) ? (int) $adminNotificationCount : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? esc($pageTitle) . ' | Admin | ' . APP_NAME : 'Admin | ' . APP_NAME; ?></title>
    <link rel="icon" type="image/png" href="../assets/web icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Montserrat:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/app.css">
    <style>
        body.admin-body {
            margin: 0;
            font-family: 'Inter', Arial, sans-serif;
            background: #eef2f6;
            color: #111827;
        }
        .admin-shell {
            display: grid;
            grid-template-columns: 310px minmax(0, 1fr);
            min-height: 100vh;
        }
        .admin-sidebar {
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
            background: #111827;
            color: #e5e7eb;
            padding: 26px 20px;
            display: flex;
            flex-direction: column;
            gap: 22px;
            box-shadow: 18px 0 50px rgba(15, 23, 42, 0.18);
        }
        .admin-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 0 8px 20px;
            border-bottom: 1px solid rgba(148, 163, 184, 0.2);
        }
        .admin-brand img {
            width: 42px;
            height: 42px;
            object-fit: contain;
            filter: brightness(0) invert(1);
        }
        .admin-brand-title {
            font-family: 'Montserrat', sans-serif;
            font-size: 18px;
            font-weight: 800;
            letter-spacing: -0.02em;
        }
        .admin-brand-subtitle {
            margin-top: 3px;
            color: #94a3b8;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
        }
        .admin-nav {
            display: grid;
            gap: 18px;
        }
        .admin-nav-group {
            display: grid;
            gap: 7px;
        }
        .admin-nav-label {
            padding: 0 12px;
            color: #64748b;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.1em;
            text-transform: uppercase;
        }
        .admin-nav a {
            display: flex;
            align-items: center;
            gap: 10px;
            min-height: 42px;
            padding: 0 12px;
            border-radius: 12px;
            text-decoration: none;
            color: #cbd5e1;
            font-weight: 700;
            transition: background 0.18s ease, transform 0.18s ease, color 0.18s ease;
        }
        .admin-nav a span:first-child {
            width: 24px;
            text-align: center;
        }
        .admin-nav a:hover,
        .admin-nav a.active {
            background: rgba(15, 118, 110, 0.18);
            transform: translateX(2px);
            color: #f8fafc;
        }
        .admin-nav a.active {
            box-shadow: inset 3px 0 0 #10b981;
        }
        .admin-nav a.admin-nav-danger {
            margin-top: 4px;
            background: rgba(239, 68, 68, 0.1);
            color: #fecaca;
        }
        .admin-main {
            min-width: 0;
            padding: 24px 28px 34px;
        }
        .admin-topbar {
            display: grid;
            grid-template-columns: minmax(260px, 1fr) minmax(280px, 460px) auto;
            align-items: center;
            gap: 16px;
            margin-bottom: 24px;
        }
        .admin-topbar h1 {
            margin: 0;
            font-family: 'Montserrat', sans-serif;
            font-size: 30px;
            letter-spacing: -0.04em;
        }
        .admin-topbar p {
            margin: 6px 0 0;
            color: #64748b;
            font-weight: 600;
        }
        .admin-global-search {
            display: flex;
            align-items: center;
            gap: 10px;
            min-height: 46px;
            padding: 0 16px;
            border: 1px solid #dbe3ee;
            border-radius: 999px;
            background: #fff;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.05);
        }
        .admin-global-search input {
            width: 100%;
            border: 0;
            outline: 0;
            font: inherit;
            background: transparent;
            color: #111827;
        }
        .admin-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            justify-content: flex-end;
        }
        .admin-icon-button,
        .btn-admin {
            border: none;
            border-radius: 14px;
            min-height: 44px;
            padding: 0 16px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-weight: 800;
            background: #111827;
            color: #fff;
            text-decoration: none;
            box-shadow: 0 12px 24px rgba(15, 23, 42, 0.14);
        }
        .admin-icon-button {
            position: relative;
            width: 46px;
            padding: 0;
            background: #fff;
            color: #111827;
            border: 1px solid #dbe3ee;
            box-shadow: 0 10px 24px rgba(15, 23, 42, 0.06);
        }
        .admin-notification-badge {
            position: absolute;
            top: -5px;
            right: -4px;
            min-width: 19px;
            height: 19px;
            padding: 0 5px;
            border-radius: 999px;
            background: #dc2626;
            color: #fff;
            display: grid;
            place-items: center;
            font-size: 11px;
            font-weight: 800;
        }
        .flash-message {
            margin-bottom: 20px;
            border-radius: 14px;
            padding: 16px 20px;
            box-shadow: 0 14px 30px rgba(15, 23, 42, 0.08);
            font-weight: 700;
        }
        .flash-success { background: #ecfdf5; color: #166534; }
        .flash-error { background: #ffe4e6; color: #991b1b; }
        @media (max-width: 1120px) {
            .admin-shell { grid-template-columns: 1fr; }
            .admin-sidebar { position: static; height: auto; }
            .admin-nav { grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); }
            .admin-topbar { grid-template-columns: 1fr; }
            .admin-actions { justify-content: flex-start; }
        }
    </style>
</head>
<body class="admin-body">
    <div class="admin-shell">
        <aside class="admin-sidebar">
            <div class="admin-brand">
                <img src="../assets/logo_black.png" alt="Terra Invest admin logo">
                <div>
                    <div class="admin-brand-title">Terra Invest Co.</div>
                    <div class="admin-brand-subtitle">Admin CRM</div>
                </div>
            </div>
            <nav class="admin-nav" aria-label="Admin navigation">
                <div class="admin-nav-group">
                    <div class="admin-nav-label">Command Center</div>
                    <a href="dashboard.php" class="<?php echo $currentAdminPage === 'dashboard.php' ? 'active' : ''; ?>"><span>▦</span>Dashboard</a>
                </div>
                <div class="admin-nav-group">
                    <div class="admin-nav-label">Properties</div>
                    <a href="properties.php" class="<?php echo $currentAdminPage === 'properties.php' ? 'active' : ''; ?>"><span>⌂</span>All Properties</a>
                    <a href="../pages/add-listing.php"><span>＋</span>Add Property</a>
                    <a href="properties.php#categories"><span>◇</span>Property Categories</a>
                </div>
                <div class="admin-nav-group">
                    <div class="admin-nav-label">Inquiries</div>
                    <a href="inquiries.php" class="<?php echo $currentAdminPage === 'inquiries.php' ? 'active' : ''; ?>"><span>◉</span>New Inquiries</a>
                    <a href="inquiries.php?status=active"><span>↔</span>Active Inquiries</a>
                    <a href="inquiries.php?status=closed"><span>✓</span>Closed Inquiries</a>
                </div>
                <div class="admin-nav-group">
                    <div class="admin-nav-label">Conversations</div>
                    <a href="messages.php" class="<?php echo $currentAdminPage === 'messages.php' ? 'active' : ''; ?>"><span>☏</span>All Conversations</a>
                    <a href="messages.php?filter=unread"><span>●</span>Unread Messages</a>
                </div>
                <div class="admin-nav-group">
                    <div class="admin-nav-label">Users & Reports</div>
                    <a href="users.php" class="<?php echo $currentAdminPage === 'users.php' ? 'active' : ''; ?>"><span>♙</span>All Users</a>
                    <a href="users.php#activity"><span>◷</span>User Activity</a>
                    <a href="dashboard.php#reports"><span>▥</span>Inquiry Analytics</a>
                    <a href="dashboard.php#reports"><span>▧</span>Property Performance</a>
                    <a href="dashboard.php#settings"><span>⚙</span>Settings</a>
                    <a href="logout.php" class="admin-nav-danger"><span>↩</span>Logout</a>
                </div>
            </nav>
        </aside>
        <main class="admin-main">
            <header class="admin-topbar">
                <div>
                    <h1><?php echo esc($pageTitle ?? 'Admin Dashboard'); ?></h1>
                    <p>Welcome back, <?php echo esc(getCurrentAdminName()); ?>. Manage properties, leads, and conversations from one place.</p>
                </div>
                <form class="admin-global-search" action="dashboard.php" method="get" role="search">
                    <span aria-hidden="true">⌕</span>
                    <input type="search" name="q" placeholder="Search properties, users, inquiries, conversations..." value="<?php echo esc(requestString($_GET, 'q')); ?>">
                </form>
                <div class="admin-actions">
                    <a href="inquiries.php" class="admin-icon-button" aria-label="Notifications">
                        <span aria-hidden="true">🔔</span>
                        <?php if ($notificationCount > 0): ?>
                            <span class="admin-notification-badge"><?php echo esc((string) min($notificationCount, 99)); ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="dashboard.php" class="btn-admin">Overview</a>
                </div>
            </header>

            <?php if ($flash): ?>
                <div class="flash-message flash-<?php echo esc($flash['type']); ?>">
                    <?php echo esc($flash['message']); ?>
                </div>
            <?php endif; ?>
