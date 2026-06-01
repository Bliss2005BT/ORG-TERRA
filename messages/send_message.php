<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

setFlash('notice', 'Inbox messaging has been disabled. Please use the inquiry form to contact support.');
redirectTo('inbox.php');
