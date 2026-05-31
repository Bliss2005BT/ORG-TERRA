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
