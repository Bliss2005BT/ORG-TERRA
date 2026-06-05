<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requireAdminLogin();

function resolveContactInquiryTableName(mysqli $conn): ?string
{
    foreach (['contact_inquiries', 'contact_inquiry'] as $candidate) {
        $result = $conn->query("SHOW TABLES LIKE '" . $conn->real_escape_string($candidate) . "'");
        if ($result instanceof mysqli_result && $result->num_rows > 0) {
            $result->free();
            return $candidate;
        }

        if ($result instanceof mysqli_result) {
            $result->free();
        }
    }

    return null;
}

$source = requestString($_GET, 'source');
$inquiryId = (int) requestString($_GET, 'id');
if ($inquiryId <= 0) {
    setFlash('error', 'Inquiry not found.');
    redirectTo('inquiries.php');
}

$contactTable = '';
$conn = getDBConnection();
ensureConversationTables($conn);
if ($source === 'contact') {
    $contactTable = resolveContactInquiryTableName($conn);
    if ($contactTable === null) {
        closeDBConnection($conn);
        setFlash('error', 'Inquiry not found.');
        redirectTo('inquiries.php');
    }

    $sql = "SELECT ci.id AS inquiry_id, 'contact' AS source, ci.name AS user_name, ci.email AS user_email,
                   ci.subject, ci.message, 'pending' AS status, ci.created_at,
                   COALESCE(l.title, '') AS property_title, COALESCE(l.location, '') AS property_location
            FROM {$contactTable} ci
            LEFT JOIN listings l ON l.id = ci.listing_id
            WHERE ci.id = ?
            LIMIT 1";
} else {
    $sql = "SELECT i.inquiry_id, 'internal' AS source, i.user_id, u.name AS user_name, u.email AS user_email,
                   l.title AS property_title, l.location AS property_location, i.message, i.status, i.created_at
            FROM inquiries i
            INNER JOIN users u ON u.id = i.user_id
            INNER JOIN listings l ON l.id = i.property_id
            WHERE i.inquiry_id = ?
            LIMIT 1";
}

$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $inquiryId);
$stmt->execute();
$inquiry = fetchStatementRow($stmt);
$stmt->close();
closeDBConnection($conn);

if (!$inquiry) {
    setFlash('error', 'Inquiry not found.');
    redirectTo('inquiries.php');
}

$replyMessage = '';
$replyErrors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();
    $action = requestString($_POST, 'action');
    
    if ($action === 'update_status') {
        $newStatus = normalizeConversationStatus(requestString($_POST, 'status'));
        $conn = getDBConnection();
        $stmt = $conn->prepare('UPDATE inquiries SET status = ? WHERE inquiry_id = ?');
        $stmt->bind_param('si', $newStatus, $inquiryId);
        $stmt->execute();
        $stmt->close();
        closeDBConnection($conn);
        
        setFlash('success', 'Inquiry status updated.');
        redirectTo('inquiry-detail.php?id=' . $inquiryId . ($source === 'contact' ? '&source=contact' : ''));
    }
}

$adminPageTitle = 'Inquiry Detail';
require_once __DIR__ . '/_header.php';
?>

<main class="detail-container">
    <section class="admin-card">
        <div class="admin-card-heading">
            <div>
                <p class="admin-section-kicker">Inquiry #<?php echo (int) $inquiry['inquiry_id']; ?></p>
                <h2><?php echo esc($inquiry['property_title'] ?: (string) ($inquiry['subject'] ?? 'Contact Inquiry')); ?></h2>
                <?php if (!empty($inquiry['subject'])): ?>
                    <p class="admin-muted">Subject: <?php echo esc($inquiry['subject']); ?></p>
                <?php endif; ?>
                <p class="admin-muted"><?php echo esc($inquiry['property_location']); ?></p>
            </div>
            <div>
                <?php if ($inquiry['source'] !== 'contact'): ?>
                    <form method="post" style="display: inline;">
                        <?php echo csrfInput(); ?>
                        <input type="hidden" name="action" value="update_status">
                        <fieldset style="display:flex; gap:12px; align-items:center; margin:0;">
                            <legend style="font-weight:600; margin-right:10px;">Conversation Status:</legend>
                            <label style="display:flex; align-items:center; gap:6px;">
                                <input type="radio" name="status" value="pending" <?php echo $inquiry['status'] !== 'closed' ? 'checked' : ''; ?>> Pending
                            </label>
                            <label style="display:flex; align-items:center; gap:6px;">
                                <input type="radio" name="status" value="closed" <?php echo $inquiry['status'] === 'closed' ? 'checked' : ''; ?>> Closed
                            </label>
                            <button type="submit" class="btn-outline">Update</button>
                        </fieldset>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <div style="margin: 20px 0; padding: 15px; background: #f5f5f5; border-radius: 4px;">
            <p><strong>From:</strong> <?php echo esc($inquiry['user_name']); ?> (<?php echo esc($inquiry['user_email']); ?>)</p>
            <p><strong>Date:</strong> <?php echo esc(formatDisplayDate($inquiry['created_at'], 'd M Y H:i')); ?></p>
            <p><strong>Status:</strong> <span class="admin-status-badge status-<?php echo esc(str_replace('_', '-', $inquiry['status'])); ?>"><?php echo esc(getConversationStatusLabel($inquiry['status'])); ?></span></p>
        </div>

        <div style="margin: 20px 0; padding: 15px; background: #f9f9f9; border-left: 4px solid #007bff; border-radius: 4px;">
            <h3 style="margin-top: 0;">Original Inquiry:</h3>
            <p><?php echo esc($inquiry['message']); ?></p>
        </div>

        <a href="inquiries.php" class="btn-outline" style="margin-top: 20px; display: inline-block;">Back to Inquiries</a>
    </section>
</main>

<?php require_once __DIR__ . '/_footer.php'; ?>
