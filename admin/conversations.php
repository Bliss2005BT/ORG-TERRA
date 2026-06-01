<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
requireAdminLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();
    $conversationId = (int) requestString($_POST, 'conversation_id');
    $action = requestString($_POST, 'action');
    $conversation = $conversationId > 0 ? getConversationById($conversationId) : null;
    if (!$conversation) {
        setFlash('error', 'Conversation not found.');
        redirectTo('conversations.php');
    }

    if ($action === 'reply') {
        if (saveConversationMessage($conversationId, 'admin', getCurrentAdminId(), requestString($_POST, 'message'))) {
            setFlash('success', 'Reply sent.');
        } else {
            setFlash('error', 'Enter a reply before sending.');
        }
    } elseif ($action === 'status') {
        updateConversationStatus($conversationId, requestString($_POST, 'status'));
        setFlash('success', 'Inquiry status updated.');
    }
    redirectTo('conversations.php?conversation_id=' . $conversationId);
}

$adminPageTitle = 'Conversation Center';
$conversations = getAdminConversations(requestString($_GET, 'status'));
$selectedId = (int) requestString($_GET, 'conversation_id');
if ($selectedId <= 0 && $conversations) { $selectedId = (int) $conversations[0]['id']; }
$selected = $selectedId > 0 ? getConversationById($selectedId) : null;
if ($selected) { markConversationMessagesRead($selectedId, 'admin'); }
$messages = $selected ? getConversationMessages($selectedId) : [];
require_once __DIR__ . '/_header.php';
?>
<main class="detail-container">
    <section class="admin-crm-hero"><div><p class="admin-section-kicker">Conversation Center</p><h2>CRM-style inbox for user replies, property-linked chats, unread counts, and inquiry status changes.</h2></div></section>
    <section class="admin-conversation-shell">
        <aside class="admin-card admin-conversation-list">
            <div class="admin-card-heading"><div><p class="admin-section-kicker">All Conversations</p><h2>Inbox</h2></div></div>
            <div class="admin-conversation-items">
                <?php foreach ($conversations as $conversation): ?>
                    <a class="admin-conversation-item <?php echo (int) $conversation['id'] === $selectedId ? 'is-active' : ''; ?>" href="conversations.php?conversation_id=<?php echo (int) $conversation['id']; ?>">
                        <span class="admin-user-avatar"><?php echo esc(strtoupper(substr((string) $conversation['user_name'], 0, 1))); ?></span>
                        <span><strong><?php echo esc($conversation['user_name']); ?></strong><small><?php echo esc($conversation['property_title']); ?></small><em><?php echo esc(textExcerpt((string) $conversation['last_message'], 82)); ?></em></span>
                        <?php if ((int) $conversation['unread_count'] > 0): ?><b><?php echo (int) $conversation['unread_count']; ?></b><?php endif; ?>
                        <time><?php echo esc(formatDisplayDate((string) $conversation['last_message_at'], 'd M Y H:i')); ?></time>
                    </a>
                <?php endforeach; ?>
                <?php if (!$conversations): ?><p class="admin-muted">No conversations found.</p><?php endif; ?>
            </div>
        </aside>
        <article class="admin-card admin-chat-workspace">
            <?php if (!$selected): ?><div class="empty-state">Select a conversation to reply.</div><?php else: ?>
                <?php $images = json_decode((string) ($selected['property_images'] ?? '[]'), true) ?: []; $thumb = $images[0] ?? ''; ?>
                <header class="admin-chat-property-header">
                    <?php if ($thumb !== ''): ?><img class="admin-chat-property-thumb" src="../<?php echo esc($thumb); ?>" alt=""><?php else: ?><span class="admin-chat-property-thumb">TI</span><?php endif; ?>
                    <div><p class="admin-section-kicker"><?php echo esc($selected['user_name']); ?> · <?php echo esc($selected['user_email']); ?></p><h2><?php echo esc($selected['property_title']); ?></h2><p><?php echo esc($selected['property_location']); ?></p></div>
                    <form method="post"><?php echo csrfInput(); ?><input type="hidden" name="action" value="status"><input type="hidden" name="conversation_id" value="<?php echo (int) $selectedId; ?>"><select name="status"><option value="pending" <?php echo $selected['status']==='pending'?'selected':''; ?>>Pending</option><option value="active" <?php echo $selected['status']==='active'?'selected':''; ?>>Active</option><option value="site_visit_scheduled" <?php echo $selected['status']==='site_visit_scheduled'?'selected':''; ?>>Site Visit Scheduled</option><option value="closed" <?php echo $selected['status']==='closed'?'selected':''; ?>>Closed</option></select><button class="btn-outline" type="submit">Update</button></form>
                </header>
                <div class="admin-chat-window">
                    <?php foreach ($messages as $message): ?><article class="admin-chat-message <?php echo $message['sender_type'] === 'admin' ? 'admin-message' : 'user-message'; ?>"><strong><?php echo esc(ucfirst($message['sender_type'])); ?></strong><p><?php echo esc($message['message']); ?></p><time><?php echo esc(formatDisplayDate((string) $message['created_at'], 'd M Y H:i')); ?></time></article><?php endforeach; ?>
                </div>
                <form method="post" class="admin-chat-composer"><?php echo csrfInput(); ?><input type="hidden" name="action" value="reply"><input type="hidden" name="conversation_id" value="<?php echo (int) $selectedId; ?>"><input name="message" placeholder="Reply to user..." required><button type="submit">Send Reply</button></form>
            <?php endif; ?>
        </article>
    </section>
</main>
<?php require_once __DIR__ . '/_footer.php'; ?>
