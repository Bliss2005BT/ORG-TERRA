<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script is CLI-only.');
}

require_once __DIR__ . '/includes/bootstrap.php';

$password = getenv('ADMIN_BOOTSTRAP_PASSWORD');
if ($password === false || trim($password) === '') {
    exit("Set ADMIN_BOOTSTRAP_PASSWORD before running this script.\n");
}

$name = trim((string) (getenv('ADMIN_BOOTSTRAP_NAME') ?: 'Site Admin'));
$email = strtolower(trim((string) (getenv('ADMIN_BOOTSTRAP_EMAIL') ?: 'admin@terrainvest.local')));

if ($name === '' || $email === '') {
    exit("Set ADMIN_BOOTSTRAP_NAME and ADMIN_BOOTSTRAP_EMAIL before running this script.\n");
}

$conn = getDBConnection();
$conn->set_charset('utf8mb4');
ensureAdminTables($conn);
$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $conn->prepare('INSERT INTO admins (name, email, password) VALUES (?, ?, ?)');
$stmt->bind_param('sss', $name, $email, $hash);
$stmt->execute();

echo 'Inserted admin id: ' . $stmt->insert_id . PHP_EOL;

$stmt->close();
$conn->close();
