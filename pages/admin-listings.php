<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$adminLoginError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && requestString($_POST, 'action') === 'admin_login') {
    $adminUsername = requestString($_POST, 'admin_username');
    $adminPassword = requestString($_POST, 'admin_password');

    if (authenticateAdminPanel($adminUsername, $adminPassword)) {
        setAdminPanelAuthenticated();
        setFlash('success', 'Admin login successful.');
        redirectTo('admin-listings.php');
    }

    $adminLoginError = 'Invalid admin username or password.';
}

if (!canAccessAdminPanel()) {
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
    <link rel="stylesheet" href="../assets/css/app.css?v=admin-login-2">
    <style>
        * { box-sizing: border-box; }
        html, body { margin: 0; min-height: 100%; }
        body.admin-login-body {
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 32px 18px;
            color: #0f172a;
            font-family: 'Inter', Arial, sans-serif;
            background:
                linear-gradient(115deg, rgba(15, 23, 42, 0.82), rgba(15, 118, 110, 0.42)),
                url('../assets/farm-5836815_1920.jpg') center/cover no-repeat;
        }
        .admin-login-shell {
            width: min(100%, 980px);
            display: grid;
            grid-template-columns: minmax(0, 1fr) 430px;
            align-items: stretch;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.24);
            border-radius: 24px;
            background: rgba(255, 255, 255, 0.14);
            box-shadow: 0 34px 90px rgba(2, 6, 23, 0.34);
            backdrop-filter: blur(16px);
        }
        .admin-login-shell::before {
            content: "Listing Controller";
            display: flex;
            align-items: end;
            min-height: 560px;
            padding: 36px;
            color: #fff;
            font-family: 'Montserrat', Arial, sans-serif;
            font-size: clamp(34px, 5vw, 62px);
            font-weight: 800;
            line-height: 0.98;
            text-shadow: 0 18px 44px rgba(0, 0, 0, 0.32);
        }
        .admin-login-panel {
            width: 100%;
            padding: 38px;
            background: rgba(255, 255, 255, 0.97);
        }
        .admin-login-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 34px;
            font-family: 'Montserrat', Arial, sans-serif;
            font-size: 17px;
            font-weight: 800;
        }
        .admin-login-brand img {
            width: 42px;
            height: 42px;
            object-fit: contain;
            flex: 0 0 auto;
        }
        .admin-login-kicker {
            margin: 0 0 8px;
            color: #0f766e;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }
        .admin-login-panel h1 {
            margin: 0;
            font-family: 'Montserrat', Arial, sans-serif;
            font-size: 34px;
            line-height: 1.05;
        }
        .admin-login-copy {
            margin: 10px 0 24px;
            color: #64748b;
            line-height: 1.55;
        }
        .admin-login-error {
            margin: 0 0 16px;
            padding: 12px 14px;
            border-radius: 10px;
            background: #fee2e2;
            color: #991b1b;
            font-weight: 700;
        }
        .admin-login-form {
            display: grid;
            gap: 11px;
        }
        .admin-login-form label {
            color: #334155;
            font-weight: 700;
        }
        .admin-login-form input {
            width: 100%;
            min-height: 52px;
            padding: 0 16px;
            border: 1px solid rgba(15, 23, 42, 0.12);
            border-radius: 12px;
            font: inherit;
            background: #f8fafc;
            color: #0f172a;
            transition: border-color 0.18s ease, box-shadow 0.18s ease, background 0.18s ease;
        }
        .admin-login-form input:focus {
            border-color: #0f766e;
            background: #fff;
            outline: 3px solid rgba(15, 118, 110, 0.16);
        }
        .admin-login-form button {
            min-height: 52px;
            margin-top: 12px;
            border: 0;
            border-radius: 12px;
            background: #000;
            color: #fff;
            font: inherit;
            font-weight: 800;
            cursor: pointer;
            box-shadow: 0 16px 30px rgba(0, 0, 0, 0.18);
            transition: transform 0.18s ease, box-shadow 0.18s ease;
        }
        .admin-login-form button:hover {
            transform: translateY(-1px);
            background: #171717;
            box-shadow: 0 20px 36px rgba(0, 0, 0, 0.24);
        }
        @media (max-width: 780px) {
            body.admin-login-body { padding: 18px; }
            .admin-login-shell { grid-template-columns: 1fr; }
            .admin-login-shell::before {
                min-height: 170px;
                padding: 26px;
                font-size: 38px;
            }
            .admin-login-panel { padding: 28px 22px; }
            .admin-login-brand { margin-bottom: 24px; }
        }
    </style>
</head>
<body class="app-body admin-login-body">
    <main class="admin-login-shell">
        <section class="admin-login-panel" aria-labelledby="admin-login-heading">
            <div class="admin-login-brand">
                <img src="../assets/logo_black.png" alt="Terra Invest logo">
                <span>Terra Invest Co.</span>
            </div>
            <p class="admin-login-kicker">Admin access</p>
            <h1 id="admin-login-heading">Login to continue</h1>
            <p class="admin-login-copy">Enter the admin credentials to open the listing controller.</p>

            <?php if ($adminLoginError !== ''): ?>
                <p class="admin-login-error" role="alert"><?php echo esc($adminLoginError); ?></p>
            <?php endif; ?>

            <form method="post" class="admin-login-form" autocomplete="off">
                <input type="hidden" name="action" value="admin_login">
                <label for="admin-username">Email</label>
                <input id="admin-username" type="email" name="admin_username" autocomplete="username" required autofocus>

                <label for="admin-password">Password</label>
                <input id="admin-password" type="password" name="admin_password" autocomplete="current-password" required>

                <button type="submit">Login</button>
            </form>
        </section>
    </main>
</body>
</html>
    <?php
    exit();
}

requireAdmin('admin-listings.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && requestString($_POST, 'action') === 'delete_listing') {
    $listingId = (int) requestString($_POST, 'listing_id');
    $ownerId = 0;
    if ($listingId > 0) {
        $conn = getDBConnection();
        $ownerStmt = $conn->prepare('SELECT user_id FROM listings WHERE id = ? LIMIT 1');
        $ownerStmt->bind_param('i', $listingId);
        $ownerStmt->execute();
        $row = fetchStatementRow($ownerStmt);
        $ownerStmt->close();
        closeDBConnection($conn);
        $ownerId = (int) ($row['user_id'] ?? 0);
    }

    if ($listingId > 0 && $ownerId > 0 && deleteListingForUser($listingId, $ownerId)) {
        setFlash('success', 'Listing deleted successfully.');
    } else {
        setFlash('error', 'Unable to delete listing.');
    }

    redirectTo('admin-listings.php');
}

$conn = getDBConnection();
$stmt = $conn->prepare(
    'SELECT id, user_id, title, price, area, location, property_type, description, images, created_at, subscription_type
     FROM listings
     ORDER BY created_at DESC'
);
$stmt->execute();

$listings = [];
foreach (fetchStatementRows($stmt) as $row) {
    $images = json_decode((string) ($row['images'] ?? '[]'), true);
    $row['image'] = is_array($images) ? (string) ($images[0] ?? '') : '';
    $listings[] = $row;
}
$stmt->close();
closeDBConnection($conn);

$pageTitle = 'Admin Controller';
require __DIR__ . '/../includes/header.php';
?>
<main class="page-shell admin-controller-shell">
    <section class="page-panel admin-controller-panel">
        <div class="admin-hero">
            <div>
                <p class="admin-kicker">Admin Control Center</p>
                <h1>Listing Controller</h1>
                <p class="page-subtext">Manage upload flow and review all published listings from one dedicated admin page.</p>
            </div>
            <a href="add-listing.php" class="listing-btn admin-upload-btn">Upload Listing</a>
        </div>

        <div class="admin-stats">
            <article class="admin-stat-card">
                <p>Total Listings</p>
                <strong><?php echo esc((string) count($listings)); ?></strong>
            </article>
            <article class="admin-stat-card">
                <p>Latest Module</p>
                <strong>View Listings</strong>
            </article>
            <article class="admin-stat-card">
                <p>Upload Module</p>
                <strong>Ready</strong>
            </article>
        </div>

        <div class="results-header">
            <div>
                <h2>View Listings Module</h2>
                <p><?php echo esc((string) count($listings)); ?> listing(s) available.</p>
            </div>
        </div>

        <?php if (!$listings): ?>
            <div class="empty-state">No listings available yet.</div>
        <?php else: ?>
            <div class="results-grid account-results-grid admin-results-grid">
                <?php foreach ($listings as $listing): ?>
                    <article class="listing-card" data-href="view-listing.php?id=<?php echo (int) $listing['id']; ?>" tabindex="0" role="link">
                        <?php if ($listing['image'] !== ''): ?>
                            <img src="<?php echo esc((string) $listing['image']); ?>" alt="<?php echo esc((string) $listing['title']); ?>">
                        <?php else: ?>
                            <div class="empty-thumb">No image uploaded</div>
                        <?php endif; ?>
                        <div class="listing-content">
                            <p class="listing-price"><?php echo esc(formatListingPrice((float) $listing['price'])); ?></p>
                            <p class="listing-location"><?php echo esc(formatListingLocation((string) $listing['location'])); ?></p>
                            <div class="listing-meta">
                                <span class="listing-area"><?php echo esc(formatListingArea((float) $listing['area'])); ?></span>
                                <span class="listing-type"><?php echo esc((string) $listing['property_type']); ?></span>
                            </div>
                            <p class="listing-text">Posted by user #<?php echo (int) $listing['user_id']; ?> · <?php echo esc((string) date('M d, Y', strtotime((string) $listing['created_at']))); ?></p>
                            <div class="listing-actions">
                                <a class="listing-view-btn" href="view-listing.php?id=<?php echo (int) $listing['id']; ?>">View Details</a>
                                <form method="post" class="inline-action-form" onsubmit="return confirm('Delete this listing?');">
                                    <input type="hidden" name="action" value="delete_listing">
                                    <input type="hidden" name="listing_id" value="<?php echo (int) $listing['id']; ?>">
                                    <button type="submit" class="listing-action-icon" aria-label="Delete listing" title="Delete listing">
                                        <i class="bi bi-trash3"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</main>

<style>
    .admin-controller-shell { padding-top: 8px; }
    .admin-controller-panel { border: 1px solid rgba(15, 23, 42, 0.08); }
    .admin-hero {
        display: flex; justify-content: space-between; align-items: center; gap: 16px; margin-bottom: 20px;
        padding: 20px; border-radius: 16px; background: linear-gradient(140deg, #0f172a 0%, #1e293b 100%); color: #fff;
    }
    .admin-kicker { text-transform: uppercase; letter-spacing: .08em; font-size: 12px; opacity: .85; margin-bottom: 8px; }
    .admin-upload-btn { background: #f59e0b; color: #111; font-weight: 700; }
    .admin-stats { display: grid; grid-template-columns: repeat(auto-fit,minmax(150px,1fr)); gap: 12px; margin-bottom: 18px; }
    .admin-stat-card { background: #fff; border: 1px solid rgba(15, 23, 42, 0.08); border-radius: 12px; padding: 14px; }
    .admin-stat-card p { margin: 0 0 8px; color: #64748b; font-weight: 600; font-size: 12px; }
    .admin-stat-card strong { font-size: 22px; }
</style>

<script>
    document.querySelectorAll('.listing-card').forEach((card) => {
        const href = card.dataset.href;
        if (!href) return;
        card.addEventListener('click', (event) => {
            if (event.target.closest('a, button, form')) return;
            window.location.href = href;
        });
        card.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                window.location.href = href;
            }
        });
    });
</script>
</body>
</html>
