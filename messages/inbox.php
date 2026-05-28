<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$pageTitle = 'My Inquiries';
$conversations = getUserConversations(getCurrentUserId());
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>
<main class="detail-container">
    <section class="detail-card">
        <div class="section-heading">
            <h1>My Inquiries</h1>
            <p class="page-subtext">Track every property conversation from one place.</p>
        </div>

        <?php if (empty($conversations)): ?>
            <div class="empty-state">You haven't started any inquiries yet.</div>
        <?php else: ?>
            <div class="inquiries-list user-inquiries-list">
                <?php foreach ($conversations as $conversation): ?>
                    <article class="inquiry-card">
                        <div class="inquiry-card-media">
                            <?php $image = $conversation['property_image'] ?? ''; ?>
                            <?php if ($image !== ''): ?>
                                <img src="<?php echo esc($image); ?>" alt="<?php echo esc($conversation['property_title']); ?>">
                            <?php else: ?>
                                <div class="inquiry-card-placeholder">No image</div>
                            <?php endif; ?>
                        </div>
                        <div class="inquiry-card-body">
                            <h2><?php echo esc($conversation['property_title']); ?></h2>
                            <p><?php echo esc($conversation['last_message']); ?></p>
                            <div class="inquiry-card-meta">
                                <span>Status: <?php echo esc(ucfirst($conversation['status'])); ?></span>
                                <span><?php echo esc(date('d M Y H:i', strtotime($conversation['last_message_at']))); ?></span>
                            </div>
                        </div>
                        <div class="inquiry-card-actions">
                            <a href="conversation.php?conversation_id=<?php echo (int) $conversation['id']; ?>" class="btn-dark">Open Chat</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="contact-button-row contact-button-row-bottom">
            <a href="../search.php" class="btn-outline">Continue Searching</a>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
