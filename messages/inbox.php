<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

setFlash('notice', 'Inbound inbox messaging is disabled. Please use inquiry forms and admin email replies.');
redirectTo('../search.php');

