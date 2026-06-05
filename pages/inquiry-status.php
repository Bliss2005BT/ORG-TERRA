<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$inquiryId = (int) requestString($_GET, 'id');
if ($inquiryId <= 0) {
    setFlash('error', 'Inquiry not found.');
    redirectTo('../pages/view-listing.php');
}

$conn = getDBConnection();
ensureConversationTables($conn);
$stmt = $conn->prepare(
    'SELECT i.*, u.name AS user_name, l.title AS property_title, l.location AS property_location
     FROM inquiries i
     INNER JOIN users u ON u.id = i.user_id
     INNER JOIN listings l ON l.id = i.property_id
     WHERE i.inquiry_id = ? AND i.user_id = ?
     LIMIT 1'
);
$userId = (int) getCurrentUserId();
$stmt->bind_param('ii', $inquiryId, $userId);
$stmt->execute();
$inquiry = fetchStatementRow($stmt);
$stmt->close();
closeDBConnection($conn);

if (!$inquiry) {
    setFlash('error', 'Inquiry not found.');
    redirectTo('../pages/view-listing.php');
}

$followUpMessage = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();
    $followUpMessage = normalizeText(requestString($_POST, 'follow_up_message'));
    
    if ($followUpMessage === '') {
        $errors[] = 'Enter a message.';
    }
    
    if (!$errors) {
        $conn = getDBConnection();
        $stmt = $conn->prepare(
            'UPDATE inquiries SET message = CONCAT(message, "\n\n---\nFollow-up (", NOW(), "):\n", ?) WHERE inquiry_id = ? AND user_id = ?'
        );
        $stmt->bind_param('sii', $followUpMessage, $inquiryId, $userId);
        $stmt->execute();
        $stmt->close();
        closeDBConnection($conn);
        
        setFlash('success', 'Your follow-up message has been added to the inquiry.');
        redirectTo('inquiry-status.php?id=' . $inquiryId);
    }
}

$pageTitle = $inquiry['property_title'] . ' - Inquiry Status';
require_once __DIR__ . '/../includes/header.php';
?>

<main class="detail-container">
    <section class="detail-card">
        <div class="section-heading">
            <h1>Inquiry Status</h1>
            <p class="page-subtext">Track your inquiry about <?php echo esc($inquiry['property_title']); ?></p>
        </div>

        <div style="margin: 20px 0; padding: 15px; background: #f5f5f5; border-radius: 4px;">
            <p><strong>Property:</strong> <?php echo esc($inquiry['property_title']); ?></p>
            <p><strong>Location:</strong> <?php echo esc($inquiry['property_location']); ?></p>
            <p><strong>Status:</strong> <span class="admin-status-badge status-<?php echo esc(str_replace('_', '-', $inquiry['status'])); ?>"><?php echo esc(getConversationStatusLabel($inquiry['status'])); ?></span></p>
            <p><strong>Submitted:</strong> <?php echo esc(formatDisplayDate($inquiry['created_at'], 'd M Y H:i')); ?></p>
        </div>

        <div style="margin: 20px 0; padding: 15px; background: #f9f9f9; border-left: 4px solid #007bff; border-radius: 4px;">
            <h3 style="margin-top: 0;">Your Inquiry:</h3>
            <p><?php echo esc($inquiry['message']); ?></p>
        </div>

        <div style="margin: 20px 0; padding: 15px; background: #e8f5e9; border-radius: 4px;">
            <p style="margin: 0; color: #2e7d32;">
                <strong>✓ Received</strong> - Our team has received your inquiry and will respond shortly.
            </p>
        </div>

        <?php if ($errors): ?>
            <div class="form-alert error">
                <?php echo esc(implode(' ', $errors)); ?>
            </div>
        <?php endif; ?>

        <?php
            $rawMessage = (string) $inquiry['message'];
            $messageSegments = array_filter(array_map('trim', preg_split('/\n-{3,}\n/', $rawMessage)));
            $originalMessage = array_shift($messageSegments) ?: '';
        ?>

        <div style="margin: 20px 0; padding: 15px; background: #f9f9f9; border-left: 4px solid #007bff; border-radius: 4px;">
            <h3 style="margin-top: 0;">Original Inquiry:</h3>
            <p><?php echo nl2br(esc($originalMessage)); ?></p>
        </div>

        <?php if ($messageSegments): ?>
            <div style="margin: 20px 0; display: grid; gap: 18px;">
                <?php foreach ($messageSegments as $segment):
                    $label = 'Update';
                    if (preg_match('/^(Admin Reply|Follow-up)\b/i', $segment, $matches)) {
                        $label = $matches[1];
                    }
                ?>
                    <div style="padding: 15px; background: #fff7ed; border-radius: 4px; border: 1px solid rgba(245, 146, 86, 0.25);">
                        <h4 style="margin-top: 0;"><?php echo esc($label); ?></h4>
                        <p><?php echo nl2br(esc($segment)); ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" style="margin: 20px 0;">
            <?php echo csrfInput(); ?>
            <div style="margin-bottom: 10px;">
                <label for="follow_up_message"><strong>Add Follow-up Message:</strong></label>
                <textarea id="follow_up_message" name="follow_up_message" rows="6" placeholder="Add any additional details or questions..." style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-family: Arial, sans-serif;"></textarea>
            </div>
            <button type="submit" class="btn-primary">Add Follow-up</button>
            <a href="../pages/view-listing.php?id=<?php echo (int) $inquiry['listing_id']; ?>" class="btn-outline" style="margin-left: 10px;">Back to Listing</a>
        </form>

        <div style="margin-top: 30px; padding: 15px; background: #f0f8ff; border-radius: 4px;">
            <p style="font-size: 14px;">
                <strong>What happens next?</strong><br>
                Our admin team will review your inquiry and send you an email response. You can reply to that email 
                or add follow-up messages here to continue the conversation.
            </p>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
