<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requireAdminLogin();
$adminPageTitle = $adminPageTitle ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php echo csrfMetaTag(); ?>
    <title><?php echo esc($adminPageTitle); ?> | Terra Invest Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/search.css">
    <link rel="stylesheet" href="../assets/css/app.css">
</head>
<body class="app-body">
<header class="search-nav app-nav">
    <div class="left">
        <a href="dashboard.php" class="brand-link"><img src="../assets/logo_black.png" alt="Terra Invest logo" class="logo"><span>Admin CRM</span></a>
    </div>
    <div class="nav-actions">
        <a class="secondary-nav-link" href="dashboard.php">Dashboard</a>
        <a class="secondary-nav-link" href="properties.php">Properties</a>
        <a class="secondary-nav-link" href="inquiries.php">Inquiries</a>
        <a class="secondary-nav-link" href="conversations.php">Conversations</a>
        <a class="secondary-nav-link" href="users.php">Users</a>
        <a class="secondary-nav-link" href="analytics.php">Reports</a>
        <a class="secondary-nav-link" href="logout.php">Logout</a>
    </div>
</header>
<?php if ($flash = getFlash()): ?>
    <div class="flash-message flash-<?php echo esc($flash['type']); ?>"><?php echo esc($flash['message']); ?></div>
<?php endif; ?>
