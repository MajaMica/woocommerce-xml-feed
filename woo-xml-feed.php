<?php

/**
 * Plugin Name: WooCommerce XML Feed
 * Description: XML product feeds for WooCommerce partner integrations.
 * Version: 2.0.0-dev
 * Author: Marija Dogandzic
 * Requires at least: 6.2
 * Requires PHP: 8.2
 * Requires Plugins: woocommerce
 * License: GPL-2.0-or-later
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

$autoload = __DIR__ . '/vendor/autoload.php';

if (
    PHP_VERSION_ID < 80200
    || !is_readable($autoload)
    || !class_exists('XMLWriter')
    || !class_exists('XMLReader')
) {
    add_action('admin_notices', static function (): void {
        if (current_user_can('activate_plugins')) {
            echo '<div class="notice notice-error"><p>';
            echo esc_html(
                'WooCommerce XML Feed requires PHP 8.2 or later, '
                . 'XMLWriter, XMLReader and Composer dependencies.'
            );
            echo '</p></div>';
        }
    });

    return;
}

require_once $autoload;

add_action('plugins_loaded', static function (): void {
    \ZenCode\CommerceFeed\Plugin::boot();
});

register_deactivation_hook(__FILE__, static function (): void {
    \ZenCode\CommerceFeed\Scheduling\FeedScheduler::unschedule();
});
