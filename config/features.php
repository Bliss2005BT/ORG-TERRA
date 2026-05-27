<?php
declare(strict_types=1);

/*
 * Subscription check temporarily disabled.
 * Re-enable by setting ENABLE_SUBSCRIPTION_CHECK to true here or in the server environment.
 */
if (!defined('ENABLE_SUBSCRIPTION_CHECK')) {
    $envValue = getenv('ENABLE_SUBSCRIPTION_CHECK');
    define(
        'ENABLE_SUBSCRIPTION_CHECK',
        $envValue === false ? false : filter_var($envValue, FILTER_VALIDATE_BOOLEAN)
    );
}

/*
 * Dedicated admin page login.
 * You can also set ADMIN_PANEL_USERNAME and ADMIN_PANEL_PASSWORD in the server environment.
 */
if (!defined('ADMIN_PANEL_USERNAME')) {
    $envValue = getenv('ADMIN_PANEL_USERNAME');
    define('ADMIN_PANEL_USERNAME', $envValue === false || trim($envValue) === '' ? 'terrainverst@gmail.com' : trim($envValue));
}

if (!defined('ADMIN_PANEL_PASSWORD')) {
    $envValue = getenv('ADMIN_PANEL_PASSWORD');
    define('ADMIN_PANEL_PASSWORD', $envValue === false || trim($envValue) === '' ? '#TerraInvest27' : trim($envValue));
}

if (!defined('ADMIN_PANEL_USER_ID')) {
    $envValue = getenv('ADMIN_PANEL_USER_ID');
    define('ADMIN_PANEL_USER_ID', $envValue === false || trim($envValue) === '' ? 1 : (int) $envValue);
}
?>
