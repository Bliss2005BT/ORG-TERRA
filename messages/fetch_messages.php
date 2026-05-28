<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

if (!isJsonRequest()) {
    respondJson(['success' => false, 'message' => 'Invalid request.'], 400);
}

$conversationId = (int) requestString($_GET, 'conversation_id');
$listingId = (int) requestString($_GET, 'listing_id');
$currentUserId = getCurrentUserId();

if ($conversationId > 0) {
    $conversation = getConversationById($conversationId);
    if (!$conversation || (int) $conversation['user_id'] !== $currentUserId) {
        respondJson(['success' => false, 'message' => 'Conversation not found.'], 404);
    }
}

if ($conversationId <= 0 && $listingId > 0) {
    $conversation = getConversationByListingForUser($listingId, $currentUserId);
    $conversationId = $conversation['id'] ?? 0;
}

$messages = [];
if ($conversationId > 0) {
    $messages = getConversationMessages($conversationId);
}

respondJson([
    'success' => true,
    'conversation_id' => $conversationId,
    'messages' => $messages,
]);
