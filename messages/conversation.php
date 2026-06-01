<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$conversationId = (int) requestString($_GET, 'conversation_id');
$conversation = getConversationById($conversationId);

if (!$conversation || (int) $conversation['user_id'] !== getCurrentUserId()) {
    setFlash('error', 'Conversation not found.');
    redirectTo('inbox.php');
}

$listing = getListingById((int) $conversation['listing_id']);
markConversationMessagesRead($conversationId, 'user');
$messages = getConversationMessages($conversationId);
$pageTitle = 'Conversation';
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>
<main class="detail-container">
    <section class="detail-card">
        <div class="section-heading">
            <h1><?php echo esc($listing['title'] ?? 'Inquiry Conversation'); ?></h1>
            <p class="page-subtext">Property conversation attached to <?php echo esc($listing['location'] ?? 'the selected property'); ?>.</p>
        </div>

        <div class="conversation-shell">
            <div class="conversation-property-preview">
                <div class="conversation-property-title"><?php echo esc($listing['title'] ?? 'Property'); ?></div>
                <div class="conversation-property-meta"><?php echo esc($listing['location'] ?? 'Location unavailable'); ?></div>
            </div>

            <div class="conversation-messages">
                <?php if (empty($messages)): ?>
                    <div class="empty-state">No messages yet. Start the conversation now.</div>
                <?php else: ?>
                    <?php foreach ($messages as $message): ?>
                        <article class="conversation-message <?php echo $message['sender_type'] === 'admin' ? 'admin-message' : 'user-message'; ?>">
                            <div class="message-content">
                                <p><?php echo esc($message['message']); ?></p>
                                <span><?php echo esc(ucfirst($message['sender_type'])); ?> · <?php echo esc(date('d M Y H:i', strtotime($message['created_at']))); ?></span>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <form id="chatbox-form" class="chatbox-form" data-conversation-id="<?php echo (int) $conversationId; ?>" data-endpoint="send_message.php" action="javascript:void(0);">
                <?php echo csrfInput(); ?>
                <textarea id="chatbox-input" class="chatbox-input" name="message" rows="4" placeholder="Type your message..." required></textarea>
                <button type="submit" class="btn-dark">Send Message</button>
            </form>
        </div>

        <div class="contact-button-row contact-button-row-bottom">
            <a href="inbox.php" class="btn-outline">Back to My Inquiries</a>
            <a href="../search.php" class="btn-outline">Search More</a>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
