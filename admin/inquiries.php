<?php declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
requireAdminLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && requestString($_POST, 'action') === 'delete_inquiry') {
    requireValidCsrfToken();
    $deleteId = (int) requestString($_POST, 'inquiry_id');
    $source = requestString($_POST, 'source');
    if ($deleteId > 0) {
        $conn = getDBConnection();
        if ($source === 'contact') {
            $stmt = $conn->prepare('DELETE FROM contact_inquiries WHERE id = ? LIMIT 1');
        } else {
            $stmt = $conn->prepare('DELETE FROM inquiries WHERE inquiry_id = ? LIMIT 1');
        }
        $stmt->bind_param('i', $deleteId);
        $stmt->execute();
        $deleted = $stmt->affected_rows > 0;
        $stmt->close();
        closeDBConnection($conn);

        if ($deleted) {
            setFlash('success', 'Inquiry deleted successfully.');
        } else {
            setFlash('error', 'Inquiry could not be deleted.');
        }
    } else {
        setFlash('error', 'Invalid inquiry selected for deletion.');
    }
    redirectTo('inquiries.php');
}

$adminPageTitle='Inquiry Management'; $status=requestString($_GET,'status'); $rows=getAdminInquiryRows($status); require_once __DIR__.'/_header.php'; ?>
<main class="detail-container"><section class="admin-card"><div class="admin-card-heading"><div><p class="admin-section-kicker">Inquiry Management</p><h2>Manage inquiries by marking them pending or closed.</h2></div><div><a href="inquiries.php">All</a> · <a href="?status=pending">Pending</a> · <a href="?status=closed">Closed</a></div></div><div class="admin-table-wrap"><table class="admin-data-table"><thead><tr><th>User</th><th>Property</th><th>Message</th><th>Status</th><th>Created</th><th>Action</th></tr></thead><tbody><?php foreach($rows as $row): ?><tr><td><?php echo esc($row['user_name']); ?><br><span class="admin-muted"><?php echo esc($row['user_email']); ?></span><?php if ($row['source'] === 'contact'): ?><br><span class="admin-muted">Contact form</span><?php endif; ?></td><td><?php echo esc($row['property_title']); ?><br><span class="admin-muted"><?php echo esc($row['property_location']); ?></span></td><td><?php echo esc(textExcerpt((string)$row['message'],90)); ?></td><td><span class="admin-status-badge status-<?php echo esc(str_replace('_','-',(string)$row['status'])); ?>"><?php echo esc(getConversationStatusLabel((string)$row['status'])); ?></span></td><td><?php echo esc(formatDisplayDate((string)$row['created_at'],'d M Y H:i')); ?></td><td><div style="display:flex; gap:6px; flex-wrap:wrap;"><a href="inquiry-detail.php?id=<?php echo (int)$row['inquiry_id']; ?>&source=<?php echo esc($row['source']); ?>" class="btn-outline" style="font-size: 12px; padding: 4px 8px;">View</a><form method="post" style="margin:0; display:inline;" onsubmit="return confirm('Delete this inquiry? This cannot be undone.');"><?php echo csrfInput(); ?><input type="hidden" name="action" value="delete_inquiry"><input type="hidden" name="source" value="<?php echo esc($row['source']); ?>"><input type="hidden" name="inquiry_id" value="<?php echo (int)$row['inquiry_id']; ?>"><button type="submit" class="btn-outline" style="font-size: 12px; padding: 4px 8px; background:#fcebea; border-color:#f5c6cb; color:#a94442;">Delete</button></form></div></td></tr><?php endforeach; ?><?php if(!$rows): ?><tr><td colspan="6" class="admin-empty-row">No inquiries found.</td></tr><?php endif; ?></tbody></table></div></section></main><?php require_once __DIR__.'/_footer.php'; ?>
