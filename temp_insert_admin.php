<?php
require 'config/db.php';
$conn = getDBConnection();
$hash = password_hash('TerraAdmin@123', PASSWORD_DEFAULT);
$name = 'Site Admin';
$email = 'admin@terrainvest.local';
$stmt = $conn->prepare('INSERT INTO admins (name, email, password) VALUES (?, ?, ?)');
$stmt->bind_param('sss', $name, $email, $hash);
$stmt->execute();
echo 'Inserted admin id: ' . $stmt->insert_id . PHP_EOL;
$stmt->close();
$conn->close();
