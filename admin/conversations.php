<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requireAdminLogin();

setFlash('notice', 'Conversation chat has been disabled. Please use the Inquiries form instead.');
redirectTo('inquiries.php');
