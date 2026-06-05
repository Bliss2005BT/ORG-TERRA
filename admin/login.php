<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

if (isAdminLoggedIn()) {
    redirectTo('dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isValidCsrfToken()) {
        $error = 'Your session expired. Refresh and try again.';
    }

    $email = strtolower(trim(requestString($_POST, 'email')));
    $password = requestString($_POST, 'password');

    if ($error === '') {
        try {
            $admin = authenticateAdminCredentials($email, $password);
        } catch (Throwable $exception) {
            error_log('Admin login failed: ' . $exception->getMessage());
            $error = 'Unable to sign in right now. Please try again.';
            $admin = null;
        }

        if ($admin) {
            setAuthenticatedAdmin($admin);
            redirectTo('dashboard.php');
        }

        if ($error === '') {
            $error = 'Invalid admin email or password.';
        }
    }
}

$adminPageTitle = 'Admin Login';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | Terra Invest</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../assets/css/app.css">
    <style>
        body {
            min-height: 100vh;
            display: grid;
            place-items: center;
            background: #f2f0f0;
            padding: 24px;
        }

        .admin-login-shell {
            width: min(460px, 100%);
            background: #ffffff;
            border-radius: 28px;
            border: 1px solid rgba(15, 23, 42, 0.08);
            box-shadow: 0 28px 60px rgba(15, 23, 42, 0.12);
            overflow: hidden;
        }

        .admin-login-panel {
            padding: 38px 32px;
            display: grid;
            gap: 22px;
        }

        .admin-login-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            font-family: 'Montserrat', sans-serif;
            font-weight: 800;
            color: #0f172a;
            font-size: 1.15rem;
        }

        .admin-login-brand span {
            width: 38px;
            height: 38px;
            display: grid;
            place-items: center;
            border-radius: 14px;
            background: #0f172a;
            color: #fff;
            font-size: 1rem;
        }

        .admin-login-kicker {
            margin: 0;
            color: #0f766e;
            font-size: 0.78rem;
            font-weight: 800;
            letter-spacing: 0.12em;
            text-transform: uppercase;
        }

        .admin-login-panel h1 {
            margin: 0;
            font-family: 'Montserrat', sans-serif;
            font-size: 2rem;
            color: #0f172a;
            line-height: 1.05;
        }

        .admin-login-copy {
            margin: 0;
            color: #475569;
            line-height: 1.7;
        }

        .admin-login-error {
            padding: 14px 16px;
            border-radius: 14px;
            background: #fee2e2;
            color: #991b1b;
            font-weight: 700;
        }

        .admin-login-form {
            display: grid;
            gap: 16px;
        }

        .admin-login-field {
            display: grid;
            gap: 8px;
        }

        .admin-login-field label {
            color: #334155;
            font-weight: 700;
        }

        .admin-login-field input {
            width: 100%;
            min-height: 54px;
            padding: 0 16px;
            border: 1px solid rgba(15, 23, 42, 0.12);
            border-radius: 14px;
            background: #f8fafc;
            color: #0f172a;
            font: inherit;
        }

        .admin-login-field input:focus {
            border-color: #0f766e;
            outline: 3px solid rgba(15, 118, 110, 0.16);
            background: #fff;
        }

        .admin-login-form button {
            min-height: 54px;
            border: none;
            border-radius: 14px;
            background: #0f172a;
            color: #fff;
            font: inherit;
            font-weight: 800;
            cursor: pointer;
            transition: transform 0.18s ease, box-shadow 0.18s ease, background 0.18s ease;
            box-shadow: 0 16px 30px rgba(15, 23, 42, 0.16);
        }

        .admin-login-form button:hover {
            transform: translateY(-1px);
            background: #111827;
            box-shadow: 0 20px 36px rgba(15, 23, 42, 0.22);
        }

        .admin-login-support {
            padding-top: 18px;
            border-top: 1px solid rgba(15, 23, 42, 0.08);
            color: #64748b;
            font-size: 0.95rem;
            font-weight: 700;
        }

        .admin-creds {
            font-size: 0.94rem;
            color: #475569;
            line-height: 1.65;
        }

        @media (max-width: 580px) {
            .admin-login-panel {
                padding: 28px 20px;
            }

            .admin-login-panel h1 {
                font-size: 1.8rem;
            }
        }
    </style>
</head>
<body>
    <main class="admin-login-shell">
        <section class="admin-login-panel">
            <div class="admin-login-brand">
                <span>T</span>
                Terra Invest Admin
            </div>
            <p class="admin-login-kicker">Administrator Access</p>
            <h1>Sign in</h1>
            <p class="admin-login-copy">Admin credentials are separate from user accounts. Use the fields below to access the admin dashboard.</p>

            <?php if ($error !== ''): ?>
                <div class="admin-login-error"><?php echo esc($error); ?></div>
            <?php endif; ?>

            <form class="admin-login-form" method="post" id="admin-login-form" novalidate>
                <?php echo csrfInput(); ?>
                <div class="admin-login-field">
                    <label for="email">Admin Email</label>
                    <input id="email" name="email" type="email" placeholder="Enter email" required>
                </div>

                <div class="admin-login-field">
                    <label for="password">Password</label>
                    <input id="password" name="password" type="password" placeholder="Enter password" required>
                </div>

                <button type="submit">Sign in</button>
            </form>
        </section>
    </main>

    <script>
        document.getElementById('admin-login-form').addEventListener('submit', function (event) {
            var email = document.getElementById('email').value.trim();
            var password = document.getElementById('password').value;
            var emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

            if (!emailPattern.test(email)) {
                event.preventDefault();
                alert('Please enter a valid admin email.');
                return;
            }

            if (password.length < 8) {
                event.preventDefault();
                alert('Password must be at least 8 characters long.');
            }
        });
    </script>
</body>
</html>
