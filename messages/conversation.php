<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

setFlash('notice', 'Messaging has been disabled. Please use the inquiry form instead.');
redirectTo('../search.php');
