<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requireAdmin();

$conversationId = (int) requestString($_GET, 'conversation_id');
$conversation = getConversationById($conversationId);

if (!$conversation) {
    setFlash('error', 'Conversation not found.');
    redirectTo('inquiries.php');
}

$listing = getListingById((int) $conversation['listing_id']);
$userId = (int) $conversation['user_id'];
$userName = 'Unknown User';
$conn = getDBConnection();
$stmt = $conn->prepare('SELECT name FROM users WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $userId);
$stmt->execute();
$user = fetchStatementRow($stmt);
$stmt->close();
closeDBConnection($conn);
if ($user) {
    $userName = (string) ($user['name'] ?? $userName);
}

$pageTitle = 'Inquiry Conversation';
$messages = getConversationMessages($conversationId);
?>
<?php require_once __DIR__ . '/../includes/admin_header.php'; ?>
    <section class="admin-card admin-card-grid">
        <div style="grid-column: 1 / -1; display:grid; gap:18px;">
            <div style="background:#fff; border-radius:20px; padding:24px; box-shadow:0 18px 45px rgba(15,23,42,0.06);">
                <h2><?php echo esc($listing['title'] ?? 'Property Inquiry'); ?></h2>
                <p style="margin:10px 0 0; color:#64748b;">Inquiry for <strong><?php echo esc($listing['location'] ?? 'Unknown location'); ?></strong> by <?php echo esc($userName); ?>.</p>
                <div style="margin-top:16px; display:grid; gap:10px; color:#475569; font-size:14px;">
                    <span>Status: <strong><?php echo esc(ucfirst($conversation['status'])); ?></strong></span>
                    <span>Last updated: <strong><?php echo esc(date('d M Y H:i', strtotime($conversation['updated_at']))); ?></strong></span>
                </div>
            </div>

            <div style="background:#ffffff; border-radius:20px; padding:24px; box-shadow:0 18px 45px rgba(15,23,42,0.06);">
                <div class="admin-chat-panel" style="display:grid; gap:18px;">
                    <?php if (empty($messages)): ?>
                        <p class="empty-copy">No messages in this conversation yet.</p>
                    <?php else: ?>
                        <div style="display:grid; gap:14px;">
                        <?php foreach ($messages as $message): ?>
                            <div style="border-radius:16px; padding:16px; background:<?php echo $message['sender_type'] === 'admin' ? '#e0f2fe' : '#f8fafc'; ?>;">
                                <strong><?php echo esc(ucfirst($message['sender_type'])); ?></strong>
                                <p style="margin:8px 0 0; color:#0f172a;"><?php echo esc($message['message']); ?></p>
                                <span style="font-size:12px; color:#64748b;"><?php echo esc(date('d M Y H:i', strtotime($message['created_at']))); ?></span>
                            </div>
                        <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <form id="admin-chatbox-form" class="chatbox-form" data-conversation-id="<?php echo (int) $conversationId; ?>" action="javascript:void(0);">
                    <div style="display:grid; gap:12px; margin-top:22px;">
                        <textarea id="admin-chatbox-input" name="message" rows="4" style="width:100%; padding:14px; border-radius:14px; border:1px solid #cbd5e1; resize:vertical;" placeholder="Type your reply..."></textarea>
                        <button type="submit" class="btn-admin">Send Reply</button>
                    </div>
                </form>
            </div>

            <div style="display:flex; gap:12px; flex-wrap:wrap;">
                <a href="inquiries.php" class="btn-admin">Back to inquiries</a>
                <form method="post" style="display:inline;">
                    <input type="hidden" name="conversation_id" value="<?php echo (int) $conversationId; ?>">
                    <button type="submit" name="action" value="resolve" class="btn-admin" style="background:#0f766e;">Mark Resolved</button>
                </form>
            </div>
        </div>
    </section>

    <script>
        document.querySelector('#admin-chatbox-form').addEventListener('submit', function (event) {
            event.preventDefault();
            const conversationId = this.dataset.conversationId;
            const message = document.querySelector('#admin-chatbox-input').value.trim();
            if (!message) {
                return;
            }
            fetch('messages/send_message.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: 'conversation_id=' + encodeURIComponent(conversationId) + '&message=' + encodeURIComponent(message),
            })
                .then((response) => response.json())
                .then((data) => {
                    if (data.success) {
                        location.reload();
                    }
                });
        });
    </script>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
