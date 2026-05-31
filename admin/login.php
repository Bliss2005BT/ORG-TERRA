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
</head>
<body class="admin-login-body">
    <main class="admin-login-shell" aria-labelledby="admin-login-title">
        <section class="admin-login-panel">
            <div class="admin-login-brand">
                <img src="../assets/logo_black.png" alt="Terra Invest logo">
                <span>Terra Invest Admin</span>
            </div>
            <p class="admin-login-kicker">Secure management portal</p>
            <h1 id="admin-login-title">Welcome back</h1>
            <p class="admin-login-copy">Sign in with your admin credentials to review listings, inquiries, messages, and user activity.</p>
            <?php if ($adminLoginError !== ''): ?>
                <div class="admin-login-error" role="alert"><?php echo esc($adminLoginError); ?></div>
            <?php endif; ?>
            <form method="post" class="admin-login-form" autocomplete="off">
                <div class="admin-login-field">
                    <label for="admin-username">Admin Email</label>
                    <input id="admin-username" type="email" name="admin_username" placeholder="terrainverst@gmail.com" autocomplete="username" required autofocus>
                </div>
                <div class="admin-login-field">
                    <label for="admin-password">Password</label>
                    <input id="admin-password" type="password" name="admin_password" placeholder="Enter admin password" autocomplete="current-password" required>
                </div>
                <button type="submit">Sign in to Dashboard</button>
            </form>
            <p class="admin-login-support">Authorized Terra Invest staff only.</p>
        </section>
    </main>
</body>
</html>
