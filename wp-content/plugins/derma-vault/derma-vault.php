<?php

/**
 * Plugin Name: Derma Vault
 * Description: Membership controls for protected Derma Vault content.
 * Version: 0.1.0
 * Requires at least: 6.6
 * Requires PHP: 8.2
 *
 * @package DermaVault
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

$autoload = dirname(__DIR__, 3) . '/vendor/autoload.php';

if (! is_file($autoload)) {
    return;
}

require_once $autoload;

DermaVault\Plugin::boot();
register_activation_hook(__FILE__, [DermaVault\Plugin::class, 'activate']);
