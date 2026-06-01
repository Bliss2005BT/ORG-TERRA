<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();
requireValidCsrfToken(true);

$conversationId = (int) requestString($_POST, 'conversation_id');
$conversation = $conversationId > 0 ? getConversationById($conversationId) : null;
if ($conversation && (int) $conversation['user_id'] === (int) getCurrentUserId()) {
    markConversationMessagesRead($conversationId, 'user');
}

respondJson(['success' => true]);
