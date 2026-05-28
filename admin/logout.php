<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requireAdmin();

$_SESSION = [];
session_destroy();
setFlash('success', 'Admin logged out successfully.');
redirectTo('login.php');
