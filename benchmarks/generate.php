<?php

declare(strict_types=1);

use ZenCode\CommerceFeed\Feed\FeedGenerationService;

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once __DIR__ . '/products.php';

$sizes = [100, 1000, 10000];

if ($argc > 2) {
    fwrite(STDERR, "Usage: php benchmarks/generate.php [100|1000|10000]\n");
    exit(1);
}

if ($argc === 2) {
    $requested = filter_var($argv[1], FILTER_VALIDATE_INT);

    if ($requested === false || !in_array($requested, $sizes, true)) {
        fwrite(STDERR, "Invalid benchmark size.\n");
        exit(1);
    }

    $sizes = [$requested];
}

$directory = sys_get_temp_dir()
    . '/commerce-feed-benchmark-'
    . bin2hex(random_bytes(16));

if (!mkdir($directory, 0700)) {
    throw new RuntimeException('Unable to create benchmark directory.');
}

$destination = $directory . '/benchmark.xml';

$service = new FeedGenerationService();

try {
    printf("PHP: %s\n", PHP_VERSION);
    printf("OS: %s\n", PHP_OS_FAMILY);
    printf("Warm-up runs: 2\n");
    printf("Measured runs: 10\n\n");

    foreach ($sizes as $count) {
        $durations = [];
        $memory = [];
        $fileSize = 0;

        for ($run = 0; $run < 12; $run++) {
            gc_collect_cycles();
            memory_reset_peak_usage();

            $baseline = memory_get_usage(false);
            $startedAt = hrtime(true);

            $result = $service->generate(
                products($count),
                $destination
            );

            $elapsed = (hrtime(true) - $startedAt) / 1_000_000;
            $peak = memory_get_peak_usage(false) - $baseline;

            if ($result->productCount !== $count) {
                throw new RuntimeException('Product count mismatch.');
            }

            if ($run < 2) {
                continue;
            }

            $durations[] = $elapsed;
            $memory[] = $peak;
            $fileSize = $result->fileSize;
        }

        if ($durations === [] || $memory === []) {
            throw new RuntimeException('No benchmark measurements collected.');
        }

        if (count($durations) !== 10 || count($memory) !== 10) {
            throw new RuntimeException('Incomplete benchmark measurements.');
        }

        sort($durations);

        $median = ($durations[4] + $durations[5]) / 2;

        printf("Products: %d\n", $count);
        printf("Minimum: %.3f ms\n", min($durations));
        printf("Median: %.3f ms\n", $median);
        printf("Maximum: %.3f ms\n", max($durations));
        printf("Peak additional memory: %.3f MiB\n", max($memory) / 1048576);
        printf("XML size: %d bytes\n", $fileSize);
        printf("Throughput: %.2f products/sec\n", $count / ($median / 1000));
        printf("Validation: PASS\n\n");
    }
} finally {
    foreach ([$destination, $destination . '.lock'] as $path) {
        if (is_file($path)) {
            unlink($path);
        }
    }

    rmdir($directory);
}
