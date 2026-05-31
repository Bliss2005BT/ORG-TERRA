<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

respondJson([
    'success' => false,
    'message' => 'Chat messages are disabled. Please use the Contact Seller button to submit an inquiry.',
], 410);
