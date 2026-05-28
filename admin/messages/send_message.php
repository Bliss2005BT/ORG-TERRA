<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';
requireAdmin();

if (!isJsonRequest()) {
    respondJson(['success' => false, 'message' => 'Invalid request.'], 400);
}

$conversationId = (int) requestString($_POST, 'conversation_id');
$message = trim((string) requestString($_POST, 'message'));

if ($conversationId <= 0 || $message === '') {
    respondJson(['success' => false, 'message' => 'Invalid input.'], 400);
}

$conversation = getConversationById($conversationId);
if (!$conversation) {
    respondJson(['success' => false, 'message' => 'Conversation not found.'], 404);
}

$success = saveConversationMessage($conversationId, 'admin', getCurrentAdminId() ?? ADMIN_PANEL_USER_ID, $message);
if (!$success) {
    respondJson(['success' => false, 'message' => 'Unable to send message.'], 500);
}

respondJson(['success' => true, 'message' => 'Message sent.']);
