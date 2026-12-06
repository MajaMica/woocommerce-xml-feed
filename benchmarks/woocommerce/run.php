<?php

declare(strict_types=1);

use ZenCode\CommerceFeed\Configuration\FeedConfiguration;
use ZenCode\CommerceFeed\Feed\FeedManager;

require_once __DIR__ . '/guard.php';
require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

if (!isset($args) || !is_array($args) || count($args) !== 1) {
    throw new InvalidArgumentException('Exactly one catalog size is required.');
}

$input = $args[0] ?? null;

if (!is_string($input)) {
    throw new InvalidArgumentException('Invalid catalog size argument.');
}

$expected = filter_var($input, FILTER_VALIDATE_INT);

if (!in_array($expected, [100, 1000, 10000], true)) {
    throw new InvalidArgumentException('Invalid catalog size.');
}

$directory = sys_get_temp_dir()
    . '/commerce-feed-woocommerce-'
    . bin2hex(random_bytes(16));

if (!mkdir($directory, 0700)) {
    throw new RuntimeException('Unable to create benchmark directory.');
}

$destination = $directory . '/benchmark.xml';

try {
    $manager = new FeedManager(
        FeedConfiguration::legacy(),
        $destination
    );

    gc_collect_cycles();
    memory_reset_peak_usage();

    $baseline = memory_get_usage(false);
    $startedAt = hrtime(true);

    $result = $manager->generate();

    $elapsed = (hrtime(true) - $startedAt) / 1_000_000;
    $peak = memory_get_peak_usage(false);

    if ($result->productCount !== $expected) {
        throw new RuntimeException(
            sprintf(
                'Product count mismatch: expected %d, exported %d.',
                $expected,
                $result->productCount
            )
        );
    }

    $hash = hash_file('sha256', $destination);

    if ($hash === false) {
        throw new RuntimeException('Unable to calculate feed SHA-256.');
    }

    echo json_encode([
        'products' => $result->productCount,
        'duration_ms' => round($elapsed, 3),
        'additional_memory_bytes' => $peak - $baseline,
        'peak_php_memory_bytes' => $peak,
        'file_size_bytes' => $result->fileSize,
        'products_per_second' => round(
            $result->productCount / ($elapsed / 1000),
            2
        ),
        'sha256' => $hash,
        'validation' => 'PASS',
    ], JSON_THROW_ON_ERROR) . PHP_EOL;
} finally {
    foreach ([$destination, $destination . '.lock'] as $path) {
        if (is_file($path)) {
            unlink($path);
        }
    }

    rmdir($directory);
}
