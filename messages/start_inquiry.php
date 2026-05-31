<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$listingId = (int) requestString($_POST, 'listing_id');
$listing = null;

if ($listingId > 0) {
    $conn = getDBConnection();
    $stmt = $conn->prepare(
        'SELECT l.id, l.title, l.location, u.name AS seller_name
         FROM listings l
         INNER JOIN users u ON u.id = l.user_id
         WHERE l.id = ?
         LIMIT 1'
    );
    $stmt->bind_param('i', $listingId);
    $stmt->execute();
    $listing = fetchStatementRow($stmt);
    $stmt->close();
    closeDBConnection($conn);
}

if (!$listing) {
    setFlash('error', 'The selected listing could not be found.');
    redirectTo('../search.php');
}

redirectTo('../' . buildContactSellerUrl('contact.php', $listing));
