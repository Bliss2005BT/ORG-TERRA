<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

if (isAdminAuthenticated()) {
    redirectTo('dashboard.php');
}

$adminLoginError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $adminUsername = requestString($_POST, 'admin_username');
    $adminPassword = requestString($_POST, 'admin_password');

    if (authenticateAdminPanel($adminUsername, $adminPassword)) {
        setAdminAuthenticated(ADMIN_PANEL_USER_ID, ADMIN_PANEL_USERNAME);
        setFlash('success', 'Admin login successful.');
        redirectTo('dashboard.php');
    }

    $adminLoginError = 'Invalid admin username or password.';
}

$pageTitle = 'Admin Login';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo esc($pageTitle); ?> | <?php echo esc(APP_NAME); ?></title>
    <link rel="icon" type="image/png" href="../assets/web icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/app.css">
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: linear-gradient(135deg, #09131b 0%, #0f172a 65%); color: #f8fafc; font-family: 'Inter', Arial, sans-serif; }
        .admin-login-shell { width: min(100%, 520px); padding: 32px; border-radius: 24px; background: rgba(15, 23, 42, 0.94); box-shadow: 0 28px 80px rgba(0, 0, 0, 0.28); }
        .admin-login-shell h1 { margin: 0 0 12px; font-size: 32px; letter-spacing: -0.03em; }
        .admin-login-shell p { margin: 0 0 20px; color: #cbd5e1; line-height: 1.6; }
        .admin-login-form { display: grid; gap: 16px; }
        .admin-login-form label { font-size: 14px; font-weight: 700; color: #e2e8f0; }
        .admin-login-form input { width: 100%; min-height: 50px; border: 1px solid rgba(226, 232, 240, 0.16); border-radius: 12px; padding: 0 14px; background: rgba(255,255,255,0.06); color: #f8fafc; }
        .admin-login-form input:focus { outline: 2px solid rgba(15, 118, 110, 0.7); }
        .admin-login-form button { min-height: 52px; border: none; border-radius: 14px; background: #0f766e; color: #fff; font-weight: 700; cursor: pointer; }
        .admin-login-error { padding: 14px 16px; border-radius: 14px; background: #fef2f2; color: #991b1b; }
    </style>
</head>
<body>
    <article class="admin-login-shell">
        <h1>Admin Sign In</h1>
        <p>Use your dedicated admin credentials to access the management console.</p>
        <?php if ($adminLoginError !== ''): ?>
            <div class="admin-login-error" role="alert"><?php echo esc($adminLoginError); ?></div>
        <?php endif; ?>
        <form method="post" class="admin-login-form" autocomplete="off">
            <label for="admin-username">Admin Email</label>
            <input id="admin-username" type="email" name="admin_username" autocomplete="username" required autofocus>
            <label for="admin-password">Password</label>
            <input id="admin-password" type="password" name="admin_password" autocomplete="current-password" required>
            <button type="submit">Sign In</button>
        </form>
    </article>
</body>
</html>
