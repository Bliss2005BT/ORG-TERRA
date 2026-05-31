<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';
requireAdmin();

respondJson([
    'success' => false,
    'message' => 'Chat replies are disabled. Inquiries are stored in contact_inquiry only.',
], 410);
