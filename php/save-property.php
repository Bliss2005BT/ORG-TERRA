<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();
requireValidCsrfToken(true);

$listingId = (int) requestString($_POST, 'listing_id');
$action = trim((string) requestString($_POST, 'action'));

if ($listingId <= 0 || !in_array($action, ['save', 'unsave'], true)) {
    respondJson(['success' => false, 'message' => 'Invalid parameters.'], 400);
}

$userId = getCurrentUserId();
if (!$userId) {
    respondJson(['success' => false, 'message' => 'Please log in to save properties.'], 401);
}

$save = $action === 'save';
$success = toggleSavedProperty($listingId, $save, $userId);
if (!$success) {
    respondJson(['success' => false, 'message' => 'Unable to update saved properties.'], 500);
}

respondJson([
    'success' => true,
    'message' => $save ? 'Property saved.' : 'Property removed from wishlist.',
    'is_saved' => $save,
]);
?>
