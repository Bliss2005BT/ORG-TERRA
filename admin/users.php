<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requireAdminLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();

    $userId = (int) requestString($_POST, 'user_id');
    $status = requestString($_POST, 'account_status');

    if (updateUserAccountStatus($userId, $status)) {
        setFlash('success', 'User status updated.');
    } else {
        setFlash('error', 'Unable to update user status.');
    }

    redirectTo('users.php');
}

$adminPageTitle = 'User Management';
$users = getAdminUsers();
require_once __DIR__ . '/_header.php';
?>
<main class="detail-container">
    <section class="admin-card">
        <div class="admin-card-heading">
            <div>
                <p class="admin-section-kicker">User Management</p>
                <h2>Registered users, inquiry history, saved properties, recently viewed activity, and account status.</h2>
            </div>
        </div>
        <div class="admin-table-wrap">
            <table class="admin-data-table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Email</th>
                        <th>Joined</th>
                        <th>Inquiry History</th>
                        <th>Saved</th>
                        <th>Recently Viewed</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <?php
                        $status = (string) ($user['account_status'] ?? 'active');
                        $nextStatus = $status === 'active' ? 'suspended' : 'active';
                        ?>
                        <tr>
                            <td><?php echo esc($user['name']); ?></td>
                            <td><?php echo esc($user['email']); ?></td>
                            <td><?php echo esc(formatDisplayDate((string) $user['created_at'])); ?></td>
                            <td><?php echo (int) $user['inquiry_count']; ?></td>
                            <td><?php echo (int) $user['saved_count']; ?></td>
                            <td><?php echo (int) $user['recent_count']; ?></td>
                            <td><span class="admin-status-badge status-<?php echo esc($status); ?>"><?php echo esc(ucfirst($status)); ?></span></td>
                            <td>
                                <form method="post" class="inline-action-form">
                                    <?php echo csrfInput(); ?>
                                    <input type="hidden" name="user_id" value="<?php echo (int) $user['id']; ?>">
                                    <input type="hidden" name="account_status" value="<?php echo esc($nextStatus); ?>">
                                    <button type="submit" class="admin-row-action">
                                        <?php echo $nextStatus === 'suspended' ? 'Suspend' : 'Activate'; ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$users): ?>
                        <tr><td colspan="8" class="admin-empty-row">No users found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
<?php require_once __DIR__ . '/_footer.php'; ?>
