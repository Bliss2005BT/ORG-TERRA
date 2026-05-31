<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requireAdmin();

$pageTitle = 'Inquiries';
$inquiries = [];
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
    $stmt = $conn->prepare('SELECT * FROM contact_inquiry' . $orderSql);
    $stmt->execute();
    $inquiries = fetchStatementRows($stmt);
    $stmt->close();
    closeDBConnection($conn);
} catch (Throwable $throwable) {
    if (isset($conn) && $conn instanceof mysqli) {
        closeDBConnection($conn);
    }
    setFlash('error', 'Unable to load contact inquiries from contact_inquiry.');
}

$valueFor = static function (array $row, array $candidates): string {
    foreach ($candidates as $candidate) {
        if (array_key_exists($candidate, $row) && trim((string) $row[$candidate]) !== '') {
            return (string) $row[$candidate];
        }
    }

    return '';
};
?>
<?php require_once __DIR__ . '/../includes/admin_header.php'; ?>
    <section class="admin-card admin-card-grid">
        <div style="grid-column: 1 / -1;">
            <h2>Property Inquiries</h2>
            <p>Inbound inquiries stored in the existing contact_inquiry table.</p>
            <div style="overflow-x:auto; margin-top:22px;">
                <table style="width:100%; border-collapse: collapse;">
                    <thead>
                        <tr style="text-align:left; color:#475569; font-size:14px; border-bottom:1px solid rgba(15,23,42,0.08);">
                            <th style="padding:12px 10px;">Property</th>
                            <th style="padding:12px 10px;">Customer</th>
                            <th style="padding:12px 10px;">Email</th>
                            <th style="padding:12px 10px;">Phone</th>
                            <th style="padding:12px 10px;">Message</th>
                            <th style="padding:12px 10px;">Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($inquiries as $inquiry): ?>
                            <tr>
                                <td style="padding:12px 10px; font-weight:600;">
                                    <?php echo esc($valueFor($inquiry, ['property_title', 'title', 'property_id', 'listing_id'])); ?>
                                </td>
                                <td style="padding:12px 10px;">
                                    <?php echo esc($valueFor($inquiry, ['full_name', 'customer_name', 'name', 'user_name'])); ?>
                                </td>
                                <td style="padding:12px 10px;">
                                    <?php echo esc($valueFor($inquiry, ['email', 'customer_email'])); ?>
                                </td>
                                <td style="padding:12px 10px;">
                                    <?php echo esc($valueFor($inquiry, ['phone', 'customer_phone', 'mobile'])); ?>
                                </td>
                                <td style="padding:12px 10px;">
                                    <?php echo esc(textExcerpt($valueFor($inquiry, ['message', 'inquiry_message', 'comments']), 80)); ?>
                                </td>
                                <td style="padding:12px 10px;">
                                    <?php echo esc($valueFor($inquiry, ['created_at'])); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($inquiries)): ?>
                            <tr><td colspan="6" style="padding:18px 10px; color:#64748b;">No inquiries found in contact_inquiry.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
