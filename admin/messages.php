<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requireAdmin();

$pageTitle = 'Conversation Center';
$conversations = [];
$columns = [];

try {
    $conn = getDBConnection();
    $columnResult = $conn->query('SHOW COLUMNS FROM contact_inquiry');
    if ($columnResult instanceof mysqli_result) {
        while ($row = $columnResult->fetch_assoc()) {
            $field = (string) ($row['Field'] ?? '');
            if ($field !== '') {
                $columns[strtolower($field)] = $field;
            }
        }
        $columnResult->free();
    }

    $orderColumn = $columns['created_at'] ?? ($columns['id'] ?? '');
    $orderSql = $orderColumn !== '' ? ' ORDER BY `' . str_replace('`', '``', $orderColumn) . '` DESC' : '';
    $stmt = $conn->prepare('SELECT * FROM contact_inquiry' . $orderSql . ' LIMIT 12');
    $stmt->execute();
    $conversations = fetchStatementRows($stmt);
    $stmt->close();
    closeDBConnection($conn);
} catch (Throwable $throwable) {
    if (isset($conn) && $conn instanceof mysqli) {
        closeDBConnection($conn);
    }
    setFlash('error', 'Unable to load conversation center from contact_inquiry.');
}

$valueFor = static function (array $row, array $candidates): string {
    foreach ($candidates as $candidate) {
        if (array_key_exists($candidate, $row) && trim((string) $row[$candidate]) !== '') {
            return (string) $row[$candidate];
        }
    }

    return '';
};

$selectedConversation = $conversations[0] ?? [];
?>
<?php require_once __DIR__ . '/../includes/admin_header.php'; ?>
    <section class="admin-conversation-shell">
        <aside class="admin-conversation-list admin-card">
            <div class="admin-card-heading">
                <div>
                    <p class="admin-section-kicker">Conversation Management</p>
                    <h2>Inquiry threads</h2>
                </div>
            </div>
            <div class="admin-conversation-items">
                <?php foreach ($conversations as $index => $conversation): ?>
                    <?php
                    $name = $valueFor($conversation, ['name', 'full_name', 'user_name', 'email']) ?: 'Buyer lead';
                    $property = $valueFor($conversation, ['property_title', 'property_name', 'title', 'subject']) ?: 'Property inquiry';
                    $message = $valueFor($conversation, ['message', 'details', 'description', 'comment']) ?: 'No message preview available.';
                    $timestamp = $valueFor($conversation, ['created_at', 'updated_at']);
                    ?>
                    <a href="#conversation-preview" class="admin-conversation-item <?php echo $index === 0 ? 'is-active' : ''; ?>">
                        <span class="admin-user-avatar"><?php echo esc(strtoupper(substr($name, 0, 1))); ?></span>
                        <span>
                            <strong><?php echo esc($name); ?></strong>
                            <small><?php echo esc($property); ?></small>
                            <em><?php echo esc(textExcerpt($message, 74)); ?></em>
                        </span>
                        <b><?php echo $index === 0 ? '1' : ''; ?></b>
                        <?php if ($timestamp !== ''): ?>
                            <time><?php echo esc(date('d M', strtotime($timestamp))); ?></time>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
                <?php if (empty($conversations)): ?>
                    <p class="admin-muted">No inquiry conversations are available yet.</p>
                <?php endif; ?>
            </div>
        </aside>

        <section class="admin-chat-workspace admin-card" id="conversation-preview">
            <?php if ($selectedConversation): ?>
                <?php
                $selectedName = $valueFor($selectedConversation, ['name', 'full_name', 'user_name', 'email']) ?: 'Buyer lead';
                $selectedProperty = $valueFor($selectedConversation, ['property_title', 'property_name', 'title', 'subject']) ?: 'Property inquiry';
                $selectedLocation = $valueFor($selectedConversation, ['location', 'property_location']);
                $selectedPrice = $valueFor($selectedConversation, ['price', 'property_price']);
                $selectedMessage = $valueFor($selectedConversation, ['message', 'details', 'description', 'comment']) ?: 'Inquiry message will appear here.';
                ?>
                <div class="admin-chat-property-header">
                    <div class="admin-chat-property-thumb">⌂</div>
                    <div>
                        <p class="admin-section-kicker">Linked property</p>
                        <h2><?php echo esc($selectedProperty); ?></h2>
                        <p><?php echo esc($selectedLocation !== '' ? $selectedLocation : 'Location pending'); ?><?php echo $selectedPrice !== '' ? ' · Rs. ' . esc($selectedPrice) : ''; ?></p>
                    </div>
                    <a href="inquiries.php" class="btn-admin btn-admin-green">Open Inquiry</a>
                </div>

                <div class="admin-chat-window">
                    <article class="admin-chat-message user-message">
                        <strong><?php echo esc($selectedName); ?></strong>
                        <p><?php echo esc($selectedMessage); ?></p>
                        <time>Latest buyer inquiry</time>
                    </article>
                    <article class="admin-chat-message admin-message">
                        <strong>Terra Invest Admin</strong>
                        <p>Use this workspace to reply, schedule a site visit, change status, and resolve the linked inquiry.</p>
                        <time>Admin action center</time>
                    </article>
                </div>

                <form class="admin-chat-composer" action="inquiries.php" method="get">
                    <input type="text" placeholder="Type a reply or internal note..." aria-label="Message reply preview">
                    <button type="submit">Manage Reply</button>
                </form>
            <?php else: ?>
                <div class="empty-state">No conversations found. New inquiries will become managed threads here.</div>
            <?php endif; ?>
        </section>
    </section>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
