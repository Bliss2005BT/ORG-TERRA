<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requireAdmin();

$pageTitle = 'Messages';
$conversations = getAdminConversations();
?>
<?php require_once __DIR__ . '/../includes/admin_header.php'; ?>
    <section class="admin-card admin-card-grid">
        <div style="grid-column: 1 / -1;">
            <h2>Conversation Center</h2>
            <p>All property conversations are attached to users and listings.</p>
            <div style="overflow-x:auto; margin-top:18px;">
                <table style="width:100%; border-collapse: collapse;">
                    <thead>
                        <tr style="text-align:left; color:#475569; font-size:14px; border-bottom:1px solid rgba(15,23,42,0.08);">
                            <th style="padding:12px 10px;">Property</th>
                            <th style="padding:12px 10px;">User</th>
                            <th style="padding:12px 10px;">Last message</th>
                            <th style="padding:12px 10px;">Status</th>
                            <th style="padding:12px 10px;">Updated</th>
                            <th style="padding:12px 10px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($conversations as $conversation): ?>
                            <tr>
                                <td style="padding:12px 10px; font-weight:600;"><?php echo esc($conversation['property_title']); ?></td>
                                <td style="padding:12px 10px;"><?php echo esc($conversation['user_name']); ?></td>
                                <td style="padding:12px 10px;"><?php echo esc(textExcerpt($conversation['last_message'], 60)); ?></td>
                                <td style="padding:12px 10px;"><?php echo esc(ucfirst($conversation['status'])); ?></td>
                                <td style="padding:12px 10px;"><?php echo esc(date('d M Y H:i', strtotime($conversation['last_message_at']))); ?></td>
                                <td style="padding:12px 10px;"><a href="inquiry_chat.php?conversation_id=<?php echo (int) $conversation['id']; ?>" class="btn-admin">Open</a></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($conversations)): ?>
                            <tr><td colspan="6" style="padding:18px 10px; color:#64748b;">No conversations available.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
