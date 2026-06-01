<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['admin_email'], $_SESSION['csrf_token']);
redirectTo('login.php');
