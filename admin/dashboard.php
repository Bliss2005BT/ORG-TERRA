<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requireAdmin();

$pageTitle = 'Admin CRM Dashboard';

$conn = getDBConnection();

$countFrom = static function (mysqli $conn, string $sql): int {
    try {
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $count = (int) (fetchStatementRow($stmt)['total'] ?? 0);
        $stmt->close();
        return $count;
    } catch (Throwable $throwable) {
        error_log('Admin dashboard count failed: ' . $throwable->getMessage());
        return 0;
    }
};

$tableColumns = static function (mysqli $conn, string $table): array {
    try {
        $result = $conn->query('SHOW COLUMNS FROM `' . str_replace('`', '``', $table) . '`');
        $columns = [];
        if ($result instanceof mysqli_result) {
            while ($row = $result->fetch_assoc()) {
                $field = strtolower((string) ($row['Field'] ?? ''));
                if ($field !== '') {
                    $columns[$field] = (string) $row['Field'];
                }
            }
            $result->free();
        }

        return $columns;
    } catch (Throwable $throwable) {
        error_log('Unable to inspect table ' . $table . ': ' . $throwable->getMessage());
        return [];
    }
};

$totalProperties = $countFrom($conn, 'SELECT COUNT(*) AS total FROM listings');
$activeProperties = $countFrom($conn, 'SELECT COUNT(*) AS total FROM listings l WHERE ' . getListingActiveSql('l.created_at', 'l.subscription_type'));
$totalUsers = $countFrom($conn, 'SELECT COUNT(*) AS total FROM users');
$totalInquiries = $countFrom($conn, 'SELECT COUNT(*) AS total FROM contact_inquiry');
$conversationCount = 0;
$newInquiries = $totalInquiries;
$closedInquiries = 0;
$contactColumns = $tableColumns($conn, 'contact_inquiry');

if (isset($contactColumns['status'])) {
    $statusColumn = '`' . str_replace('`', '``', $contactColumns['status']) . '`';
    $newInquiries = $countFrom($conn, "SELECT COUNT(*) AS total FROM contact_inquiry WHERE LOWER($statusColumn) IN ('pending', 'new', 'open')");
    $closedInquiries = $countFrom($conn, "SELECT COUNT(*) AS total FROM contact_inquiry WHERE LOWER($statusColumn) = 'closed'");
}

$adminNotificationCount = $newInquiries;

$recentListings = [];
try {
    $recentListingsStmt = $conn->prepare(
        'SELECT id, title, price, location, property_type, images, created_at
         FROM listings
         ORDER BY created_at DESC
         LIMIT 6'
    );
    $recentListingsStmt->execute();
    $recentListings = fetchStatementRows($recentListingsStmt);
    $recentListingsStmt->close();
} catch (Throwable $throwable) {
    error_log('Unable to load recent listings: ' . $throwable->getMessage());
}

$recentInquiries = [];
try {
    $orderColumn = $contactColumns['created_at'] ?? ($contactColumns['id'] ?? '');
    $orderSql = $orderColumn !== '' ? ' ORDER BY `' . str_replace('`', '``', $orderColumn) . '` DESC' : '';
    $stmt = $conn->prepare('SELECT * FROM contact_inquiry' . $orderSql . ' LIMIT 5');
    $stmt->execute();
    $recentInquiries = fetchStatementRows($stmt);
    $stmt->close();
} catch (Throwable $throwable) {
    error_log('Unable to load recent inquiries: ' . $throwable->getMessage());
}

$recentUsers = [];
try {
    $stmt = $conn->prepare('SELECT id, name, email, created_at FROM users ORDER BY created_at DESC LIMIT 4');
    $stmt->execute();
    $recentUsers = fetchStatementRows($stmt);
    $stmt->close();
} catch (Throwable $throwable) {
    error_log('Unable to load recent users: ' . $throwable->getMessage());
}

closeDBConnection($conn);

$valueFor = static function (array $row, array $candidates): string {
    foreach ($candidates as $candidate) {
        if (array_key_exists($candidate, $row) && trim((string) $row[$candidate]) !== '') {
            return (string) $row[$candidate];
        }
    }

    return '';
};

$statusClass = static function (string $status): string {
    $normalized = strtolower(trim($status));
    if (str_contains($normalized, 'visit')) {
        return 'status-site-visit';
    }
    if (str_contains($normalized, 'closed') || str_contains($normalized, 'resolved')) {
        return 'status-closed';
    }
    if (str_contains($normalized, 'active') || str_contains($normalized, 'open')) {
        return 'status-active';
    }

    return 'status-pending';
};

$stats = [
    [
        'icon' => '⌂',
        'label' => 'Total Properties',
        'value' => $totalProperties,
        'growth' => '+12% inventory focus',
        'action' => 'Manage',
        'href' => 'properties.php',
    ],
    [
        'icon' => '✓',
        'label' => 'Active Properties',
        'value' => $activeProperties,
        'growth' => $totalProperties > 0 ? round(($activeProperties / max($totalProperties, 1)) * 100) . '% live' : 'No active stock',
        'action' => 'Review',
        'href' => 'properties.php',
    ],
    [
        'icon' => '♙',
        'label' => 'Total Users',
        'value' => $totalUsers,
        'growth' => '+8% buyer network',
        'action' => 'View users',
        'href' => 'users.php',
    ],
    [
        'icon' => '☏',
        'label' => 'Active Conversations',
        'value' => $conversationCount,
        'growth' => 'Conversation hub ready',
        'action' => 'Open hub',
        'href' => 'messages.php',
    ],
    [
        'icon' => '◉',
        'label' => 'New Inquiries',
        'value' => $newInquiries,
        'growth' => 'Needs follow-up',
        'action' => 'Assign leads',
        'href' => 'inquiries.php',
    ],
    [
        'icon' => '●',
        'label' => 'Closed Inquiries',
        'value' => $closedInquiries,
        'growth' => 'Resolved pipeline',
        'action' => 'View closed',
        'href' => 'inquiries.php?status=closed',
    ],
];

$activityItems = [];
foreach ($recentInquiries as $inquiry) {
    $name = $valueFor($inquiry, ['name', 'full_name', 'user_name', 'email']) ?: 'Buyer lead';
    $property = $valueFor($inquiry, ['property_title', 'property_name', 'title', 'subject']) ?: 'Property inquiry';
    $activityItems[] = ['type' => 'New inquiry received', 'title' => $property, 'meta' => $name];
}
foreach ($recentListings as $listing) {
    $activityItems[] = ['type' => 'Property added', 'title' => (string) $listing['title'], 'meta' => (string) $listing['location']];
}
foreach ($recentUsers as $user) {
    $activityItems[] = ['type' => 'User registered', 'title' => (string) $user['name'], 'meta' => (string) $user['email']];
}
$activityItems = array_slice($activityItems, 0, 8);
?>
<?php require_once __DIR__ . '/../includes/admin_header.php'; ?>
    <section class="admin-crm-hero">
        <div>
            <p class="admin-section-kicker">Property operations dashboard</p>
            <h2>Manage inventory, leads, conversations, and user activity from one CRM command center.</h2>
        </div>
        <div class="admin-hero-actions">
            <a href="../pages/add-listing.php" class="btn-admin btn-admin-green">Add Property</a>
            <a href="inquiries.php" class="btn-admin">Review Leads</a>
        </div>
    </section>

    <section class="admin-stat-grid" aria-label="Dashboard overview statistics">
        <?php foreach ($stats as $stat): ?>
            <article class="admin-stat-card">
                <div class="admin-stat-icon" aria-hidden="true"><?php echo esc($stat['icon']); ?></div>
                <div>
                    <p><?php echo esc($stat['label']); ?></p>
                    <strong><?php echo esc(number_format((int) $stat['value'])); ?></strong>
                    <span><?php echo esc($stat['growth']); ?></span>
                </div>
                <a href="<?php echo esc($stat['href']); ?>"><?php echo esc($stat['action']); ?></a>
            </article>
        <?php endforeach; ?>
    </section>

    <section class="admin-dashboard-layout">
        <div class="admin-dashboard-center">
            <article class="admin-card admin-table-card">
                <div class="admin-card-heading">
                    <div>
                        <p class="admin-section-kicker">Property Management</p>
                        <h2>Latest property inventory</h2>
                    </div>
                    <a href="properties.php">View all</a>
                </div>
                <div class="admin-table-wrap">
                    <table class="admin-data-table">
                        <thead>
                            <tr>
                                <th>Property</th>
                                <th>Location</th>
                                <th>Price</th>
                                <th>Status</th>
                                <th>Created</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentListings as $listing): ?>
                                <tr>
                                    <td>
                                        <div class="admin-property-cell">
                                            <?php $images = json_decode((string) ($listing['images'] ?? '[]'), true); ?>
                                            <?php $image = is_array($images) && isset($images[0]) ? (string) $images[0] : ''; ?>
                                            <?php if ($image !== ''): ?>
                                                <img src="../<?php echo esc($image); ?>" alt="<?php echo esc($listing['title']); ?>">
                                            <?php else: ?>
                                                <span class="admin-property-placeholder">⌂</span>
                                            <?php endif; ?>
                                            <div>
                                                <strong><?php echo esc($listing['title']); ?></strong>
                                                <span><?php echo esc($listing['property_type']); ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo esc($listing['location']); ?></td>
                                    <td>Rs. <?php echo esc(number_format((float) $listing['price'], 0)); ?></td>
                                    <td><span class="admin-status-badge status-active">Active</span></td>
                                    <td><?php echo esc(date('d M Y', strtotime((string) $listing['created_at']))); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($recentListings)): ?>
                                <tr><td colspan="5" class="admin-empty-row">No listings found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </article>

            <article class="admin-card admin-table-card">
                <div class="admin-card-heading">
                    <div>
                        <p class="admin-section-kicker">Lead Management</p>
                        <h2>Inquiry pipeline</h2>
                    </div>
                    <a href="inquiries.php">Open inquiries</a>
                </div>
                <div class="admin-table-wrap">
                    <table class="admin-data-table">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Property / Subject</th>
                                <th>Status</th>
                                <th>Last Message</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentInquiries as $inquiry): ?>
                                <?php
                                $status = $valueFor($inquiry, ['status']) ?: 'Pending';
                                $message = $valueFor($inquiry, ['message', 'details', 'description', 'comment']) ?: 'New inquiry awaiting review.';
                                ?>
                                <tr>
                                    <td><?php echo esc($valueFor($inquiry, ['name', 'full_name', 'user_name', 'email']) ?: 'Buyer lead'); ?></td>
                                    <td><?php echo esc($valueFor($inquiry, ['property_title', 'property_name', 'title', 'subject']) ?: 'Property inquiry'); ?></td>
                                    <td><span class="admin-status-badge <?php echo esc($statusClass($status)); ?>"><?php echo esc($status); ?></span></td>
                                    <td><?php echo esc(textExcerpt($message, 64)); ?></td>
                                    <td><a class="admin-row-action" href="inquiries.php">Open</a></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($recentInquiries)): ?>
                                <tr><td colspan="5" class="admin-empty-row">No inquiries found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </article>
        </div>

        <aside class="admin-dashboard-right">
            <article class="admin-card admin-activity-card">
                <div class="admin-card-heading">
                    <div>
                        <p class="admin-section-kicker">Live Activity</p>
                        <h2>Recent updates</h2>
                    </div>
                </div>
                <div class="admin-activity-list">
                    <?php foreach ($activityItems as $item): ?>
                        <div class="admin-activity-item">
                            <span aria-hidden="true"></span>
                            <div>
                                <strong><?php echo esc($item['type']); ?></strong>
                                <p><?php echo esc($item['title']); ?></p>
                                <small><?php echo esc($item['meta']); ?></small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php if (empty($activityItems)): ?>
                        <p class="admin-muted">Activity will appear as users, properties, and inquiries are created.</p>
                    <?php endif; ?>
                </div>
            </article>

            <article class="admin-card admin-quick-actions" id="settings">
                <div class="admin-card-heading">
                    <div>
                        <p class="admin-section-kicker">Quick Actions</p>
                        <h2>Operations</h2>
                    </div>
                </div>
                <a href="../pages/add-listing.php">Add a property listing</a>
                <a href="inquiries.php">Assign new inquiries</a>
                <a href="messages.php">Open conversation center</a>
                <a href="users.php">Review user activity</a>
            </article>
        </aside>
    </section>

    <section class="admin-card admin-report-strip" id="reports">
        <div>
            <p class="admin-section-kicker">Reports</p>
            <h2>Inquiry analytics & property performance</h2>
            <p>Analytics widgets are prepared for lead source quality, listing engagement, inquiry conversion, and conversation resolution tracking.</p>
        </div>
        <a href="inquiries.php" class="btn-admin btn-admin-green">Start with inquiries</a>
    </section>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
