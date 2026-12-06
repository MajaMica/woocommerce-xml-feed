<?php

declare(strict_types=1);

if (
    PHP_SAPI !== 'cli'
    || !defined('WP_CLI')
    || WP_CLI !== true
    || !function_exists('wp_get_environment_type')
    || wp_get_environment_type() !== 'local'
    || !defined('ZENCODE_COMMERCE_FEED_BENCHMARK')
    || ZENCODE_COMMERCE_FEED_BENCHMARK !== true
) {
    throw new RuntimeException(
        'Benchmark execution is restricted to explicitly enabled local WP-CLI environments.'
    );
}

if (!class_exists('WC_Product_Simple')) {
    throw new RuntimeException('WooCommerce is required.');
}

if (ini_set('memory_limit', '512M') === false) {
    throw new RuntimeException('Unable to configure memory limit.');
}
