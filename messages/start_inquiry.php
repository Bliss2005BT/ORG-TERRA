<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectTo('../search.php');
}

requireValidCsrfToken();

$listingId = (int) requestString($_POST, 'listing_id');
$message = normalizeText(requestString($_POST, 'message'));

if ($listingId <= 0 || !getListingById($listingId)) {
    setFlash('error', 'The selected listing could not be found.');
    redirectTo('../search.php');
}

try {
    $conversation = getOrCreateConversationForUser($listingId, (int) getCurrentUserId(), $message);
    setFlash('success', 'Conversation opened. Our team will respond shortly.');
    redirectTo('conversation.php?conversation_id=' . (int) $conversation['id']);
} catch (Throwable $exception) {
    error_log('Unable to start inquiry: ' . $exception->getMessage());
    setFlash('error', 'Unable to start this conversation right now. Please try again.');
    redirectTo('../pages/view-listing.php?id=' . $listingId);
}
