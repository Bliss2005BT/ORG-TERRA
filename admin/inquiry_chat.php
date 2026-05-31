<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requireAdmin();

setFlash('error', 'Chat conversations are disabled. Inquiries are stored in contact_inquiry.');
redirectTo('inquiries.php');
