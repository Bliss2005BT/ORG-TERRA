<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requireAdmin();

$pageTitle = 'Admin Dashboard';

$conn = getDBConnection();
$stmt = $conn->prepare('SELECT COUNT(*) AS total FROM listings');
$stmt->execute();
$listingCount = (int) (fetchStatementRow($stmt)['total'] ?? 0);
$stmt->close();

$stmt = $conn->prepare('SELECT COUNT(*) AS total FROM users');
$stmt->execute();
$userCount = (int) (fetchStatementRow($stmt)['total'] ?? 0);
$stmt->close();

$inquiryCount = 0;
try {
    $stmt = $conn->prepare('SELECT COUNT(*) AS total FROM contact_inquiry');
    $stmt->execute();
    $inquiryCount = (int) (fetchStatementRow($stmt)['total'] ?? 0);
    $stmt->close();
} catch (Throwable $throwable) {
    error_log('Unable to count contact_inquiry records: ' . $throwable->getMessage());
}

$recentListingsStmt = $conn->prepare(
    'SELECT id, title, price, location, created_at FROM listings ORDER BY created_at DESC LIMIT 5'
);
$recentListingsStmt->execute();
$recentListings = fetchStatementRows($recentListingsStmt);
$recentListingsStmt->close();
closeDBConnection($conn);
?>
<?php require_once __DIR__ . '/../includes/admin_header.php'; ?>
    <section class="admin-card-grid">
        <article class="admin-card">
            <h2>Properties</h2>
            <p>Total published properties in the marketplace.</p>
            <div class="admin-card-value"><?php echo esc((string) $listingCount); ?></div>
        </article>
        <article class="admin-card">
            <h2>Users</h2>
            <p>Active user accounts registered in the platform.</p>
            <div class="admin-card-value"><?php echo esc((string) $userCount); ?></div>
        </article>
        <article class="admin-card">
            <h2>Inquiries</h2>
            <p>Property inquiries submitted through the contact form.</p>
            <div class="admin-card-value"><?php echo esc((string) $inquiryCount); ?></div>
        </article>
    </section>

    <section class="admin-card admin-card-grid">
        <div style="grid-column: 1 / -1;">
            <h2>Latest listings</h2>
            <div style="overflow-x:auto;">
                <table style="width:100%; border-collapse: collapse; margin-top: 14px;">
                    <thead>
                        <tr style="text-align:left; color:#475569; font-size:14px; border-bottom:1px solid rgba(15,23,42,0.08);">
                            <th style="padding:12px 10px;">Title</th>
                            <th style="padding:12px 10px;">Location</th>
                            <th style="padding:12px 10px;">Price</th>
                            <th style="padding:12px 10px;">Listed</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentListings as $listing): ?>
                            <tr>
                                <td style="padding:12px 10px; font-weight:600;"><?php echo esc($listing['title']); ?></td>
                                <td style="padding:12px 10px;"><?php echo esc($listing['location']); ?></td>
                                <td style="padding:12px 10px;">Rs. <?php echo esc(number_format((float) $listing['price'], 0)); ?></td>
                                <td style="padding:12px 10px;"><?php echo esc(date('d M Y', strtotime($listing['created_at']))); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($recentListings)): ?>
                            <tr><td colspan="4" style="padding:18px 10px; color:#64748b;">No listings found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
