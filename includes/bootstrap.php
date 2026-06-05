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
            if (!mkdir($fallbackSessionPath, 0777, true)) {
                error_log('Failed to create session directory: ' . $fallbackSessionPath);
            }
        }

        if (is_dir($fallbackSessionPath) && is_writable($fallbackSessionPath)) {
            session_save_path($fallbackSessionPath);
        } else {
            if (!is_dir($fallbackSessionPath)) {
                error_log('Session path does not exist and could not be created: ' . $fallbackSessionPath);
            } elseif (!is_writable($fallbackSessionPath)) {
                error_log('Session path is not writable: ' . $fallbackSessionPath . ' (permissions issue)');
            }
        }
    }

    session_name('USERSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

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
            'video_allowed' => true,
            'youtube_allowed' => false,
            'duration_days' => 7,
            'visibility' => 'Standard visibility in search',
            'restrictions' => [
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

function getCsrfToken(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrfInput(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(getCsrfToken(), ENT_QUOTES, 'UTF-8') . '">';
}

function csrfMetaTag(): string
{
    return '<meta name="csrf-token" content="' . htmlspecialchars(getCsrfToken(), ENT_QUOTES, 'UTF-8') . '">';
}

function getSubmittedCsrfToken(): string
{
    $headerToken = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if ($headerToken !== '') {
        return $headerToken;
    }

    return requestString($_POST, 'csrf_token');
}

function isValidCsrfToken(?string $token = null): bool
{
    $sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
    $token = $token ?? getSubmittedCsrfToken();

    return $sessionToken !== '' && $token !== '' && hash_equals($sessionToken, $token);
}

function requireValidCsrfToken(bool $jsonResponse = false): void
{
    if (isValidCsrfToken()) {
        return;
    }

    if ($jsonResponse || isJsonRequest()) {
        respondJson(['success' => false, 'message' => 'Your session expired. Please refresh and try again.'], 419);
    }

    setFlash('error', 'Your session expired. Please refresh and try again.');
    $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
    redirectTo(str_starts_with($requestUri, '/') ? $requestUri : 'index.php');
}

function setAuthenticatedUser(array $user): void
{
    session_regenerate_id(true);
    unset($_SESSION['csrf_token']);
    unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['admin_email']);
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
    if (isAdminLoggedIn()) {
        return;
    }

    if (!isUserLoggedIn()) {
        setFlash('error', 'Please log in to continue.');
        redirectTo($redirectPath);
    }

    try {
        $conn = getDBConnection();
        $stmt = $conn->prepare('SELECT account_status FROM users WHERE id = ? LIMIT 1');
        $userId = (int) getCurrentUserId();
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $row = fetchStatementRow($stmt);
        $stmt->close();
        closeDBConnection($conn);

        if (!$row || (string) ($row['account_status'] ?? 'active') !== 'active') {
            unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_email']);
            setFlash('error', 'Your account is not active. Please contact support.');
            redirectTo($redirectPath);
        }
    } catch (Throwable $exception) {
        error_log('Account status check failed: ' . $exception->getMessage());
    }
}

function esc(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function buildContactSellerUrl(string $basePath, array $listing): string
{
    $params = [
        'property_id' => (string) (int) ($listing['id'] ?? 0),
        'title' => normalizeText((string) ($listing['title'] ?? '')),
        'location' => normalizeText((string) ($listing['location'] ?? '')),
    ];

    $sellerName = normalizeText((string) ($listing['seller_name'] ?? ''));
    if ($sellerName !== '') {
        $params['seller_name'] = $sellerName;
    }

    $params = array_filter($params, static fn (string $value): bool => $value !== '' && $value !== '0');

    return $basePath . ($params !== [] ? '?' . http_build_query($params) : '');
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
    ensureSubscriptionsTable($conn);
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

function ensureSubscriptionsTable(mysqli $conn): void
{
    static $isEnsured = false;
    if ($isEnsured) {
        return;
    }

    $conn->query(
        'CREATE TABLE IF NOT EXISTS subscriptions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            plan_type ENUM("basic","premium","featured") NOT NULL DEFAULT "basic",
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_subscriptions_user_id (user_id),
            INDEX idx_subscriptions_plan_type (plan_type),
            INDEX idx_subscriptions_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $isEnsured = true;
}

function requireSubscription(): array
{
    if (isAdminLoggedIn()) {
        return [
            'id' => null,
            'user_id' => getCurrentUserId(),
            'plan_type' => 'featured',
            'plan_name' => 'Admin Access',
            'badge_label' => 'Admin',
            'expiry_date' => date('Y-m-d H:i:s', strtotime('+10 years')),
            'listing_limit' => null,
            'image_limit' => null,
            'video_allowed' => true,
            'youtube_allowed' => true,
            'subscription_check_disabled' => false,
        ];
    }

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
        return ['success' => false, 'message' => 'Only PDF files are allowed'];
    }

    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $allowedExtensions = ['pdf'];
    if (!in_array($extension, $allowedExtensions, true)) {
        return ['success' => false, 'message' => 'Only PDF files are allowed'];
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

    $allowedMimes = ['application/pdf'];
    $detectedMime = '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $detectedMime = (string) finfo_file($finfo, (string) ($file['tmp_name'] ?? ''));
            finfo_close($finfo);
        }
    }

    if ($detectedMime === '' || !in_array($detectedMime, $allowedMimes, true)) {
        return ['success' => false, 'message' => 'Only PDF files are allowed'];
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
        'SELECT l.*, u.name AS seller_name
         FROM listings l
         INNER JOIN users u ON u.id = l.user_id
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

    $listingStmt = $conn->prepare('SELECT 1 FROM listings WHERE id = ? LIMIT 1');
    $listingStmt->bind_param('i', $listingId);
    $listingStmt->execute();
    $listingExists = fetchStatementRow($listingStmt) !== null;
    $listingStmt->close();
    if (!$listingExists) {
        closeDBConnection($conn);
        return false;
    }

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
        'SELECT l.*, u.name AS seller_name, v.viewed_at
         FROM listings l
         INNER JOIN users u ON u.id = l.user_id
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
            file_path VARCHAR(255) NULL,
            verification_status VARCHAR(64) NOT NULL DEFAULT "Available",
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_listing_documents_listing_id (listing_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    try {
        $columnResult = $conn->query('SHOW COLUMNS FROM listing_documents LIKE "file_path"');
        $column = $columnResult instanceof mysqli_result ? $columnResult->fetch_assoc() : null;
        if (($column['Null'] ?? '') === 'NO') {
            $conn->query('ALTER TABLE listing_documents MODIFY file_path VARCHAR(255) NULL');
        }
    } catch (Throwable $exception) {
        error_log('Unable to update listing_documents.file_path nullability: ' . $exception->getMessage());
    }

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
        if (empty($docData['path'])) {
            continue;
        }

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

    $documentPaths = [];
    $docStmt = $conn->prepare(
        'SELECT file_path
         FROM listing_documents
         WHERE listing_id = ?'
    );
    $docStmt->bind_param('i', $listingId);
    $docStmt->execute();
    foreach (fetchStatementRows($docStmt) as $doc) {
        $documentPaths[] = (string) ($doc['file_path'] ?? '');
    }
    $docStmt->close();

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

        $videoValue = trim((string) ($listing['video'] ?? ''));
        if ($videoValue !== '') {
            $videoPaths = json_decode($videoValue, true);
            if (!is_array($videoPaths)) {
                $videoPaths = [$videoValue];
            }

            foreach ($videoPaths as $videoPath) {
                $videoPath = trim((string) $videoPath);
                if ($videoPath !== '' && !isExternalUrl($videoPath)) {
                    deleteStoredAsset($videoPath);
                }
            }
        }

        foreach ($documentPaths as $documentPath) {
            deleteStoredAsset($documentPath);
        }

        $deleteDocStmt = $conn->prepare('DELETE FROM listing_documents WHERE listing_id = ?');
        $deleteDocStmt->bind_param('i', $listingId);
        $deleteDocStmt->execute();
        $deleteDocStmt->close();
    }

    closeDBConnection($conn);

    return $deleted;
}

function isStoredListingDocumentFile(string $fileName): bool
{
    $fileName = basename($fileName);
    if ($fileName === '') {
        return false;
    }

    $conn = getDBConnection();
    ensureListingDocumentsTable($conn);
    $path = ROOT_DOCUMENT_UPLOAD_WEB . $fileName;
    $stmt = $conn->prepare(
        'SELECT 1
         FROM listing_documents
         WHERE file_path = ?
         LIMIT 1'
    );
    $stmt->bind_param('s', $path);
    $stmt->execute();
    $found = fetchStatementRow($stmt) !== null;
    $stmt->close();
    closeDBConnection($conn);

    return $found;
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

function normalizeConversationStatus(string $status): string
{
    $normalized = strtolower(trim(str_replace(['_', '-'], ' ', $status)));
    $allowed = [
        'pending' => 'pending',
        'active' => 'active',
        'site visit scheduled' => 'site_visit_scheduled',
        'site_visit_scheduled' => 'site_visit_scheduled',
        'closed' => 'closed',
    ];

    return $allowed[$normalized] ?? 'pending';
}

function getConversationStatusLabel(string $status): string
{
    return [
        'pending' => 'Pending',
        'active' => 'Active',
        'site_visit_scheduled' => 'Site Visit Scheduled',
        'closed' => 'Closed',
    ][normalizeConversationStatus($status)] ?? 'Pending';
}

function ensureConversationTables(mysqli $conn): void
{
    static $isEnsured = false;
    if ($isEnsured) {
        return;
    }

    $conn->query(
        'CREATE TABLE IF NOT EXISTS inquiries (
            inquiry_id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            property_id INT NOT NULL,
            message TEXT NOT NULL,
            status ENUM("pending", "active", "site_visit_scheduled", "closed") NOT NULL DEFAULT "pending",
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_inquiries_user_id (user_id),
            INDEX idx_inquiries_property_id (property_id),
            INDEX idx_inquiries_status (status),
            INDEX idx_inquiries_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $conn->query(
        'CREATE TABLE IF NOT EXISTS conversations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            listing_id INT NOT NULL,
            admin_id INT NULL,
            status ENUM("pending", "active", "site_visit_scheduled", "closed") NOT NULL DEFAULT "pending",
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_conversation_user_listing (user_id, listing_id),
            INDEX idx_conversations_user_id (user_id),
            INDEX idx_conversations_listing_id (listing_id),
            INDEX idx_conversations_admin_id (admin_id),
            INDEX idx_conversations_status (status),
            INDEX idx_conversations_updated_at (updated_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $conn->query(
        'CREATE TABLE IF NOT EXISTS messages (
            message_id INT AUTO_INCREMENT PRIMARY KEY,
            conversation_id INT NOT NULL,
            sender_type ENUM("user", "admin") NOT NULL,
            sender_id INT NOT NULL,
            message TEXT NOT NULL,
            is_read TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_messages_conversation_id (conversation_id),
            INDEX idx_messages_sender (sender_type, sender_id),
            INDEX idx_messages_is_read (is_read),
            INDEX idx_messages_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $conn->query(
        'CREATE TABLE IF NOT EXISTS site_visit_requests (
            visit_id INT AUTO_INCREMENT PRIMARY KEY,
            conversation_id INT NOT NULL,
            user_id INT NOT NULL,
            listing_id INT NOT NULL,
            requested_at DATETIME NOT NULL,
            scheduled_at DATETIME NULL,
            status ENUM("pending", "approved", "rejected", "rescheduled") NOT NULL DEFAULT "pending",
            admin_note TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_visits_conversation_id (conversation_id),
            INDEX idx_visits_user_id (user_id),
            INDEX idx_visits_listing_id (listing_id),
            INDEX idx_visits_status (status)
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
        'SELECT c.id, c.user_id, c.listing_id,
                c.admin_id, c.status, c.created_at, c.updated_at,
                u.name AS user_name, u.email AS user_email,
                l.title AS property_title, l.location AS property_location, l.images AS property_images
         FROM conversations c
         INNER JOIN users u ON u.id = c.user_id
         INNER JOIN listings l ON l.id = c.listing_id
         WHERE c.id = ?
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
        'SELECT id
         FROM conversations
         WHERE listing_id = ? AND user_id = ?
         LIMIT 1'
    );
    $stmt->bind_param('ii', $listingId, $userId);
    $stmt->execute();
    $row = fetchStatementRow($stmt);
    $stmt->close();
    closeDBConnection($conn);

    return $row ? getConversationById((int) $row['id']) : null;
}

function getOrCreateConversationForUser(int $listingId, int $userId, string $initialMessage = ''): array
{
    return [];
}

function saveConversationMessage(int $conversationId, string $senderType, int $senderId, string $message): bool
{
    return false;
}

function getConversationMessages(int $conversationId): array
{
    if ($conversationId <= 0) {
        return [];
    }

    $conn = getDBConnection();
    ensureConversationTables($conn);
    $stmt = $conn->prepare(
        'SELECT message_id AS id, message_id, conversation_id, sender_type, sender_id, message, is_read, created_at
         FROM messages
         WHERE conversation_id = ?
         ORDER BY created_at ASC, message_id ASC'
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
    if ($userId <= 0) {
        return [];
    }

    $conn = getDBConnection();
    ensureConversationTables($conn);
    $stmt = $conn->prepare(
        'SELECT c.id, c.user_id, c.listing_id, c.status, c.updated_at,
                l.title AS property_title, l.location AS property_location, l.images AS property_images,
                COALESCE(last_msg.message, "Conversation started") AS last_message,
                COALESCE(last_msg.created_at, c.created_at) AS last_message_at,
                SUM(CASE WHEN m.sender_type = "admin" AND m.is_read = 0 THEN 1 ELSE 0 END) AS unread_count
         FROM conversations c
         INNER JOIN listings l ON l.id = c.listing_id
         LEFT JOIN messages m ON m.conversation_id = c.id
         LEFT JOIN messages last_msg ON last_msg.message_id = (
            SELECT m2.message_id FROM messages m2 WHERE m2.conversation_id = c.id ORDER BY m2.created_at DESC, m2.message_id DESC LIMIT 1
         )
         WHERE c.user_id = ?
         GROUP BY c.id, last_msg.message_id
         ORDER BY last_message_at DESC, c.id DESC'
    );
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $rows = fetchStatementRows($stmt);
    $stmt->close();
    closeDBConnection($conn);

    foreach ($rows as &$row) {
        $images = json_decode((string) ($row['property_images'] ?? '[]'), true) ?: [];
        $row['property_image'] = $images[0] ?? '';
        $row['status_label'] = getConversationStatusLabel((string) $row['status']);
    }

    return $rows;
}

function updateConversationStatus(int $conversationId, string $status): bool
{
    $status = normalizeConversationStatus($status);
    if ($conversationId <= 0) {
        return false;
    }

    $conn = getDBConnection();
    ensureConversationTables($conn);
    $stmt = $conn->prepare(
        'UPDATE conversations SET status = ?, updated_at = CURRENT_TIMESTAMP
         WHERE id = ?'
    );
    $stmt->bind_param('si', $status, $conversationId);
    $success = $stmt->execute();
    $stmt->close();
    closeDBConnection($conn);

    return $success;
}

function markConversationMessagesRead(int $conversationId, string $readerType): void
{
    $readerType = strtolower(trim($readerType));
    $senderToMark = $readerType === 'admin' ? 'user' : 'admin';
    if ($conversationId <= 0 || !in_array($senderToMark, ['user', 'admin'], true)) {
        return;
    }

    $conn = getDBConnection();
    ensureConversationTables($conn);
    $stmt = $conn->prepare('UPDATE messages SET is_read = 1 WHERE conversation_id = ? AND sender_type = ?');
    $stmt->bind_param('is', $conversationId, $senderToMark);
    $stmt->execute();
    $stmt->close();
    closeDBConnection($conn);
}

function ensureAdminTables(mysqli $conn): void
{
    static $isEnsured = false;
    if ($isEnsured) {
        return;
    }

    $conn->query(
        'CREATE TABLE IF NOT EXISTS admins (
            admin_id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            email VARCHAR(180) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_admins_email (email)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $isEnsured = true;
}

function getAdminByEmail(string $email): ?array
{
    $email = strtolower(trim($email));
    if ($email === '') {
        return null;
    }

    $conn = getDBConnection();
    ensureAdminTables($conn);
    $stmt = $conn->prepare(
        'SELECT admin_id, name, email, password
         FROM admins
         WHERE email = ?
         LIMIT 1'
    );
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $admin = fetchStatementRow($stmt);
    $stmt->close();
    closeDBConnection($conn);

    return $admin ?: null;
}

function authenticateAdminCredentials(string $email, string $password): ?array
{
    $admin = getAdminByEmail($email);
    if (!$admin) {
        return null;
    }

    if (!password_verify($password, (string) ($admin['password'] ?? ''))) {
        return null;
    }

    unset($admin['password']);

    return $admin;
}

function isAdminLoggedIn(): bool
{
    return isset($_SESSION['admin_id'], $_SESSION['admin_email'])
        && (int) $_SESSION['admin_id'] > 0
        && trim((string) $_SESSION['admin_email']) !== '';
}

function requireAdminLogin(string $redirectPath = 'login.php'): void
{
    if (!isAdminLoggedIn()) {
        redirectTo($redirectPath);
    }
}

function setAuthenticatedAdmin(array $admin): void
{
    session_regenerate_id(true);
    unset($_SESSION['csrf_token']);
    unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_email']);
    $_SESSION['admin_id'] = (int) ($admin['admin_id'] ?? 1);
    $_SESSION['admin_name'] = normalizeText((string) ($admin['name'] ?? 'Administrator'));
    $_SESSION['admin_email'] = strtolower(trim((string) ($admin['email'] ?? '')));
}

function getCurrentAdminId(): int
{
    return (int) ($_SESSION['admin_id'] ?? 0);
}

function getCurrentAdminName(): string
{
    return $_SESSION['admin_name'] ?? 'Admin';
}

function getCurrentAdminEmail(): string
{
    return strtolower(trim((string) ($_SESSION['admin_email'] ?? '')));
}

function getOrCreateAdminListingUserId(): int
{
    if (!isAdminLoggedIn()) {
        return 0;
    }

    $adminEmail = getCurrentAdminEmail();
    if ($adminEmail === '' || filter_var($adminEmail, FILTER_VALIDATE_EMAIL) === false) {
        $adminEmail = 'admin-' . getCurrentAdminId() . '@terrainvest.local';
    }

    $adminName = normalizeText(getCurrentAdminName());
    if ($adminName === '') {
        $adminName = 'Site Admin';
    }

    $conn = getDBConnection();
    $stmt = $conn->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $stmt->bind_param('s', $adminEmail);
    $stmt->execute();
    $existingUser = fetchStatementRow($stmt);
    $stmt->close();

    if ($existingUser) {
        closeDBConnection($conn);
        return (int) $existingUser['id'];
    }

    $password = password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT);
    $stmt = $conn->prepare('INSERT INTO users (name, email, password, account_status) VALUES (?, ?, ?, "active")');
    $stmt->bind_param('sss', $adminName, $adminEmail, $password);

    try {
        $stmt->execute();
        $userId = (int) $stmt->insert_id;
        $stmt->close();
        closeDBConnection($conn);

        return $userId;
    } catch (mysqli_sql_exception $exception) {
        $stmt->close();

        if ((int) $exception->getCode() !== 1062) {
            closeDBConnection($conn);
            throw $exception;
        }

        $stmt = $conn->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $adminEmail);
        $stmt->execute();
        $existingUser = fetchStatementRow($stmt);
        $stmt->close();
        closeDBConnection($conn);

        return $existingUser ? (int) $existingUser['id'] : 0;
    }
}

function getListingOwnerUserIdForCurrentSession(): int
{
    if (isUserLoggedIn()) {
        return (int) getCurrentUserId();
    }

    if (isAdminLoggedIn()) {
        return getOrCreateAdminListingUserId();
    }

    return 0;
}

function fetchAdminDashboardStats(): array
{
    $conn = getDBConnection();
    ensureConversationTables($conn);
    ensureListingDocumentsTable($conn);
    $stats = [
        'total_properties' => 0,
        'active_properties' => 0,
        'featured_properties' => 0,
        'verified_properties' => 0,
        'total_users' => 0,
        'total_inquiries' => 0,
        'active_conversations' => 0,
    ];

    $queries = [
        'total_properties' => 'SELECT COUNT(*) AS total FROM listings',
        'active_properties' => 'SELECT COUNT(*) AS total FROM listings WHERE ' . getListingActiveSql('created_at', 'subscription_type'),
        'featured_properties' => 'SELECT COUNT(*) AS total FROM listings WHERE LOWER(subscription_type) = "featured"',
        'verified_properties' => 'SELECT COUNT(*) AS total FROM listing_documents WHERE verification_status IN ("Verified", "Available", "Updated")',
        'total_users' => 'SELECT COUNT(*) AS total FROM users',
        'total_inquiries' => 'SELECT COUNT(*) AS total FROM inquiries',
        'active_conversations' => 'SELECT COUNT(*) AS total FROM conversations WHERE status IN ("pending", "active", "site_visit_scheduled")',
    ];

    foreach ($queries as $key => $sql) {
        try {
            $result = $conn->query($sql);
            if ($result instanceof mysqli_result) {
                $row = $result->fetch_assoc();
                $stats[$key] = (int) ($row['total'] ?? 0);
            } else {
                error_log('Dashboard stats query failed for ' . $key . ': ' . $conn->error);
                $stats[$key] = 0;
            }
        } catch (Throwable $exception) {
            error_log('Dashboard stats exception for ' . $key . ': ' . $exception->getMessage());
            $stats[$key] = 0;
        }
    }

    closeDBConnection($conn);

    return $stats;
}

function getAdminConversations(?string $status = null): array
{
    $conn = getDBConnection();
    ensureConversationTables($conn);
    $params = [];
    $types = '';
    $where = '';
    if ($status !== null && $status !== '') {
        $normalized = normalizeConversationStatus($status);
        $where = 'WHERE c.status = ?';
        $params[] = $normalized;
        $types .= 's';
    }

    $sql = "SELECT c.id, c.user_id, c.listing_id, c.status, c.created_at, c.updated_at,
                   u.name AS user_name, u.email AS user_email,
                   l.title AS property_title, l.location AS property_location, l.images AS property_images,
                   COALESCE(last_msg.message, 'Conversation started') AS last_message,
                   COALESCE(last_msg.created_at, c.created_at) AS last_message_at,
                   SUM(CASE WHEN m.sender_type = 'user' AND m.is_read = 0 THEN 1 ELSE 0 END) AS unread_count
            FROM conversations c
            INNER JOIN users u ON u.id = c.user_id
            INNER JOIN listings l ON l.id = c.listing_id
            LEFT JOIN messages m ON m.conversation_id = c.id
            LEFT JOIN messages last_msg ON last_msg.message_id = (
                SELECT m2.message_id FROM messages m2 WHERE m2.conversation_id = c.id ORDER BY m2.created_at DESC, m2.message_id DESC LIMIT 1
            )
            {$where}
            GROUP BY c.id, last_msg.message_id
            ORDER BY last_message_at DESC, c.id DESC";

    $stmt = $conn->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $rows = fetchStatementRows($stmt);
    $stmt->close();
    closeDBConnection($conn);

    foreach ($rows as &$row) {
        $images = json_decode((string) ($row['property_images'] ?? '[]'), true) ?: [];
        $row['property_image'] = $images[0] ?? '';
        $row['status_label'] = getConversationStatusLabel((string) $row['status']);
    }

    return $rows;
}

function getAdminListings(int $limit = 50): array
{
    $conn = getDBConnection();
    ensureSavedPropertiesTable($conn);
    ensureRecentlyViewedPropertiesTable($conn);
    ensureConversationTables($conn);
    $stmt = $conn->prepare(
        'SELECT l.*, u.name AS seller_name,
                (SELECT COUNT(*) FROM saved_properties s WHERE s.listing_id = l.id) AS saved_count,
                (SELECT COUNT(*) FROM recently_viewed rv WHERE rv.listing_id = l.id) AS view_count,
                (SELECT COUNT(*) FROM inquiries i WHERE i.property_id = l.id) AS inquiry_count
         FROM listings l
         INNER JOIN users u ON u.id = l.user_id
         ORDER BY l.created_at DESC, l.id DESC
         LIMIT ?'
    );
    $stmt->bind_param('i', $limit);
    $stmt->execute();
    $rows = [];
    foreach (fetchStatementRows($stmt) as $row) {
        $rows[] = hydrateListingRow($row);
    }
    $stmt->close();
    closeDBConnection($conn);

    return $rows;
}

function getAdminUsers(): array
{
    $conn = getDBConnection();
    ensureSavedPropertiesTable($conn);
    ensureRecentlyViewedPropertiesTable($conn);
    ensureConversationTables($conn);
    $result = $conn->query(
        'SELECT u.id, u.name, u.email, u.account_status, u.created_at,
                COUNT(DISTINCT i.inquiry_id) AS inquiry_count,
                COUNT(DISTINCT s.id) AS saved_count,
                COUNT(DISTINCT rv.id) AS recent_count
         FROM users u
         LEFT JOIN inquiries i ON i.user_id = u.id
         LEFT JOIN saved_properties s ON s.user_id = u.id
         LEFT JOIN recently_viewed rv ON rv.user_id = u.id
         GROUP BY u.id
         ORDER BY u.created_at DESC, u.id DESC'
    );
    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    closeDBConnection($conn);

    return $rows;
}

function updateUserAccountStatus(int $userId, string $status): bool
{
    $status = strtolower(trim($status));
    if ($userId <= 0 || !in_array($status, ['active', 'suspended'], true)) {
        return false;
    }

    $conn = getDBConnection();
    $stmt = $conn->prepare('UPDATE users SET account_status = ? WHERE id = ? LIMIT 1');
    $stmt->bind_param('si', $status, $userId);
    $stmt->execute();
    $updated = $stmt->affected_rows > 0;
    $stmt->close();
    closeDBConnection($conn);

    return $updated;
}

function getContactInquiryTableName(mysqli $conn): ?string
{
    foreach (['contact_inquiries', 'contact_inquiry'] as $candidate) {
        $result = $conn->query("SHOW TABLES LIKE '" . $conn->real_escape_string($candidate) . "'");
        if ($result instanceof mysqli_result && $result->num_rows > 0) {
            $result->free();
            return $candidate;
        }

        if ($result instanceof mysqli_result) {
            $result->free();
        }
    }

    return null;
}

function getAdminInquiryRows(?string $status = null): array
{
    $conn = getDBConnection();
    ensureConversationTables($conn);
    $contactTable = getContactInquiryTableName($conn);
    $statusFilter = null;
    if ($status !== null && $status !== '') {
        $statusFilter = normalizeConversationStatus($status);
    }

    if ($contactTable === null) {
        $sql = "SELECT i.inquiry_id, 'internal' AS source, i.user_id, i.property_id, i.message, i.status, i.created_at, u.name AS user_name, u.email AS user_email, l.title AS property_title, l.location AS property_location
                FROM inquiries i
                INNER JOIN users u ON u.id = i.user_id
                INNER JOIN listings l ON l.id = i.property_id";
        if ($statusFilter !== null) {
            $sql .= ' WHERE i.status = ?';
        }
        $sql .= ' ORDER BY i.created_at DESC, i.inquiry_id DESC';
    } else {
        $sql = "SELECT * FROM (
                SELECT i.inquiry_id, 'internal' AS source, i.user_id, i.property_id, i.message, i.status, i.created_at,
                       u.name AS user_name, u.email AS user_email, l.title AS property_title, l.location AS property_location
                FROM inquiries i
                INNER JOIN users u ON u.id = i.user_id
                INNER JOIN listings l ON l.id = i.property_id
                UNION ALL
                SELECT ci.id AS inquiry_id, 'contact' AS source, NULL AS user_id, ci.listing_id, ci.message, 'pending' AS status, ci.created_at,
                       ci.name AS user_name, ci.email AS user_email, COALESCE(l.title, '') AS property_title, COALESCE(l.location, '') AS property_location
                FROM {$contactTable} ci
                LEFT JOIN listings l ON l.id = ci.listing_id
            ) AS combined";
        if ($statusFilter !== null) {
            $sql .= ' WHERE status = ?';
        }
        $sql .= ' ORDER BY created_at DESC, inquiry_id DESC';
    }

    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        closeDBConnection($conn);
        return [];
    }

    if ($statusFilter !== null) {
        $stmt->bind_param('s', $statusFilter);
    }

    $stmt->execute();
    $rows = fetchStatementRows($stmt);
    $stmt->close();
    closeDBConnection($conn);

    return $rows;
}

function getAdminActivityFeed(int $limit = 12): array
{
    $conn = getDBConnection();
    ensureConversationTables($conn);
    $items = [];
    $queries = [
        ['Property added', 'SELECT title AS label, created_at FROM listings ORDER BY created_at DESC LIMIT 4'],
        ['Inquiry received', 'SELECT message AS label, created_at FROM inquiries ORDER BY created_at DESC LIMIT 4'],
        ['Conversation started', 'SELECT CONCAT("Conversation #", id) AS label, created_at FROM conversations ORDER BY created_at DESC LIMIT 4'],
        ['User registered', 'SELECT name AS label, created_at FROM users ORDER BY created_at DESC LIMIT 4'],
    ];
    foreach ($queries as [$type, $sql]) {
        try {
            $result = $conn->query($sql);
            while ($row = $result->fetch_assoc()) {
                $items[] = ['type' => $type, 'label' => (string) $row['label'], 'created_at' => (string) $row['created_at']];
            }
        } catch (Throwable $exception) {
            continue;
        }
    }
    usort($items, static fn (array $a, array $b): int => strcmp($b['created_at'], $a['created_at']));
    closeDBConnection($conn);

    return array_slice($items, 0, $limit);
}
