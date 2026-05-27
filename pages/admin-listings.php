<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requireAdmin('../search.php');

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

    redirectTo('pages/admin-listings.php');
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
