<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

respondJson([
    'success' => true,
    'conversation_id' => 0,
    'messages' => [],
]);
