<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
$flash = getFlash();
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
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Montserrat:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/app.css">
    <style>
        body.admin-body {
            margin: 0;
            font-family: 'Inter', Arial, sans-serif;
            background: #f4f7fb;
            color: #111827;
        }
        .admin-shell {
            display: grid;
            grid-template-columns: 280px 1fr;
            min-height: 100vh;
        }
        .admin-sidebar {
            background: #0f172a;
            color: #e2e8f0;
            padding: 28px 22px;
            display: flex;
            flex-direction: column;
            gap: 22px;
        }
        .admin-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 14px;
            padding-bottom: 18px;
            border-bottom: 1px solid rgba(148, 163, 184, 0.18);
        }
        .admin-brand img {
            width: 38px;
            height: 38px;
            object-fit: contain;
        }
        .admin-brand-title {
            font-size: 18px;
            font-weight: 800;
            letter-spacing: 0.01em;
        }
        .admin-nav {
            display: grid;
            gap: 10px;
        }
        .admin-nav a {
            display: block;
            padding: 12px 16px;
            border-radius: 12px;
            text-decoration: none;
            color: inherit;
            font-weight: 600;
            transition: background 0.18s ease, transform 0.18s ease;
        }
        .admin-nav a:hover,
        .admin-nav a.active {
            background: rgba(15, 118, 110, 0.12);
            transform: translateX(2px);
            color: #a7f3d0;
        }
        .admin-main {
            padding: 28px 30px;
        }
        .admin-topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
        }
        .admin-topbar h1 {
            margin: 0;
            font-size: 28px;
            letter-spacing: -0.03em;
        }
        .admin-topbar .admin-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .admin-topbar .btn-admin {
            border: none;
            border-radius: 12px;
            padding: 12px 18px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-weight: 700;
            background: #0f172a;
            color: #fff;
            text-decoration: none;
        }
        .admin-card-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 18px;
            margin-bottom: 28px;
        }
        .admin-card {
            background: #ffffff;
            border-radius: 20px;
            padding: 22px;
            box-shadow: 0 18px 45px rgba(15, 23, 42, 0.06);
        }
        .admin-card h2 {
            margin: 0 0 8px;
            font-size: 18px;
            font-weight: 700;
        }
        .admin-card p {
            margin: 0;
            color: #475569;
            line-height: 1.6;
        }
        .admin-card .admin-card-value {
            margin-top: 18px;
            font-size: 32px;
            font-weight: 800;
            color: #0f172a;
        }
        .flash-message {
            margin-bottom: 20px;
            border-radius: 14px;
            padding: 16px 20px;
            box-shadow: 0 14px 30px rgba(15, 23, 42, 0.08);
        }
        .flash-success { background: #ecfdf5; color: #166534; }
        .flash-error { background: #ffe4e6; color: #991b1b; }
        @media (max-width: 920px) {
            .admin-shell { grid-template-columns: 1fr; }
            .admin-sidebar { flex-direction: row; overflow-x: auto; gap: 24px; padding: 18px; }
            .admin-main { padding: 20px; }
        }
    </style>
</head>
<body class="admin-body">
    <div class="admin-shell">
        <aside class="admin-sidebar">
            <div class="admin-brand">
                <img src="../assets/logo_black.png" alt="Terra Invest admin logo">
                <div>
                    <div class="admin-brand-title">Terra Invest Admin</div>
                    <div style="font-size: 12px; color: #94a3b8;">Management System</div>
                </div>
            </div>
            <nav class="admin-nav" aria-label="Admin navigation">
                <a href="dashboard.php" class="active">Dashboard</a>
                <a href="properties.php">Properties</a>
                <a href="inquiries.php">Inquiries</a>
                <a href="messages.php">Messages</a>
                <a href="users.php">Users</a>
                <a href="logout.php" class="btn-admin">Logout</a>
            </nav>
        </aside>
        <main class="admin-main">
            <header class="admin-topbar">
                <div>
                    <h1><?php echo esc($pageTitle ?? 'Admin Dashboard'); ?></h1>
                    <p style="margin: 6px 0 0; color: #64748b;">Welcome back, <?php echo esc(getCurrentAdminName()); ?>.</p>
                </div>
                <div class="admin-actions">
                    <a href="dashboard.php" class="btn-admin">Overview</a>
                </div>
            </header>

            <?php if ($flash): ?>
                <div class="flash-message flash-<?php echo esc($flash['type']); ?>">
                    <?php echo esc($flash['message']); ?>
                </div>
            <?php endif; ?>
