<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respondJson(['success' => false, 'message' => 'This request is not allowed.'], 405);
}

requireValidCsrfToken(true);

$conversationId = (int) requestString($_POST, 'conversation_id');
$listingId = (int) requestString($_POST, 'listing_id');
$message = normalizeText(requestString($_POST, 'message'));

if ($message === '') {
    respondJson(['success' => false, 'message' => 'Enter a message before sending.'], 422);
}

try {
    if ($conversationId <= 0 && $listingId > 0) {
        $conversation = getConversationByListingForUser($listingId, (int) getCurrentUserId());
        if ($conversation) {
            saveConversationMessage((int) $conversation['id'], 'user', (int) getCurrentUserId(), $message);
        } else {
            $conversation = getOrCreateConversationForUser($listingId, (int) getCurrentUserId(), $message);
        }

        if (!$conversation) {
            respondJson(['success' => false, 'message' => 'Listing not found.'], 404);
        }

        respondJson(['success' => true, 'conversation_id' => (int) $conversation['id']]);
    }

    $conversation = getConversationById($conversationId);
    if (!$conversation || (int) $conversation['user_id'] !== (int) getCurrentUserId()) {
        respondJson(['success' => false, 'message' => 'Conversation not found.'], 404);
    }

    saveConversationMessage($conversationId, 'user', (int) getCurrentUserId(), $message);
    respondJson(['success' => true, 'conversation_id' => $conversationId]);
} catch (Throwable $exception) {
    error_log('Unable to send user message: ' . $exception->getMessage());
    respondJson(['success' => false, 'message' => 'Unable to send your message right now.'], 500);
}
