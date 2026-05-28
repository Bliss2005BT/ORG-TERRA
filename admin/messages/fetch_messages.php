<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';
requireAdmin();

if (!isJsonRequest()) {
    respondJson(['success' => false, 'message' => 'Invalid request.'], 400);
}

$conversationId = (int) requestString($_GET, 'conversation_id');

if ($conversationId <= 0) {
    respondJson(['success' => false, 'message' => 'Invalid conversation.'], 400);
}

$conversation = getConversationById($conversationId);
if (!$conversation) {
    respondJson(['success' => false, 'message' => 'Conversation not found.'], 404);
}

$messages = getConversationMessages($conversationId);
respondJson(['success' => true, 'conversation' => $conversation, 'messages' => $messages]);
