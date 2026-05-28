<?php
declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

require_once __DIR__ . '/../config/features.php';
require_once __DIR__ . '/../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    $sessionSavePath = session_save_path();
    $sessionPathWritable = $sessionSavePath !== ''
        && is_dir($sessionSavePath)
        && is_writable($sessionSavePath);

    if (!$sessionPathWritable) {
        $fallbackSessionPath = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'terra_invest_sessions';
        if (!is_dir($fallbackSessionPath)) {
            mkdir($fallbackSessionPath, 0777, true);
        }

        if (is_dir($fallbackSessionPath) && is_writable($fallbackSessionPath)) {
            session_save_path($fallbackSessionPath);
        }
    }

    $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
    $scriptName = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
    $isAdminRequest = str_contains($requestUri, '/admin/') || str_contains($scriptName, '/admin/');

    if ($isAdminRequest) {
        session_name('ADMINSESSID');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/admin',
            'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    } else {
        session_name('USERSESSID');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    session_start();
}

if (!function_exists('str_contains')) {
    function str_contains(string $haystack, string $needle): bool
    {
        return $needle === '' || strpos($haystack, $needle) !== false;
    }
}

if (!function_exists('str_starts_with')) {
    function str_starts_with(string $haystack, string $needle): bool
    {
        return $needle === '' || strncmp($haystack, $needle, strlen($needle)) === 0;
    }
}

function fetchStatementRows(mysqli_stmt $stmt): array
{
    if (method_exists($stmt, 'get_result')) {
        $result = $stmt->get_result();
        if ($result instanceof mysqli_result) {
            $rows = [];

            while ($row = $result->fetch_assoc()) {
                $rows[] = $row;
            }

            return $rows;
        }
    }

    $metadata = $stmt->result_metadata();
    if (!$metadata) {
        return [];
    }

    $row = [];
    $bindings = [];
    while ($field = $metadata->fetch_field()) {
        $row[$field->name] = null;
        $bindings[] = &$row[$field->name];
    }

    call_user_func_array([$stmt, 'bind_result'], $bindings);

    $rows = [];
    while ($stmt->fetch()) {
        $rows[] = array_map(static fn ($value) => $value, $row);
    }

    $metadata->free();

    return $rows;
}

function fetchStatementRow(mysqli_stmt $stmt): ?array
{
    $rows = fetchStatementRows($stmt);

    return $rows[0] ?? null;
}

const APP_NAME = 'Terra Invest Co.';
const IMAGE_UPLOAD_DIR = __DIR__ . '/../assets/uploads/images/';
const VIDEO_UPLOAD_DIR = __DIR__ . '/../assets/uploads/videos/';
const DOCUMENT_UPLOAD_DIR = __DIR__ . '/../uploads/documents/';
const ROOT_IMAGE_UPLOAD_WEB = 'assets/uploads/images/';
const ROOT_VIDEO_UPLOAD_WEB = 'assets/uploads/videos/';
const ROOT_DOCUMENT_UPLOAD_WEB = 'uploads/documents/';
const MAX_IMAGE_SIZE = 5 * 1024 * 1024;
const MAX_VIDEO_SIZE = 20 * 1024 * 1024;
const MAX_DOCUMENT_SIZE = 5 * 1024 * 1024;

function isSubscriptionCheckEnabled(): bool
{
    return ENABLE_SUBSCRIPTION_CHECK;
}

function getAddListingPath(string $prefix = ''): string
{
    return $prefix . 'my-listings.php';
}

function getAddListingCtaLabel(?array $subscription = null): string
{
    return 'My Listings';
}

function getSubscriptionPlans(): array
{
    return [
        'basic' => [
            'name' => 'Basic',
            'price' => 199,
            'listing_limit' => 1,
            'image_limit' => 5,
            'video_allowed' => false,
            'youtube_allowed' => false,
            'duration_days' => 7,
            'visibility' => 'Standard visibility in search',
            'restrictions' => [
                'Cannot upload video',
                'Cannot exceed 5 images',
                'Only 1 active listing allowed',
            ],
        ],
        'premium' => [
            'name' => 'Premium',
            'price' => 499,
            'listing_limit' => 3,
            'image_limit' => 15,
            'video_allowed' => true,
            'youtube_allowed' => false,
            'duration_days' => 30,
            'visibility' => 'Priority placement above Basic listings',
            'restrictions' => [
                'Maximum 3 active listings',
                'Maximum 15 images per listing',
            ],
            'popular' => true,
        ],
        'featured' => [
            'name' => 'Featured',
            'price' => 999,
            'listing_limit' => null,
            'image_limit' => null,
            'video_allowed' => true,
            'youtube_allowed' => true,
            'duration_days' => 60,
            'visibility' => 'Top position in search results',
            'restrictions' => [
                'Unlimited listings',
                'Unlimited images',
            ],
            'recommended' => true,
        ],
    ];
}

function isUserLoggedIn(): bool
{
    return !empty($_SESSION['user_id']);
}

function isAdminAuthenticated(): bool
{
    return !empty($_SESSION['admin_id']);
}

function isAdminPanelAuthenticated(): bool
{
    return isAdminAuthenticated();
}

function getCurrentAdminId(): ?int
{
    return isset($_SESSION['admin_id']) ? (int) $_SESSION['admin_id'] : null;
}

function getCurrentAdminName(): string
{
    return $_SESSION['admin_username'] ?? 'Admin';
}

function authenticateAdminPanel(string $username, string $password): bool
{
    $expectedUsername = strtolower(trim((string) ADMIN_PANEL_USERNAME));
    $submittedUsername = strtolower(trim($username));

    if (!hash_equals($expectedUsername, $submittedUsername)) {
        return false;
    }

    return hash_equals((string) ADMIN_PANEL_PASSWORD, $password);
}

function setAdminAuthenticated(int $adminId, string $username): void
{
    session_regenerate_id(true);
    $_SESSION['admin_id'] = $adminId;
    $_SESSION['admin_username'] = normalizeText($username);
}

function getAdminEmails(): array
{    $raw = getenv('ADMIN_EMAILS');
    if ($raw === false || trim($raw) === '') {
        return ['admin@terrainvest.local', 'terrainverst@gmail.com'];
    }

    $emails = array_filter(array_map(static fn ($email): string => strtolower(trim((string) $email)), explode(',', $raw)), static fn ($email): bool => $email !== '');

    return array_values(array_unique($emails));
}

function isAdminUser(): bool
{
    return false;
}

function canAccessAdminPanel(): bool
{
    return isAdminPanelAuthenticated();
}

function requireAdmin(string $redirect = 'login.php'): void
{
    if (!canAccessAdminPanel()) {
        setFlash('error', 'Please log in as admin to continue.');
        redirectTo($redirect);
    }
}

function isJsonRequest(): bool
{
    $acceptHeader = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
    $requestedWith = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));

    return str_contains($acceptHeader, 'application/json')
        || $requestedWith === 'xmlhttprequest';
}

function respondJson(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($payload);
    exit();
}

function setAuthenticatedUser(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) ($user['id'] ?? 0);
    $_SESSION['user_name'] = normalizeText((string) ($user['name'] ?? ''));
    $_SESSION['user_email'] = strtolower(trim((string) ($user['email'] ?? '')));
}

function getCurrentUserId(): ?int
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
}

function getCurrentUserName(): string
{
    return $_SESSION['user_name'] ?? 'Guest';
}

function getCurrentUserEmail(): string
{
    return $_SESSION['user_email'] ?? '';
}

function formatListingPrice(float $price): string
{
    return 'Rs. ' . number_format($price, 2);
}

function formatListingArea(float $area): string
{
    $squareFeet = number_format($area, 2) . ' sq ft';

    if ($area >= 43560) {
        return $squareFeet . ' / ' . number_format($area / 43560, 2) . ' acres';
    }

    return $squareFeet;
}

function formatListingLocation(string $location): string
{
    $parts = array_values(array_filter(array_map('trim', explode(',', $location)), static fn ($part): bool => $part !== ''));

    if (count($parts) >= 2) {
        return $parts[0] . ', ' . $parts[count($parts) - 1];
    }

    return $location;
}

function parseListingAmenities(string $amenities): array
{
    if (trim($amenities) === '') {
        return [];
    }

    $items = preg_split('/[\r\n,]+/', $amenities) ?: [];

    return array_values(array_filter(array_map('normalizeText', $items), static fn ($item): bool => $item !== ''));
}

function normalizePlanType(string $planType): string
{
    return strtolower(normalizeText($planType));
}

function getPlanConfig(string $planType): ?array
{
    $planType = normalizePlanType($planType);
    $plans = getSubscriptionPlans();

    return $plans[$planType] ?? null;
}

function formatPlanName(string $planType): string
{
    $plan = getPlanConfig($planType);

    return $plan['name'] ?? ucfirst(normalizePlanType($planType));
}

function getPlanBadgeLabel(string $planType): string
{
    $planType = normalizePlanType($planType);

    if ($planType === 'featured') {
        return 'Featured';
    }

    if ($planType === 'premium') {
        return 'Premium';
    }

    return 'Basic';
}

function getPlanCardClass(string $planType): string
{
    return 'plan-' . normalizePlanType($planType);
}

function getListingPlanCaseSql(string $columnName): string
{
    return "CASE
        WHEN LOWER({$columnName}) = 'featured' THEN 60
        WHEN LOWER({$columnName}) = 'premium' THEN 30
        ELSE 7
    END";
}

function getListingActiveSql(string $createdAtColumn = 'created_at', string $planTypeColumn = 'subscription_type'): string
{
    $durationSql = getListingPlanCaseSql($planTypeColumn);

    return "DATE_ADD({$createdAtColumn}, INTERVAL {$durationSql} DAY) >= NOW()";
}

function getListingExpiryDate(string $createdAt, string $planType): string
{
    $plan = getPlanConfig($planType);
    $durationDays = $plan['duration_days'] ?? 7;

    return date('Y-m-d H:i:s', strtotime($createdAt . ' +' . $durationDays . ' days'));
}

function formatDisplayDate(string $value, string $format = 'd M Y'): string
{
    $timestamp = strtotime($value);
    if (!$timestamp) {
        return '';
    }

    return date($format, $timestamp);
}

function countActiveListingsForUser(int $userId): int
{
    $conn = getDBConnection();
    $activeListingSql = getListingActiveSql('created_at', 'subscription_type');
    $stmt = $conn->prepare(
        "SELECT COUNT(*) AS total
         FROM listings
         WHERE user_id = ?
           AND {$activeListingSql}"
    );
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $row = fetchStatementRow($stmt);
    $total = (int) (($row['total'] ?? 0));
    $stmt->close();
    closeDBConnection($conn);

    return $total;
}

function redirectTo(string $path): void
{
    header('Location: ' . $path);
    exit();
}

function requireLogin(string $redirectPath = '../index.php'): void
{
    if (!isUserLoggedIn()) {
        setFlash('error', 'Please log in to continue.');
        redirectTo($redirectPath);
    }
}

function esc(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

function getFlash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    return $flash;
}

function getActiveSubscription(?int $userId = null): ?array
{
    if (!isSubscriptionCheckEnabled()) {
        return null;
    }

    $userId = $userId ?? getCurrentUserId();
    if (!$userId) {
        return null;
    }

    $conn = getDBConnection();
    $subscriptionExpirySql = "DATE_ADD(created_at, INTERVAL " . getListingPlanCaseSql('plan_type') . " DAY)";
    $stmt = $conn->prepare(
        "SELECT id, user_id, plan_type, created_at, {$subscriptionExpirySql} AS expiry_date
         FROM subscriptions
         WHERE user_id = ?
           AND {$subscriptionExpirySql} >= NOW()
         ORDER BY created_at DESC, id DESC
         LIMIT 1"
    );
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $subscription = fetchStatementRow($stmt);
    $stmt->close();
    closeDBConnection($conn);

    if ($subscription) {
        $subscription['plan_type'] = normalizePlanType($subscription['plan_type']);
        $subscription['plan_name'] = formatPlanName($subscription['plan_type']);
        $subscription['badge_label'] = getPlanBadgeLabel($subscription['plan_type']);
        $plan = getPlanConfig($subscription['plan_type']) ?? [];
        $subscription['listing_limit'] = isset($plan['listing_limit']) && $plan['listing_limit'] !== null
            ? (int) $plan['listing_limit']
            : null;
        $subscription['image_limit'] = isset($plan['image_limit']) && $plan['image_limit'] !== null
            ? (int) $plan['image_limit']
            : null;
        $subscription['video_allowed'] = (bool) ($plan['video_allowed'] ?? false);
        $subscription['youtube_allowed'] = (bool) ($plan['youtube_allowed'] ?? false);
    }

    return $subscription;
}

function requireSubscription(): array
{
    if (!isSubscriptionCheckEnabled()) {
        /*
         * Subscription check temporarily disabled.
         * Re-enable by setting ENABLE_SUBSCRIPTION_CHECK = true in config/features.php
         * or in the server environment.
         */
        return [
            'id' => null,
            'user_id' => getCurrentUserId(),
            'plan_type' => 'basic',
            'plan_name' => 'Temporary Free Access',
            'badge_label' => 'Free Access',
            'expiry_date' => date('Y-m-d H:i:s', strtotime('+10 years')),
            'listing_limit' => null,
            'image_limit' => null,
            'video_allowed' => true,
            'youtube_allowed' => true,
            'subscription_check_disabled' => true,
        ];
    }

    $subscription = getActiveSubscription();

    if (!$subscription) {
        setFlash('error', 'Please select a subscription plan before adding a listing.');
        redirectTo('../pages/subscription.php');
    }

    return $subscription;
}

function normalizeText(string $value): string
{
    return trim(preg_replace('/\s+/', ' ', $value));
}

function requestString(array $source, string $key, string $default = ''): string
{
    if (!array_key_exists($key, $source)) {
        return $default;
    }

    $value = $source[$key];
    if (is_array($value) || is_object($value)) {
        return $default;
    }

    return (string) $value;
}

function textLength(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value) : strlen($value);
}

function textExcerpt(string $value, int $limit, string $suffix = '...'): string
{
    if ($limit <= 0) {
        return '';
    }

    if (function_exists('mb_strimwidth')) {
        return mb_strimwidth($value, 0, $limit, $suffix);
    }

    return strlen($value) > $limit ? substr($value, 0, max(0, $limit - strlen($suffix))) . $suffix : $value;
}

function validateExternalUrl(string $url): bool
{
    if ($url === '') {
        return true;
    }

    if (filter_var($url, FILTER_VALIDATE_URL) === false) {
        return false;
    }

    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
    return in_array($scheme, ['http', 'https'], true);
}

function isExternalUrl(string $value): bool
{
    return (bool) preg_match('/^https?:\/\//i', $value);
}

function ensureUploadDirectory(string $path): void
{
    if (!is_dir($path)) {
        mkdir($path, 0777, true);
    }
}

function buildUploadName(string $originalName): string
{
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    return uniqid('file_', true) . '.' . $extension;
}

function sanitizeUploadedBaseName(string $originalName): string
{
    $baseName = basename($originalName);
    $baseName = preg_replace('/[^A-Za-z0-9._-]/', '_', $baseName) ?? '';
    $baseName = trim($baseName, '._-');

    return $baseName !== '' ? $baseName : 'document';
}

function storeUploadedFile(array $file, string $targetDir, array $allowedExtensions, int $maxSize, string $webPrefix): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'File upload failed.'];
    }

    if (($file['size'] ?? 0) > $maxSize) {
        return ['success' => false, 'message' => 'File exceeds the allowed size limit.'];
    }

    $extension = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
    if (!in_array($extension, $allowedExtensions, true)) {
        return ['success' => false, 'message' => 'Invalid file format uploaded.'];
    }

    $mimeMap = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'mp4' => 'video/mp4',
    ];
    $detectedMime = $file['type'] ?? '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $detectedMime = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
        }
    }

    if (isset($mimeMap[$extension]) && $detectedMime !== $mimeMap[$extension]) {
        return ['success' => false, 'message' => 'Uploaded file content does not match the selected format.'];
    }

    ensureUploadDirectory($targetDir);
    $fileName = buildUploadName($file['name']);
    $destination = $targetDir . $fileName;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['success' => false, 'message' => 'Unable to save uploaded file.'];
    }

    return [
        'success' => true,
        'path' => $webPrefix . $fileName,
    ];
}

function storeDocumentFile(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Upload failed. Try again'];
    }

    if (($file['size'] ?? 0) > MAX_DOCUMENT_SIZE) {
        return ['success' => false, 'message' => 'File size must be less than 5MB'];
    }

    $originalName = sanitizeUploadedBaseName((string) ($file['name'] ?? ''));
    $nameParts = explode('.', $originalName);
    if (count($nameParts) > 2) {
        return ['success' => false, 'message' => 'Only PDF, JPG, PNG files are allowed'];
    }

    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png'];
    if (!in_array($extension, $allowedExtensions, true)) {
        return ['success' => false, 'message' => 'Only PDF, JPG, PNG files are allowed'];
    }

    $dangerousExtensions = ['php', 'php3', 'php4', 'php5', 'php7', 'phtml', 'phar', 'exe', 'sh', 'bat', 'cmd', 'com', 'js', 'jsp', 'asp', 'aspx'];
    foreach ($nameParts as $index => $part) {
        if ($index === count($nameParts) - 1) {
            continue;
        }

        if (in_array(strtolower($part), $dangerousExtensions, true)) {
            return ['success' => false, 'message' => 'Only PDF, JPG, PNG files are allowed'];
        }
    }

    $allowedMimes = ['application/pdf', 'image/jpeg', 'image/png'];
    $detectedMime = '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $detectedMime = (string) finfo_file($finfo, (string) ($file['tmp_name'] ?? ''));
            finfo_close($finfo);
        }
    }

    if ($detectedMime === '' || !in_array($detectedMime, $allowedMimes, true)) {
        return ['success' => false, 'message' => 'Only PDF, JPG, PNG files are allowed'];
    }

    ensureUploadDirectory(DOCUMENT_UPLOAD_DIR);
    $storedName = uniqid('', true) . '_' . $originalName;
    $destination = DOCUMENT_UPLOAD_DIR . $storedName;

    if (!move_uploaded_file((string) ($file['tmp_name'] ?? ''), $destination)) {
        return ['success' => false, 'message' => 'Upload failed. Try again'];
    }

    return [
        'success' => true,
        'path' => ROOT_DOCUMENT_UPLOAD_WEB . $storedName,
    ];
}

function deleteStoredAsset(string $path): void
{
    $normalizedPath = trim(str_replace('\\', '/', $path));
    if ($normalizedPath === '') {
        return;
    }

    $relativePath = null;
    if (str_starts_with($normalizedPath, ROOT_IMAGE_UPLOAD_WEB)) {
        $relativePath = substr($normalizedPath, strlen(ROOT_IMAGE_UPLOAD_WEB));
        $baseDir = IMAGE_UPLOAD_DIR;
    } elseif (str_starts_with($normalizedPath, ROOT_VIDEO_UPLOAD_WEB)) {
        $relativePath = substr($normalizedPath, strlen(ROOT_VIDEO_UPLOAD_WEB));
        $baseDir = VIDEO_UPLOAD_DIR;
    } elseif (str_starts_with($normalizedPath, ROOT_DOCUMENT_UPLOAD_WEB)) {
        $relativePath = substr($normalizedPath, strlen(ROOT_DOCUMENT_UPLOAD_WEB));
        $baseDir = DOCUMENT_UPLOAD_DIR;
    } else {
        return;
    }

    if ($relativePath === false || $relativePath === '' || preg_match('#(^|/)\.\.(/|$)#', $relativePath)) {
        return;
    }

    $fullPath = realpath($baseDir . $relativePath);
    $basePath = realpath($baseDir);
    if ($fullPath && $basePath && str_starts_with(str_replace('\\', '/', $fullPath), str_replace('\\', '/', $basePath)) && is_file($fullPath)) {
        unlink($fullPath);
    }
}

function hydrateListingRow(array $listing): array
{
    $listing['subscription_type'] = normalizePlanType($listing['subscription_type'] ?? 'basic');
    $listing['subscription_name'] = formatPlanName($listing['subscription_type']);
    $listing['badge_label'] = getPlanBadgeLabel($listing['subscription_type']);
    $listing['listing_expiry_date'] = getListingExpiryDate($listing['created_at'], $listing['subscription_type']);
    $listing['image_list'] = json_decode($listing['images'] ?? '[]', true) ?: [];
    $listing['image'] = $listing['image_list'][0] ?? '';

    return $listing;
}

function getListingsForUser(int $userId): array
{
    $conn = getDBConnection();
    $stmt = $conn->prepare(
        'SELECT *
         FROM listings
         WHERE user_id = ?
         ORDER BY created_at DESC, id DESC'
    );
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $listings = [];

    foreach (fetchStatementRows($stmt) as $listing) {
        $listings[] = hydrateListingRow($listing);
    }

    $stmt->close();
    closeDBConnection($conn);

    return $listings;
}

function ensureSavedPropertiesTable(mysqli $conn): void
{
    static $isEnsured = false;
    if ($isEnsured) {
        return;
    }

    $conn->query(
        'CREATE TABLE IF NOT EXISTS saved_properties (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            listing_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_saved_user_listing (user_id, listing_id),
            INDEX idx_saved_user_id (user_id),
            INDEX idx_saved_listing_id (listing_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $isEnsured = true;
}

function ensureRecentlyViewedPropertiesTable(mysqli $conn): void
{
    static $isEnsured = false;
    if ($isEnsured) {
        return;
    }

    $conn->query(
        'CREATE TABLE IF NOT EXISTS recently_viewed (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            listing_id INT NOT NULL,
            viewed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_recently_viewed_user_listing (user_id, listing_id),
            INDEX idx_recently_viewed_user_id (user_id),
            INDEX idx_recently_viewed_listing_id (listing_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $isEnsured = true;
}

function isPropertySaved(int $listingId, ?int $userId = null): bool
{
    $userId = $userId ?? getCurrentUserId();
    if ($listingId <= 0 || $userId <= 0) {
        return false;
    }

    $conn = getDBConnection();
    ensureSavedPropertiesTable($conn);
    $stmt = $conn->prepare(
        'SELECT 1
         FROM saved_properties
         WHERE user_id = ?
           AND listing_id = ?
         LIMIT 1'
    );
    $stmt->bind_param('ii', $userId, $listingId);
    $stmt->execute();
    $row = fetchStatementRow($stmt);
    $stmt->close();
    closeDBConnection($conn);

    return $row !== null;
}

function getSavedListingIdsForUser(int $userId): array
{
    if ($userId <= 0) {
        return [];
    }

    $conn = getDBConnection();
    ensureSavedPropertiesTable($conn);
    $stmt = $conn->prepare(
        'SELECT listing_id
         FROM saved_properties
         WHERE user_id = ?
         ORDER BY created_at DESC'
    );
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $rows = fetchStatementRows($stmt);
    $stmt->close();
    closeDBConnection($conn);

    return array_map(static fn (array $row): int => (int) ($row['listing_id'] ?? 0), $rows);
}

function getSavedProperties(int $userId): array
{
    if ($userId <= 0) {
        return [];
    }

    $conn = getDBConnection();
    ensureSavedPropertiesTable($conn);
    $stmt = $conn->prepare(
        'SELECT l.*
         FROM listings l
         INNER JOIN saved_properties s ON s.listing_id = l.id
         WHERE s.user_id = ?
         ORDER BY s.created_at DESC'
    );
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $properties = [];

    foreach (fetchStatementRows($stmt) as $listing) {
        $properties[] = hydrateListingRow($listing);
    }

    $stmt->close();
    closeDBConnection($conn);

    return $properties;
}

function toggleSavedProperty(int $listingId, bool $save, ?int $userId = null): bool
{
    $userId = $userId ?? getCurrentUserId();
    if ($listingId <= 0 || $userId <= 0) {
        return false;
    }

    $conn = getDBConnection();
    ensureSavedPropertiesTable($conn);

    if ($save) {
        $stmt = $conn->prepare(
            'INSERT INTO saved_properties (user_id, listing_id)
             VALUES (?, ?)
             ON DUPLICATE KEY UPDATE created_at = CURRENT_TIMESTAMP'
        );
        $stmt->bind_param('ii', $userId, $listingId);
    } else {
        $stmt = $conn->prepare(
            'DELETE FROM saved_properties
             WHERE user_id = ?
               AND listing_id = ?'
        );
        $stmt->bind_param('ii', $userId, $listingId);
    }

    $success = $stmt->execute();
    $stmt->close();
    closeDBConnection($conn);

    return $success;
}

function recordRecentlyViewedProperty(int $listingId, int $userId): bool
{
    if ($listingId <= 0 || $userId <= 0) {
        return false;
    }

    $conn = getDBConnection();
    ensureRecentlyViewedPropertiesTable($conn);
    $stmt = $conn->prepare(
        'INSERT INTO recently_viewed (user_id, listing_id, viewed_at)
         VALUES (?, ?, CURRENT_TIMESTAMP)
         ON DUPLICATE KEY UPDATE viewed_at = CURRENT_TIMESTAMP'
    );
    $stmt->bind_param('ii', $userId, $listingId);
    $success = $stmt->execute();
    $stmt->close();
    closeDBConnection($conn);

    return $success;
}

function getRecentlyViewedProperties(int $userId): array
{
    if ($userId <= 0) {
        return [];
    }

    $conn = getDBConnection();
    ensureRecentlyViewedPropertiesTable($conn);
    $stmt = $conn->prepare(
        'SELECT l.*, v.viewed_at
         FROM listings l
         INNER JOIN recently_viewed v ON v.listing_id = l.id
         WHERE v.user_id = ?
         ORDER BY v.viewed_at DESC'
    );
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $properties = [];

    foreach (fetchStatementRows($stmt) as $listing) {
        $properties[] = hydrateListingRow($listing) + ['viewed_at' => (string) ($listing['viewed_at'] ?? '')];
    }

    $stmt->close();
    closeDBConnection($conn);

    return $properties;
}

function ensureListingDocumentsTable(mysqli $conn): void
{
    static $isEnsured = false;
    if ($isEnsured) {
        return;
    }

    $conn->query(
        'CREATE TABLE IF NOT EXISTS listing_documents (
            id INT AUTO_INCREMENT PRIMARY KEY,
            listing_id INT NOT NULL,
            doc_type VARCHAR(64) NOT NULL,
            file_path VARCHAR(255) NOT NULL,
            verification_status VARCHAR(64) NOT NULL DEFAULT "Available",
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_listing_documents_listing_id (listing_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $isEnsured = true;
}

function saveListingDocuments(int $listingId, array $documents): void
{
    if ($listingId <= 0 || $documents === []) {
        return;
    }

    $conn = getDBConnection();
    ensureListingDocumentsTable($conn);

    $deleteStmt = $conn->prepare('DELETE FROM listing_documents WHERE listing_id = ?');
    $deleteStmt->bind_param('i', $listingId);
    $deleteStmt->execute();
    $deleteStmt->close();

    $insertStmt = $conn->prepare(
        'INSERT INTO listing_documents (listing_id, doc_type, file_path, verification_status)
         VALUES (?, ?, ?, ?)'
    );

    foreach ($documents as $docType => $docData) {
        $filePath = trim((string) ($docData['path'] ?? ''));
        if ($filePath === '') {
            continue;
        }

        $status = trim((string) ($docData['status'] ?? 'Available'));
        if ($status === '') {
            $status = 'Available';
        }

        $insertStmt->bind_param('isss', $listingId, $docType, $filePath, $status);
        $insertStmt->execute();
    }

    $insertStmt->close();
    closeDBConnection($conn);
}

function getListingDocuments(int $listingId): array
{
    if ($listingId <= 0) {
        return [];
    }

    $conn = getDBConnection();
    ensureListingDocumentsTable($conn);
    $stmt = $conn->prepare(
        'SELECT doc_type, file_path, verification_status
         FROM listing_documents
         WHERE listing_id = ?'
    );
    $stmt->bind_param('i', $listingId);
    $stmt->execute();
    $documents = [];

    foreach (fetchStatementRows($stmt) as $row) {
        $documents[(string) $row['doc_type']] = [
            'path' => (string) ($row['file_path'] ?? ''),
            'status' => (string) ($row['verification_status'] ?? ''),
        ];
    }

    $stmt->close();
    closeDBConnection($conn);

    return $documents;
}

function deleteListingForUser(int $listingId, int $userId): bool
{
    $conn = getDBConnection();
    ensureListingDocumentsTable($conn);
    $selectStmt = $conn->prepare(
        'SELECT images, video
         FROM listings
         WHERE id = ?
           AND user_id = ?
         LIMIT 1'
    );
    $selectStmt->bind_param('ii', $listingId, $userId);
    $selectStmt->execute();
    $listing = fetchStatementRow($selectStmt);
    $selectStmt->close();

    if (!$listing) {
        closeDBConnection($conn);
        return false;
    }

    $deleteStmt = $conn->prepare(
        'DELETE FROM listings
         WHERE id = ?
           AND user_id = ?
         LIMIT 1'
    );
    $deleteStmt->bind_param('ii', $listingId, $userId);
    $deleteStmt->execute();
    $deleted = $deleteStmt->affected_rows > 0;
    $deleteStmt->close();

    if ($deleted) {
        $images = json_decode($listing['images'] ?? '[]', true);
        if (is_array($images)) {
            foreach ($images as $imagePath) {
                deleteStoredAsset((string) $imagePath);
            }
        }

        $videoPath = (string) ($listing['video'] ?? '');
        if ($videoPath !== '' && !isExternalUrl($videoPath)) {
            deleteStoredAsset($videoPath);
        }

        $docStmt = $conn->prepare(
            'SELECT file_path
             FROM listing_documents
             WHERE listing_id = ?'
        );
        $docStmt->bind_param('i', $listingId);
        $docStmt->execute();
        foreach (fetchStatementRows($docStmt) as $doc) {
            deleteStoredAsset((string) ($doc['file_path'] ?? ''));
        }
        $docStmt->close();

        $deleteDocStmt = $conn->prepare('DELETE FROM listing_documents WHERE listing_id = ?');
        $deleteDocStmt->bind_param('i', $listingId);
        $deleteDocStmt->execute();
        $deleteDocStmt->close();
    }

    closeDBConnection($conn);

    return $deleted;
}

function getListingById(int $listingId): ?array
{
    $conn = getDBConnection();
    $stmt = $conn->prepare(
        'SELECT l.*, u.name AS seller_name, u.email AS seller_email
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

    if ($listing) {
        $listing = hydrateListingRow($listing);
        $documents = getListingDocuments((int) $listing['id']);
        $listing['document_7_12'] = (string) ($documents['document_7_12']['path'] ?? '');
        $listing['document_ferfar'] = (string) ($documents['document_ferfar']['path'] ?? '');
        $listing['document_title_report'] = (string) ($documents['document_title_report']['path'] ?? '');
        $listing['document_status_7_12'] = (string) ($documents['document_7_12']['status'] ?? 'Available');
        $listing['document_status_ferfar'] = (string) ($documents['document_ferfar']['status'] ?? 'Updated');
        $listing['document_status_title_report'] = (string) ($documents['document_title_report']['status'] ?? 'Verified');
    }

    return $listing;
}

function ensureConversationTables(mysqli $conn): void
{
    static $isEnsured = false;
    if ($isEnsured) {
        return;
    }

    $conn->query(
        'CREATE TABLE IF NOT EXISTS conversations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            listing_id INT NOT NULL,
            user_id INT NOT NULL,
            admin_id INT NOT NULL,
            status VARCHAR(32) NOT NULL DEFAULT "open",
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_conversations_listing_id (listing_id),
            INDEX idx_conversations_user_id (user_id),
            INDEX idx_conversations_admin_id (admin_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $conn->query(
        'CREATE TABLE IF NOT EXISTS conversation_messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            conversation_id INT NOT NULL,
            sender_type ENUM("user", "admin") NOT NULL,
            sender_id INT NOT NULL,
            message TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            is_read TINYINT(1) NOT NULL DEFAULT 0,
            INDEX idx_conversation_messages_conversation_id (conversation_id),
            INDEX idx_conversation_messages_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $isEnsured = true;
}

function getConversationById(int $conversationId): ?array
{
    if ($conversationId <= 0) {
        return null;
    }

    $conn = getDBConnection();
    ensureConversationTables($conn);
    $stmt = $conn->prepare(
        'SELECT *
         FROM conversations
         WHERE id = ?
         LIMIT 1'
    );
    $stmt->bind_param('i', $conversationId);
    $stmt->execute();
    $conversation = fetchStatementRow($stmt);
    $stmt->close();
    closeDBConnection($conn);

    return $conversation;
}

function getConversationByListingForUser(int $listingId, int $userId): ?array
{
    if ($listingId <= 0 || $userId <= 0) {
        return null;
    }

    $conn = getDBConnection();
    ensureConversationTables($conn);
    $stmt = $conn->prepare(
        'SELECT *
         FROM conversations
         WHERE listing_id = ?
           AND user_id = ?
         ORDER BY updated_at DESC
         LIMIT 1'
    );
    $stmt->bind_param('ii', $listingId, $userId);
    $stmt->execute();
    $conversation = fetchStatementRow($stmt);
    $stmt->close();
    closeDBConnection($conn);

    return $conversation;
}

function getOrCreateConversationForUser(int $listingId, int $userId): array
{
    $conversation = getConversationByListingForUser($listingId, $userId);
    if ($conversation) {
        return $conversation;
    }

    $adminId = ADMIN_PANEL_USER_ID;
    $conn = getDBConnection();
    ensureConversationTables($conn);
    $stmt = $conn->prepare(
        'INSERT INTO conversations (listing_id, user_id, admin_id, status)
         VALUES (?, ?, ?, "open")'
    );
    $stmt->bind_param('iii', $listingId, $userId, $adminId);
    $stmt->execute();
    $conversationId = (int) $stmt->insert_id;
    $stmt->close();
    closeDBConnection($conn);

    return getConversationById($conversationId) ?? [];
}

function saveConversationMessage(int $conversationId, string $senderType, int $senderId, string $message): bool
{
    if ($conversationId <= 0 || $senderId <= 0 || trim($message) === '') {
        return false;
    }

    $senderType = $senderType === 'admin' ? 'admin' : 'user';
    $conn = getDBConnection();
    ensureConversationTables($conn);

    $stmt = $conn->prepare(
        'INSERT INTO conversation_messages (conversation_id, sender_type, sender_id, message)
         VALUES (?, ?, ?, ?)'
    );
    $stmt->bind_param('issus', $conversationId, $senderType, $senderId, $message);
    $success = $stmt->execute();
    $stmt->close();

    if ($success) {
        $update = $conn->prepare('UPDATE conversations SET updated_at = CURRENT_TIMESTAMP WHERE id = ?');
        $update->bind_param('i', $conversationId);
        $update->execute();
        $update->close();
    }

    closeDBConnection($conn);

    return $success;
}

function getConversationMessages(int $conversationId): array
{
    if ($conversationId <= 0) {
        return [];
    }

    $conn = getDBConnection();
    ensureConversationTables($conn);
    $stmt = $conn->prepare(
        'SELECT id, sender_type, sender_id, message, created_at, is_read
         FROM conversation_messages
         WHERE conversation_id = ?
         ORDER BY created_at ASC'
    );
    $stmt->bind_param('i', $conversationId);
    $stmt->execute();
    $messages = fetchStatementRows($stmt);
    $stmt->close();
    closeDBConnection($conn);

    return $messages;
}

function getUserConversations(int $userId): array
{
    $conn = getDBConnection();
    ensureConversationTables($conn);
    $stmt = $conn->prepare(
        'SELECT c.*, l.title AS property_title, l.images AS property_images,
                (SELECT message FROM conversation_messages WHERE conversation_id = c.id ORDER BY created_at DESC LIMIT 1) AS last_message,
                (SELECT created_at FROM conversation_messages WHERE conversation_id = c.id ORDER BY created_at DESC LIMIT 1) AS last_message_at
         FROM conversations c
         INNER JOIN listings l ON l.id = c.listing_id
         WHERE c.user_id = ?
         ORDER BY c.updated_at DESC'
    );
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $conversations = fetchStatementRows($stmt);
    $stmt->close();
    closeDBConnection($conn);

    return array_map(static function (array $conversation) {
        $images = json_decode((string) ($conversation['property_images'] ?? '[]'), true);
        $conversation['property_image'] = is_array($images) ? (string) ($images[0] ?? '') : '';
        $conversation['last_message'] = trim((string) ($conversation['last_message'] ?? 'No messages yet'));
        $conversation['last_message_at'] = (string) ($conversation['last_message_at'] ?? $conversation['updated_at']);
        return $conversation;
    }, $conversations);
}

function getAdminConversations(int $adminId = ADMIN_PANEL_USER_ID): array
{
    $conn = getDBConnection();
    ensureConversationTables($conn);
    $stmt = $conn->prepare(
        'SELECT c.*, l.title AS property_title, l.images AS property_images, u.name AS user_name,
                (SELECT message FROM conversation_messages WHERE conversation_id = c.id ORDER BY created_at DESC LIMIT 1) AS last_message,
                (SELECT created_at FROM conversation_messages WHERE conversation_id = c.id ORDER BY created_at DESC LIMIT 1) AS last_message_at
         FROM conversations c
         INNER JOIN listings l ON l.id = c.listing_id
         INNER JOIN users u ON u.id = c.user_id
         WHERE c.admin_id = ?
         ORDER BY c.updated_at DESC'
    );
    $stmt->bind_param('i', $adminId);
    $stmt->execute();
    $conversations = fetchStatementRows($stmt);
    $stmt->close();
    closeDBConnection($conn);

    return array_map(static function (array $conversation) {
        $images = json_decode((string) ($conversation['property_images'] ?? '[]'), true);
        $conversation['property_image'] = is_array($images) ? (string) ($images[0] ?? '') : '';
        $conversation['last_message'] = trim((string) ($conversation['last_message'] ?? 'No messages yet'));
        $conversation['last_message_at'] = (string) ($conversation['last_message_at'] ?? $conversation['updated_at']);
        return $conversation;
    }, $conversations);
}

function updateConversationStatus(int $conversationId, string $status): bool
{
    if ($conversationId <= 0 || trim($status) === '') {
        return false;
    }

    $conn = getDBConnection();
    ensureConversationTables($conn);
    $stmt = $conn->prepare('UPDATE conversations SET status = ? WHERE id = ?');
    $stmt->bind_param('si', $status, $conversationId);
    $success = $stmt->execute();
    $stmt->close();
    closeDBConnection($conn);

    return $success;
}
?>
