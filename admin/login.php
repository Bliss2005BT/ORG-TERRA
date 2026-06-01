<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

if (isAdminLoggedIn()) {
    redirectTo('dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isValidCsrfToken()) {
        $error = 'Your session expired. Please refresh and try again.';
    } else {
    $email = strtolower(trim(requestString($_POST, 'email')));
    $password = requestString($_POST, 'password');

    try {
        $conn = getDBConnection();
        ensureAdminTables($conn);
        $stmt = $conn->prepare('SELECT admin_id, name, email, password FROM admins WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $admin = fetchStatementRow($stmt);
        $stmt->close();
        closeDBConnection($conn);

        if ($admin && password_verify($password, (string) $admin['password'])) {
            setAuthenticatedAdmin($admin);
            redirectTo('dashboard.php');
        }
        $error = 'Invalid admin email or password.';
    } catch (Throwable $exception) {
        error_log('Admin login failed: ' . $exception->getMessage());
        $error = 'Unable to sign in right now. Confirm the SQL setup has been imported.';
    }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <?php echo csrfMetaTag(); ?>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | Terra Invest Co.</title>
    <link rel="stylesheet" href="../assets/css/app.css">
</head>
<body class="admin-login-body">
    <main class="admin-login-shell">
        <section class="admin-login-panel">
            <div class="admin-login-brand"><img src="../assets/logo_black.png" alt="Terra Invest"><span>Terra Invest Co.</span></div>
            <p class="admin-login-kicker">Admin Environment</p>
            <h1>Sign in to manage properties, inquiries, users, and conversations.</h1>
            <?php if ($error !== ''): ?><div class="admin-login-error"><?php echo esc($error); ?></div><?php endif; ?>
            <form method="post" class="admin-login-form">
                <?php echo csrfInput(); ?>
                <div class="admin-login-field"><label for="email">Email</label><input id="email" type="email" name="email" required></div>
                <div class="admin-login-field"><label for="password">Password</label><input id="password" type="password" name="password" required></div>
                <button type="submit">Open Admin Dashboard</button>
            </form>
            <p class="admin-login-support">Create admin accounts from <code>database/terra_invest_schema.sql</code>.</p>
        </section>
    </main>
</body>
</html>
