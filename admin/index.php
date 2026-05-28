<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

if (isAdminAuthenticated()) {
    redirectTo('dashboard.php');
}

redirectTo('login.php');
