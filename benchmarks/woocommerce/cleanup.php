<?php

declare(strict_types=1);

require_once __DIR__ . '/guard.php';

if (!isset($args) || !is_array($args) || count($args) !== 1) {
    throw new InvalidArgumentException('Exactly one target size is required.');
}

$target = filter_var($args[0], FILTER_VALIDATE_INT);

if (!in_array($target, [5, 100, 1000], true)) {
    throw new InvalidArgumentException('Invalid target catalog size.');
}

if (class_exists(\ZenCode\CommerceFeed\Plugin::class, false)) {
    throw new RuntimeException('Deactivate Commerce Feed before cleanup.');
}

global $wpdb;

if (!$wpdb instanceof wpdb) {
    throw new RuntimeException('WordPress database is unavailable.');
}

$query = $wpdb->prepare(
    'SELECT DISTINCT p.ID
         FROM %i p
         INNER JOIN %i m ON m.post_id = p.ID
         WHERE p.post_type = %s
         AND p.post_status = %s
         AND m.meta_key = %s
         AND m.meta_value = %s
         ORDER BY p.ID DESC',
    $wpdb->posts,
    $wpdb->postmeta,
    'product',
    'publish',
    '_zencode_benchmark_product',
    'v2'
);

if ($query === null) {
    throw new RuntimeException('Unable to prepare benchmark query.');
}

$rows = $wpdb->get_results($query);

if (!is_array($rows) || $wpdb->last_error !== '') {
    throw new RuntimeException('Unable to query benchmark products.');
}

$protected = [
    13 => 'ZEN-PRICE-001',
    14 => 'ZEN-PRICE-002',
    15 => 'ZEN-PRICE-003',
    16 => 'ZEN-PRICE-004',
    17 => 'ZEN-PRICE-005',
];

foreach ($protected as $id => $sku) {
    $product = wc_get_product($id);

    if (
        !$product instanceof WC_Product
        || $product->get_sku() !== $sku
        || $product->get_status() !== 'publish'
    ) {
        throw new RuntimeException('Protected product verification failed.');
    }
}

$catalog = wc_get_products([
    'status' => 'publish',
    'limit' => 1,
    'paginate' => true,
    'return' => 'ids',
]);

if (
    !$catalog instanceof stdClass
    || !isset($catalog->total)
    || (!is_int($catalog->total) && !is_string($catalog->total))
    || filter_var($catalog->total, FILTER_VALIDATE_INT)
        !== count($rows) + count($protected)
) {
    throw new RuntimeException('Unexpected catalog composition.');
}

$remove = count($rows) + count($protected) - $target;

if ($remove < 0) {
    throw new RuntimeException('Catalog is smaller than the target.');
}

$ids = [];

foreach ($rows as $row) {
    if (
        !isset($row->ID)
        || (!is_int($row->ID) && !is_string($row->ID))
    ) {
        throw new RuntimeException('Invalid benchmark product record.');
    }

    $id = filter_var(
        $row->ID,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if ($id === false) {
        throw new RuntimeException('Invalid benchmark product ID.');
    }
    $product = wc_get_product($id);

    if (
        isset($protected[$id])
        || !$product instanceof WC_Product_Simple
        || !preg_match('/^ZCF-BENCH-\d{8}$/D', $product->get_sku())
        || $product->get_meta('_zencode_benchmark_product') !== 'v2'
    ) {
        throw new RuntimeException('Unsafe cleanup candidate detected.');
    }

    $ids[] = $id;

    if (count($ids) % 100 === 0) {
        wp_cache_flush_runtime();
    }
}

$deleted = 0;

foreach (array_slice($ids, 0, $remove) as $id) {
    $product = wc_get_product($id);

    if (
        !$product instanceof WC_Product_Simple
        || !preg_match('/^ZCF-BENCH-\d{8}$/D', $product->get_sku())
        || $product->get_meta('_zencode_benchmark_product') !== 'v2'
        || isset($protected[$id])
    ) {
        throw new RuntimeException('Cleanup candidate verification failed.');
    }

    $product->delete(true);

    if (get_post($id) !== null) {
        throw new RuntimeException('Product deletion failed.');
    }

    $deleted++;

    if ($deleted % 100 === 0) {
        printf("Deleted: %d/%d\n", $deleted, $remove);
        wp_cache_flush_runtime();
    }
}

$catalog = wc_get_products([
    'status' => 'publish',
    'limit' => 1,
    'paginate' => true,
    'return' => 'ids',
]);

if (
    !$catalog instanceof stdClass
    || !isset($catalog->total)
    || (!is_int($catalog->total) && !is_string($catalog->total))
    || filter_var($catalog->total, FILTER_VALIDATE_INT) !== $target
) {
    throw new RuntimeException('Final catalog count mismatch.');
}

foreach ($protected as $id => $sku) {
    $product = wc_get_product($id);

    if (
        !$product instanceof WC_Product
        || $product->get_sku() !== $sku
    ) {
        throw new RuntimeException('Protected product verification failed.');
    }
}

printf("Deleted products: %d\n", $deleted);
printf("Remaining products: %d\n", $target);
echo "Cleanup: PASS\n";
