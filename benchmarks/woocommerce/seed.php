<?php

declare(strict_types=1);

require_once __DIR__ . '/guard.php';

if (!isset($args) || !is_array($args) || count($args) !== 1) {
    throw new InvalidArgumentException('Exactly one catalog size is required.');
}

$input = $args[0] ?? null;

if (!is_string($input)) {
    throw new InvalidArgumentException('Invalid catalog size argument.');
}

$target = filter_var($input, FILTER_VALIDATE_INT);

if (!in_array($target, [100, 1000, 10000], true)) {
    throw new InvalidArgumentException('Invalid catalog size.');
}

$existing = wc_get_products([
    'status' => 'publish',
    'limit' => 1,
    'paginate' => true,
    'return' => 'ids',
]);

if (!$existing instanceof stdClass) {
    throw new RuntimeException('Invalid catalog query result.');
}

$total = $existing->total ?? null;

if (!is_int($total) && !is_string($total)) {
    throw new RuntimeException('Invalid catalog product count.');
}

$current = filter_var(
    $total,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 0]]
);

if ($current === false) {
    throw new RuntimeException('Invalid catalog product count.');
}

if ($current > $target) {
    throw new RuntimeException('Catalog already exceeds requested size.');
}

$required = $target - $current;
$created = 0;
$startedAt = hrtime(true);

for ($index = 1; $created < $required; $index++) {
    $sku = sprintf('ZCF-BENCH-%08d', $index);

    if (wc_get_product_id_by_sku($sku)) {
        continue;
    }

    $product = new WC_Product_Simple();

    $product->set_name('Benchmark Product ' . $index);
    $product->set_sku($sku);
    $product->set_status('publish');
    $product->set_description(
        str_repeat('Synthetic product description. ', 10)
    );
    $product->set_regular_price('249.99');
    $product->set_sale_price('199.99');
    $product->set_manage_stock(true);
    $product->set_stock_quantity(25);
    $product->set_stock_status('instock');
    $product->set_width('45');
    $product->set_length('60');
    $product->set_height('90');
    $product->set_weight('12.5');

    $product->update_meta_data('_zencode_benchmark_product', 'v2');
    $product->update_meta_data(
        '_alg_ean',
        str_pad((string) $index, 13, '0', STR_PAD_LEFT)
    );

    if ($product->save() <= 0) {
        throw new RuntimeException('Unable to save benchmark product.');
    }

    $created++;

    if ($created % 100 === 0) {
        printf("Created: %d/%d\n", $created, $required);

        wp_cache_flush_runtime();
    }
}

printf("Initial catalog: %d\n", $current);
printf("Created products: %d\n", $created);
printf("Expected catalog: %d\n", $current + $created);
printf(
    "Seeding duration: %.2f seconds\n",
    (hrtime(true) - $startedAt) / 1_000_000_000
);
