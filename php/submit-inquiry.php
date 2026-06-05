<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$listingId = (int) requestString($_POST, 'listing_id');
$message = normalizeText(requestString($_POST, 'message'));
$errors = [];

if ($listingId <= 0 || !getListingById($listingId)) {
    respondJson(['success' => false, 'message' => 'Listing not found.'], 404);
}

if ($message === '') {
    respondJson(['success' => false, 'message' => 'Please enter your inquiry message.'], 422);
}

$userId = (int) getCurrentUserId();
$status = 'pending';

$conn = getDBConnection();
ensureConversationTables($conn);
$stmt = $conn->prepare(
    'INSERT INTO inquiries (user_id, listing_id, message, status)
     VALUES (?, ?, ?, ?)'
);
$stmt->bind_param('iiss', $userId, $listingId, $message, $status);

if ($stmt->execute()) {
    $inquiryId = (int) $stmt->insert_id;
    $stmt->close();
    closeDBConnection($conn);
    
    respondJson([
        'success' => true,
        'message' => 'Inquiry submitted successfully.',
        'inquiry_id' => $inquiryId,
        'redirect' => 'pages/inquiry-status.php?id=' . $inquiryId,
    ]);
} else {
    error_log('Failed to submit inquiry: ' . $conn->error);
    respondJson(['success' => false, 'message' => 'Unable to submit inquiry. Please try again.'], 500);
}
