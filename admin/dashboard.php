<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
requireAdminLogin();
$adminPageTitle = 'Dashboard Overview';
$stats = fetchAdminDashboardStats();
$listings = getAdminListings(6);
$conversations = getAdminConversations();
$activities = getAdminActivityFeed();
require_once __DIR__ . '/_header.php';
?>
<main class="detail-container">
    <section class="admin-crm-hero">
        <div><p class="admin-section-kicker">Dashboard Overview</p><h2>Manage Terra Invest properties, inquiries, conversations, users, visits, and reports from one CRM workspace.</h2></div>
        <div class="admin-hero-actions"><a class="btn-dark btn-admin-green" href="../pages/add-listing.php">Upload Listing</a><a class="btn-dark" href="conversations.php">Conversation Center</a></div>
    </section>

    <section class="admin-stat-grid">
        <?php foreach ([
            'total_properties' => ['Total Properties', 'properties.php'],
            'active_properties' => ['Active Properties', 'properties.php?status=active'],
            'featured_properties' => ['Featured Properties', 'properties.php?featured=1'],
            'verified_properties' => ['Verified Documents', 'properties.php?verified=1'],
            'total_users' => ['Total Users', 'users.php'],
            'total_inquiries' => ['Total Inquiries', 'inquiries.php'],
            'active_conversations' => ['Active Conversations', 'conversations.php'],
        ] as $key => [$label, $url]): ?>
            <article class="admin-stat-card"><div class="admin-stat-icon">●</div><div><p><?php echo esc($label); ?></p><strong><?php echo esc((string) $stats[$key]); ?></strong><span>Live count</span></div><a href="<?php echo esc($url); ?>">Manage</a></article>
        <?php endforeach; ?>
    </section>

    <section class="admin-dashboard-layout">
        <div class="admin-dashboard-center">
            <article class="admin-card">
                <div class="admin-card-heading"><div><p class="admin-section-kicker">Property Management</p><h2>Latest Listings</h2></div><a href="properties.php">View all</a></div>
                <div class="admin-table-wrap"><table class="admin-data-table"><thead><tr><th>Property</th><th>Seller</th><th>Price</th><th>Analytics</th><th>Action</th></tr></thead><tbody>
                    <?php foreach ($listings as $listing): ?><tr><td><div class="admin-property-cell"><?php if ($listing['image']): ?><img src="../<?php echo esc($listing['image']); ?>" alt=""><?php else: ?><span class="admin-property-placeholder">TI</span><?php endif; ?><div><strong><?php echo esc($listing['title']); ?></strong><span><?php echo esc($listing['location']); ?></span></div></div></td><td><?php echo esc($listing['seller_name'] ?? ''); ?></td><td><?php echo esc(formatListingPrice((float) $listing['price'])); ?></td><td><?php echo (int) ($listing['view_count'] ?? 0); ?> views · <?php echo (int) ($listing['saved_count'] ?? 0); ?> saves</td><td><a class="admin-row-action" href="../pages/view-listing.php?id=<?php echo (int) $listing['id']; ?>">View</a></td></tr><?php endforeach; ?>
                    <?php if (!$listings): ?><tr><td colspan="5" class="admin-empty-row">No listings available.</td></tr><?php endif; ?>
                </tbody></table></div>
            </article>
            <article class="admin-card">
                <div class="admin-card-heading"><div><p class="admin-section-kicker">Inquiry Management</p><h2>Active Conversations</h2></div><a href="conversations.php">Open center</a></div>
                <div class="admin-activity-list"><?php foreach (array_slice($conversations, 0, 5) as $conversation): ?><a class="admin-conversation-item" href="conversations.php?conversation_id=<?php echo (int) $conversation['id']; ?>"><span class="admin-user-avatar"><?php echo esc(strtoupper(substr((string) $conversation['user_name'], 0, 1))); ?></span><span><strong><?php echo esc($conversation['user_name']); ?></strong><small><?php echo esc($conversation['property_title']); ?></small><em><?php echo esc(textExcerpt((string) $conversation['last_message'], 90)); ?></em></span><b><?php echo (int) $conversation['unread_count']; ?></b><time><?php echo esc(formatDisplayDate((string) $conversation['last_message_at'], 'd M Y H:i')); ?></time></a><?php endforeach; ?><?php if (!$conversations): ?><p class="admin-muted">No conversations yet.</p><?php endif; ?></div>
            </article>
        </div>
        <aside class="admin-dashboard-right">
            <article class="admin-card admin-quick-actions"><div class="admin-card-heading"><div><p class="admin-section-kicker">Modules</p><h2>Quick Actions</h2></div></div><a href="../pages/add-listing.php">Upload Listing</a><a href="properties.php">Edit / Archive / Delete Listing</a><a href="inquiries.php">Filter Inquiries</a><a href="visits.php">Site Visit Requests</a><a href="users.php">User Management</a><a href="analytics.php">Reports & Analytics</a></article>
            <article class="admin-card"><div class="admin-card-heading"><div><p class="admin-section-kicker">Activity Center</p><h2>Latest Activity</h2></div></div><div class="admin-activity-list"><?php foreach ($activities as $item): ?><div class="admin-activity-item"><span></span><div><strong><?php echo esc($item['type']); ?></strong><p><?php echo esc(textExcerpt($item['label'], 70)); ?></p><small><?php echo esc(formatDisplayDate($item['created_at'], 'd M Y H:i')); ?></small></div></div><?php endforeach; ?></div></article>
        </aside>
    </section>
</main>
<?php require_once __DIR__ . '/_footer.php'; ?>
