<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$listingId = (int) requestString($_POST, 'listing_id');
$message = trim((string) requestString($_POST, 'message'));

if ($listingId <= 0 || $message === '') {
    setFlash('error', 'Please provide a message for your inquiry.');
    redirectTo('inbox.php');
}

$listing = getListingById($listingId);
if (!$listing) {
    setFlash('error', 'The selected listing could not be found.');
    redirectTo('inbox.php');
}

$conversation = getOrCreateConversationForUser($listingId, getCurrentUserId());
if (!$conversation || empty($conversation['id'])) {
    setFlash('error', 'Unable to create inquiry at this time.');
    redirectTo('inbox.php');
}

if (!saveConversationMessage((int) $conversation['id'], 'user', getCurrentUserId(), $message)) {
    setFlash('error', 'Unable to send your message. Please try again.');
    redirectTo('conversation.php?conversation_id=' . (int) $conversation['id']);
}

setFlash('success', 'Your inquiry was sent successfully.');
redirectTo('conversation.php?conversation_id=' . (int) $conversation['id']);
