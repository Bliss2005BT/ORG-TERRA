<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

setFlash('notice', 'Messaging is currently disabled. Please use the contact form instead.');
redirectTo('../search.php');
