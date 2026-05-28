<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requireAdmin();

$pageTitle = 'Users';
$conn = getDBConnection();
$stmt = $conn->prepare('SELECT id, name, email, created_at FROM users ORDER BY created_at DESC');
$stmt->execute();
$users = fetchStatementRows($stmt);
$stmt->close();
closeDBConnection($conn);
?>
<?php require_once __DIR__ . '/../includes/admin_header.php'; ?>
    <section class="admin-card admin-card-grid">
        <div style="grid-column: 1 / -1;">
            <h2>User Accounts</h2>
            <p>List of registered users who can interact with the marketplace.</p>
            <div style="overflow-x:auto; margin-top:18px;">
                <table style="width:100%; border-collapse: collapse;">
                    <thead>
                        <tr style="text-align:left; color:#475569; font-size:14px; border-bottom:1px solid rgba(15,23,42,0.08);">
                            <th style="padding:12px 10px;">Name</th>
                            <th style="padding:12px 10px;">Email</th>
                            <th style="padding:12px 10px;">Joined</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td style="padding:12px 10px; font-weight:600;"><?php echo esc($user['name']); ?></td>
                                <td style="padding:12px 10px;"><?php echo esc($user['email']); ?></td>
                                <td style="padding:12px 10px;"><?php echo esc(date('d M Y', strtotime($user['created_at']))); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($users)): ?>
                            <tr><td colspan="3" style="padding:18px 10px; color:#64748b;">No users found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
