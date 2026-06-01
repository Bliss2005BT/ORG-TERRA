<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

respondJson(['success' => false, 'message' => 'Messaging is disabled.'], 403);
