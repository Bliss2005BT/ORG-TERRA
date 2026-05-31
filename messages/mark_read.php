<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

respondJson(['success' => true, 'message' => 'Chat messages are disabled.']);
