<?php
declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

require_once __DIR__ . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function sendJson(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit();
}

function normalizeSearchNumber(string $value, string $fieldLabel): ?float
{
    if ($value === '') {
        return null;
    }

    if (!is_numeric($value)) {
        sendJson([
            'success' => false,
            'message' => $fieldLabel . ' must be a valid number.',
        ], 422);
    }

    return (float) $value;
}

try {
    if (!isUserLoggedIn()) {
        sendJson([
            'success' => false,
            'message' => 'Please log in to continue.',
        ], 401);
    }

    $location = normalizeText(requestString($_GET, 'location'));
    $propertyType = normalizeText(requestString($_GET, 'property_type'));
    $keyword = normalizeText(requestString($_GET, 'keyword'));
    $minPrice = normalizeSearchNumber(normalizeText(requestString($_GET, 'min_price')), 'Minimum price');
    $maxPrice = normalizeSearchNumber(normalizeText(requestString($_GET, 'max_price')), 'Maximum price');
    $minArea = normalizeSearchNumber(normalizeText(requestString($_GET, 'min_area')), 'Minimum area');
    $maxArea = normalizeSearchNumber(normalizeText(requestString($_GET, 'max_area')), 'Maximum area');

    if ($minPrice !== null && $maxPrice !== null && $minPrice > $maxPrice) {
        sendJson([
            'success' => false,
            'message' => 'Minimum price cannot be greater than maximum price.',
        ], 422);
    }

    if ($minArea !== null && $maxArea !== null && $minArea > $maxArea) {
        sendJson([
            'success' => false,
            'message' => 'Minimum area cannot be greater than maximum area.',
        ], 422);
    }

    $allowedPropertyTypes = ['All', 'Residential', 'Commercial', 'Agricultural', 'Industrial', 'Plots'];
    if ($propertyType !== '' && !in_array($propertyType, $allowedPropertyTypes, true)) {
        sendJson([
            'success' => false,
            'message' => 'Invalid property type selected.',
        ], 422);
    }

    $sql = 'SELECT l.id, l.title, l.price, l.area, l.location, l.property_type, l.description, l.amenities, l.images, l.video,
                   l.subscription_type, l.created_at, u.name AS seller_name
            FROM listings l
            INNER JOIN users u ON u.id = l.user_id
            WHERE ' . getListingActiveSql('l.created_at', 'l.subscription_type');
    $types = '';
    $params = [];

    if ($location !== '') {
        $sql .= ' AND l.location LIKE ?';
        $types .= 's';
        $params[] = '%' . $location . '%';
    }

    if ($propertyType !== '' && $propertyType !== 'All') {
        $sql .= ' AND l.property_type = ?';
        $types .= 's';
        $params[] = $propertyType;
    }

    if ($keyword !== '') {
        $sql .= ' AND (l.title LIKE ? OR l.location LIKE ? OR l.description LIKE ?)';
        $types .= 'sss';
        $params[] = '%' . $keyword . '%';
        $params[] = '%' . $keyword . '%';
        $params[] = '%' . $keyword . '%';
    }

    if ($minPrice !== null) {
        $sql .= ' AND l.price >= ?';
        $types .= 'd';
        $params[] = $minPrice;
    }

    if ($maxPrice !== null) {
        $sql .= ' AND l.price <= ?';
        $types .= 'd';
        $params[] = $maxPrice;
    }

    if ($minArea !== null) {
        $sql .= ' AND l.area >= ?';
        $types .= 'd';
        $params[] = $minArea;
    }

    if ($maxArea !== null) {
        $sql .= ' AND l.area <= ?';
        $types .= 'd';
        $params[] = $maxArea;
    }

    $sql .= " ORDER BY FIELD(LOWER(l.subscription_type), 'featured', 'premium', 'basic') ASC, l.created_at DESC LIMIT 24";

    $conn = getDBConnection();
    $stmt = $conn->prepare($sql);

    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $listings = [];
    $savedListingIds = getSavedListingIdsForUser(getCurrentUserId());

    foreach (fetchStatementRows($stmt) as $row) {
        $images = json_decode($row['images'] ?? '[]', true);
        if (!is_array($images)) {
            $images = [];
        }

        $row['subscription_type'] = normalizePlanType($row['subscription_type'] ?? 'basic');
        $row['subscription_name'] = formatPlanName($row['subscription_type']);
        $row['badge_label'] = getPlanBadgeLabel($row['subscription_type']);
        $row['listing_expiry_date'] = getListingExpiryDate($row['created_at'], $row['subscription_type']);
        $row['image'] = $images[0] ?? '';
        $row['is_saved'] = in_array((int) $row['id'], $savedListingIds, true);
        unset($row['images']);
        $listings[] = $row;
    }

    $stmt->close();
    closeDBConnection($conn);

    sendJson([
        'success' => true,
        'count' => count($listings),
        'listings' => $listings,
        'message' => count($listings) === 0 ? 'No results found.' : null,
    ]);
} catch (Throwable $exception) {
    if (isset($stmt) && $stmt instanceof mysqli_stmt) {
        $stmt->close();
    }

    if (isset($conn) && $conn instanceof mysqli) {
        closeDBConnection($conn);
    }

    error_log('Search API failed: ' . $exception->getMessage());
    sendJson([
        'success' => false,
        'message' => 'Unable to load listings right now.',
    ], 500);
}
