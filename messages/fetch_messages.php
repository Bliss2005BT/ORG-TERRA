<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$conversationId = (int) requestString($_GET, 'conversation_id');
$listingId = (int) requestString($_GET, 'listing_id');

if ($conversationId <= 0 && $listingId > 0) {
    $conversation = getConversationByListingForUser($listingId, (int) getCurrentUserId());
    $conversationId = (int) ($conversation['id'] ?? 0);
}

$conversation = $conversationId > 0 ? getConversationById($conversationId) : null;
if (!$conversation || (int) $conversation['user_id'] !== (int) getCurrentUserId()) {
    respondJson(['success' => true, 'conversation_id' => 0, 'messages' => []]);
}

markConversationMessagesRead($conversationId, 'user');
respondJson([
    'success' => true,
    'conversation_id' => $conversationId,
    'messages' => getConversationMessages($conversationId),
]);
