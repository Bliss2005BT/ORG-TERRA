<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

if (!isJsonRequest()) {
    respondJson(['success' => false, 'message' => 'Invalid request.'], 400);
}

$conversationId = (int) requestString($_POST, 'conversation_id');
$currentUserId = getCurrentUserId();

if ($conversationId <= 0 || !$currentUserId) {
    respondJson(['success' => false, 'message' => 'Invalid request.'], 400);
}

$conversation = getConversationById($conversationId);
if (!$conversation || (int) $conversation['user_id'] !== $currentUserId) {
    respondJson(['success' => false, 'message' => 'Conversation not found.'], 404);
}

$conn = getDBConnection();
ensureConversationTables($conn);
$stmt = $conn->prepare(
    'UPDATE conversation_messages
     SET is_read = 1
     WHERE conversation_id = ?
       AND sender_type = "admin"'
);
$stmt->bind_param('i', $conversationId);
$stmt->execute();
$stmt->close();
closeDBConnection($conn);

respondJson(['success' => true, 'message' => 'Messages marked as read.']);
