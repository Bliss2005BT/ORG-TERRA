<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requireAdmin();

$pageTitle = 'Properties';
$conn = getDBConnection();
$stmt = $conn->prepare(
    'SELECT l.id, l.title, l.price, l.location, l.property_type, l.created_at, u.name AS seller_name
     FROM listings l
     INNER JOIN users u ON u.id = l.user_id
     ORDER BY l.created_at DESC'
);
$stmt->execute();
$listings = fetchStatementRows($stmt);
$stmt->close();
closeDBConnection($conn);
?>
<?php require_once __DIR__ . '/../includes/admin_header.php'; ?>
    <section class="admin-card admin-card-grid">
        <div style="grid-column: 1 / -1;">
            <h2>Manage Properties</h2>
            <p>Review property details, owner information, and recent uploads.</p>
            <div style="overflow-x:auto; margin-top:18px;">
                <table style="width:100%; border-collapse: collapse;">
                    <thead>
                        <tr style="text-align:left; color:#475569; font-size:14px; border-bottom:1px solid rgba(15,23,42,0.08);">
                            <th style="padding:12px 10px;">Title</th>
                            <th style="padding:12px 10px;">Type</th>
                            <th style="padding:12px 10px;">Price</th>
                            <th style="padding:12px 10px;">Owner</th>
                            <th style="padding:12px 10px;">Uploaded</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($listings as $listing): ?>
                            <tr>
                                <td style="padding:12px 10px; font-weight:600;"><?php echo esc($listing['title']); ?></td>
                                <td style="padding:12px 10px;"><?php echo esc($listing['property_type']); ?></td>
                                <td style="padding:12px 10px;">Rs. <?php echo esc(number_format((float) $listing['price'], 0)); ?></td>
                                <td style="padding:12px 10px;"><?php echo esc($listing['seller_name']); ?></td>
                                <td style="padding:12px 10px;"><?php echo esc(date('d M Y', strtotime($listing['created_at']))); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($listings)): ?>
                            <tr><td colspan="5" style="padding:18px 10px; color:#64748b;">No properties available.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
