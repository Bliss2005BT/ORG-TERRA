<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requireAdmin();

$pageTitle = 'Inquiries';
$statusFilter = trim((string) requestString($_GET, 'status'));
$listingFilter = (int) requestString($_GET, 'listing_id');

$conn = getDBConnection();
$query = 'SELECT c.id, c.status, c.updated_at, l.title AS property_title, l.images AS property_images, u.name AS user_name
          FROM conversations c
          INNER JOIN listings l ON l.id = c.listing_id
          INNER JOIN users u ON u.id = c.user_id
          WHERE 1=1';
$params = [];
$types = '';

if ($statusFilter !== '') {
    $query .= ' AND c.status = ?';
    $types .= 's';
    $params[] = $statusFilter;
}

if ($listingFilter > 0) {
    $query .= ' AND c.listing_id = ?';
    $types .= 'i';
    $params[] = $listingFilter;
}

$query .= ' ORDER BY c.updated_at DESC';
$stmt = $conn->prepare($query);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$conversations = fetchStatementRows($stmt);
$stmt->close();
closeDBConnection($conn);
?>
<?php require_once __DIR__ . '/../includes/admin_header.php'; ?>
    <section class="admin-card admin-card-grid">
        <div style="grid-column: 1 / -1;">
            <h2>Property Inquiries</h2>
            <p>Filter and manage inbound property inquiry threads.</p>
            <form method="get" style="display:flex; gap:12px; flex-wrap:wrap; margin:18px 0 0;">
                <select name="status" style="padding:12px 14px; border-radius:12px; border:1px solid #cbd5e1; background:#fff; color:#0f172a;">
                    <option value="">All statuses</option>
                    <option value="open"<?php echo $statusFilter === 'open' ? ' selected' : ''; ?>>Open</option>
                    <option value="resolved"<?php echo $statusFilter === 'resolved' ? ' selected' : ''; ?>>Resolved</option>
                </select>
                <input type="number" name="listing_id" placeholder="Listing ID" value="<?php echo esc((string) $listingFilter); ?>" style="padding:12px 14px; border-radius:12px; border:1px solid #cbd5e1; width:140px;">
                <button type="submit" class="btn-admin">Apply</button>
            </form>
            <div style="overflow-x:auto; margin-top:22px;">
                <table style="width:100%; border-collapse: collapse;">
                    <thead>
                        <tr style="text-align:left; color:#475569; font-size:14px; border-bottom:1px solid rgba(15,23,42,0.08);">
                            <th style="padding:12px 10px;">Conversation</th>
                            <th style="padding:12px 10px;">User</th>
                            <th style="padding:12px 10px;">Status</th>
                            <th style="padding:12px 10px;">Updated</th>
                            <th style="padding:12px 10px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($conversations as $conversation): ?>
                            <tr>
                                <td style="padding:12px 10px; font-weight:600;">
                                    <?php echo esc($conversation['property_title']); ?>
                                </td>
                                <td style="padding:12px 10px;">
                                    <?php echo esc($conversation['user_name']); ?>
                                </td>
                                <td style="padding:12px 10px;">
                                    <?php echo esc(ucfirst($conversation['status'])); ?>
                                </td>
                                <td style="padding:12px 10px;">
                                    <?php echo esc(date('d M Y H:i', strtotime($conversation['updated_at']))); ?>
                                </td>
                                <td style="padding:12px 10px;"><a href="inquiry_chat.php?conversation_id=<?php echo (int) $conversation['id']; ?>" class="btn-admin">Open</a></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($conversations)): ?>
                            <tr><td colspan="5" style="padding:18px 10px; color:#64748b;">No inquiries match this filter.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
