<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

if (!isJsonRequest()) {
    respondJson(['success' => false, 'message' => 'Invalid request.'], 400);
}

$conversationId = (int) requestString($_POST, 'conversation_id');
$listingId = (int) requestString($_POST, 'listing_id');
$message = trim((string) requestString($_POST, 'message'));

if ($message === '') {
    respondJson(['success' => false, 'message' => 'Please enter a message.'], 400);
}

$currentUserId = getCurrentUserId();
if (!$currentUserId) {
    respondJson(['success' => false, 'message' => 'User not authenticated.'], 401);
}

if ($conversationId <= 0) {
    if ($listingId <= 0) {
        respondJson(['success' => false, 'message' => 'Conversation or listing is required.'], 400);
    }

    $conversation = getOrCreateConversationForUser($listingId, $currentUserId);
    $conversationId = (int) ($conversation['id'] ?? 0);
}

$conversation = getConversationById($conversationId);
if (!$conversation || (int) $conversation['user_id'] !== $currentUserId) {
    respondJson(['success' => false, 'message' => 'Conversation not found or access denied.'], 403);
}

if (!saveConversationMessage($conversationId, 'user', $currentUserId, $message)) {
    respondJson(['success' => false, 'message' => 'Unable to save message.'], 500);
}

respondJson(['success' => true, 'message' => 'Message sent.', 'conversation_id' => $conversationId]);
