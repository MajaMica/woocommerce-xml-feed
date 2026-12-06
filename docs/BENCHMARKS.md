# Performance Benchmarks

## Overview

Performance testing was conducted at two levels:

1. Standalone XML generation, validation and atomic publication.
2. Full WooCommerce integration, including product retrieval, mapping, pricing, serialization, validation and publication.

The standalone benchmark isolates the feed engine from WordPress and WooCommerce.

The integration benchmark measures the additional processing and memory requirements of the complete product pipeline.

## Test Environment

| Component | Environment |
|---|---|
| Hardware | HP EliteBook 840 G6 |
| Processor | Intel Core i5-8365U |
| Logical CPUs | 8 |
| System memory | 15 GiB |
| Host operating system | Ubuntu 24.04 LTS |
| Standalone PHP | PHP 8.3.6 CLI |
| Integration environment | DDEV |
| Integration PHP | PHP 8.3 |
| WordPress | 7.1.5 |
| WooCommerce | 11.3.1 |
| Database | MariaDB 10.11 |
| Storage | Local filesystem |

All measurements were performed in a dedicated local development environment using synthetic product data.

No production catalog or customer data was used.

## Measurement Definitions

### Generation Duration

Elapsed wall-clock time measured using `hrtime()`.

The measured operation includes product processing, XML serialization, validation and atomic publication.

WooCommerce integration measurements exclude WordPress and WP-CLI bootstrap time.

### Additional PHP Memory

Additional memory is calculated as:

```
Additional memory = Peak PHP memory - Starting PHP memory
```

The benchmark uses:

- `memory_get_usage(false)`
- `memory_reset_peak_usage()`
- `memory_get_peak_usage(false)`

These measurements describe PHP allocator memory usage, not the complete operating-system memory footprint of the process.

### Peak PHP Memory

The absolute PHP allocator peak observed during the measured operation.

This includes memory already allocated before generation begins.

### Process RSS

Maximum resident set size was recorded separately for the standalone benchmark using the operating system's process measurement facilities.

RSS includes memory outside the PHP allocator and is not directly interchangeable with additional PHP memory.

### Throughput

Products processed per second:

```
Throughput = Product count / Generation duration in seconds
```

Reported summary throughput is calculated from median generation duration.

## Standalone Engine Benchmark

### Scope

The standalone benchmark exercises:

- Lazy product generation
- XML character sanitization
- Incremental XML serialization
- Exclusive generation locking
- Temporary file storage
- Streaming XML validation
- Atomic publication

WordPress, WooCommerce product retrieval and database queries are excluded.

### Dataset

Synthetic `ProductData` objects are generated incrementally.

Each product contains identifiers, descriptive text, image URLs, pricing, dimensions, category information, attributes and inventory quantity.

Image URLs are serialized as strings. No remote image requests are performed.

### Methodology

Three catalog sizes were tested:

- 100 products
- 1,000 products
- 10,000 products

Each series consists of two warm-up executions followed by ten measured executions per catalog size.

Three series were completed, resulting in 90 measured executions and 18 warm-up executions.

The following table reports the final series, executed in separate processes for each catalog size.

### Results

| Products | Minimum | Median | Maximum | Products/sec |
|---:|---:|---:|---:|---:|
| 100 | 4.007 ms | 4.070 ms | 4.702 ms | 24,568 |
| 1,000 | 39.049 ms | 39.330 ms | 40.739 ms | 25,426 |
| 10,000 | 402.416 ms | 408.516 ms | 413.475 ms | 24,479 |

### Memory and Output Size

| Products | Additional PHP memory | Maximum RSS | XML size |
|---:|---:|---:|---:|
| 100 | 0.016 MiB | 37,092 KiB | 94,822 B |
| 1,000 | 0.016 MiB | 37,460 KiB | 952,527 B |
| 10,000 | 0.016 MiB | 37,248 KiB | 9,574,532 B |

All measured documents passed structural validation and product-count verification.

Increasing the catalog from 100 to 10,000 products increased median generation duration by approximately 100 times.

Additional PHP allocator memory remained unchanged at the reported precision.

Maximum RSS remained within a range of 368 KiB across the three catalog sizes.

These observations are consistent with incremental processing under the tested workload. They do not constitute a mathematical proof of constant-space complexity.

### Reproduction

Install development dependencies:

```bash
composer install
```

Execute the complete standalone benchmark:

```bash
composer benchmark
```

Individual catalog sizes can also be measured:

```bash
php benchmarks/generate.php 100
php benchmarks/generate.php 1000
php benchmarks/generate.php 10000
```

On Linux, maximum process RSS can be recorded using:

```bash
/usr/bin/time -v php benchmarks/generate.php 10000
```

## WooCommerce Integration Benchmark

### Scope

The integration benchmark exercises the complete generation pipeline:

- Paginated WooCommerce product retrieval
- Product snapshot construction
- Attribute and category resolution
- Pricing and inventory policies
- Product mapping
- XML serialization
- Structural validation
- Atomic publication

The benchmark uses the legacy business configuration to preserve the original integration's pricing, category and inventory behavior.

### Dataset

The integration environment initially contained five synthetic products used for functional regression testing.

Additional synthetic WooCommerce products were created through the WooCommerce CRUD API until the target catalog size was reached.

The larger catalogs therefore contain actual WooCommerce database records rather than generated in-memory product objects.

The dataset includes product identifiers, descriptions, regular and sale prices, dimensions and inventory information.

The standalone and WooCommerce datasets are not identical. Their generation durations must not be subtracted to calculate an exact WordPress or database overhead.

### Methodology

Each catalog size was measured before and after runtime cache optimization.

| Parameter | Value |
|---|---|
| Catalog sizes | 100, 1,000, 10,000 |
| Configurations | Baseline and optimized |
| Batch size | 100 |
| Warm-up executions per configuration and size | 2 |
| Measured executions per configuration and size | 10 |
| Total measured executions | 60 |
| Total warm-up executions | 12 |
| PHP memory limit | 512 MiB |
| Execution model | Separate WP-CLI processes |

Warm-up executions are excluded from the reported medians.

All measured executions are retained, including slower observations.

The baseline refers to the modernized streaming implementation before runtime cache release was introduced. It does not refer to the original version 1 plugin.

## Identifying the Memory Bottleneck

The initial integration benchmark revealed that memory consumption increased substantially with catalog size despite paginated product retrieval and incremental XML serialization.

| Products | Baseline additional PHP memory |
|---:|---:|
| 100 | 2.48 MiB |
| 1,000 | Approximately 21.89 MiB |
| 10,000 | 225.11 MiB |

The standalone benchmark did not exhibit equivalent memory growth.

This indicated that the additional memory consumption originated outside the isolated XML engine.

### Controlled Repository Experiment

A separate diagnostic experiment measured WooCommerce product retrieval for a catalog of 10,000 products.

Two executions were compared:

- Paginated retrieval without runtime cache release.
- Paginated retrieval with runtime cache release after every 100 yielded products.

| Metric | Without release | With release |
|---|---:|---:|
| Additional PHP memory | 214.686 MiB | 2.269 MiB |
| Retrieval duration | 14,543.409 ms | 17,510.121 ms |

The diagnostic experiment recorded approximately 98.94% lower additional memory consumption, with an approximately 20.4% increase in retrieval duration.

These were individual diagnostic executions, not statistically aggregated performance benchmarks.

The experiment identified request-local object cache accumulation as a significant contributor to memory growth.

### Implementation

`RuntimeCacheManager` was introduced to release runtime object cache data at completed repository batch boundaries.

The implementation checks whether runtime cache flushing is supported before attempting the operation.

It uses `wp_cache_flush_runtime()` and does not request persistent cache invalidation.

The optimization is configurable through `FeedConfiguration::releaseRuntimeCache`.

If runtime flushing is unsupported or reports failure, generation continues without further runtime cache release attempts.

## Optimized Integration Results

### Additional PHP Memory

| Products | Baseline | Optimized | Reduction |
|---:|---:|---:|---:|
| 100 | 2.48 MiB | 2.44 MiB | 1.38% |
| 1,000 | 21.89 MiB | 2.44 MiB | 88.84% |
| 10,000 | 225.11 MiB | 2.44 MiB | 98.92% |

The baseline measurements for 1,000 products exhibited minor memory variation between executions. The table reports rounded representative values.

For the optimized 1,000-product and 10,000-product catalogs, all ten measured executions recorded exactly 2,561,008 bytes of additional PHP memory.

For the optimized 100-product catalog, all ten measured executions recorded 2,561,648 bytes.

### Absolute Peak PHP Memory

| Products | Baseline | Optimized |
|---:|---:|---:|
| 100 | 37.45 MiB | 37.52 MiB |
| 1,000 | Approximately 56.97 MiB | 37.41 MiB |
| 10,000 | 260.08 MiB | 37.41 MiB |

At 10,000 products, absolute peak PHP memory decreased by approximately 85.61%.

The 98.92% reduction refers specifically to additional PHP allocator memory, not absolute peak memory or process RSS.

### Generation Duration

| Products | Configuration | Minimum | Median | Maximum |
|---:|---|---:|---:|---:|
| 100 | Baseline | 250.957 ms | 269.433 ms | 466.469 ms |
| 100 | Optimized | 204.562 ms | 241.631 ms | 286.520 ms |
| 1,000 | Baseline | 2,141.285 ms | 2,248.101 ms | 2,454.299 ms |
| 1,000 | Optimized | 1,924.565 ms | 2,298.884 ms | 2,446.780 ms |
| 10,000 | Baseline | 24,167.611 ms | 25,439.689 ms | 31,313.718 ms |
| 10,000 | Optimized | 22,983.363 ms | 24,688.956 ms | 27,895.393 ms |

The optimized implementation recorded lower median generation durations for the 100-product and 10,000-product catalogs.

The 1,000-product catalog recorded an approximately 2.26% increase in median generation duration.

The optimization targets memory stability. These timing differences do not establish a statistically significant or universal execution-speed improvement.

## Output Integrity

All 60 measured integration executions passed structural XML validation and exported the expected number of products.

| Products | Baseline XML size | Optimized XML size |
|---:|---:|---:|
| 100 | 83,467 B | 83,467 B |
| 1,000 | 843,979 B | 843,979 B |
| 10,000 | 8,466,991 B | 8,466,991 B |

SHA-256 verification was added to the optimized benchmark runner.

All optimized executions for each catalog size produced identical SHA-256 values.

### Recorded SHA-256 Values

**100 products**

```
d49961adda514dbfa860d238adc085c25125f47da95d73ac9f0b7130b19ebcd1
```

**1,000 products**

```
3dbfcb2337ee8a2369fcbdefdbf19ed14e2dbc1dde7a2257eedfffb3b697a72c
```

**10,000 products**

```
b60076bc553b651e20d459756d43b3fec2daf1e442e3b2a5646a2c243f1500f4
```

A separate controlled comparison also confirmed identical SHA-256 values between the baseline and optimized 10,000-product documents.

Historical baseline SHA-256 values were not recorded for the 100-product and 1,000-product formal benchmarks.

For these smaller catalogs, matching output sizes and successful structural validation are confirmed, but byte-for-byte equivalence with the historical baseline documents has not been established.

The recorded hashes describe the specific test dataset. They are not universal expected values for other installations.

## Reproducing the Integration Benchmark

The integration benchmark scripts are located in:

```
benchmarks/woocommerce/
```

| Script | Responsibility |
|---|---|
| `guard.php` | Local environment and execution safeguards |
| `seed.php` | Synthetic WooCommerce product creation |
| `run.php` | Generation measurements and XML integrity verification |
| `cleanup.php` | Controlled removal of benchmark products |

These scripts are development tools and must not be executed against production catalogs.

### Environment Requirements

Use a dedicated local WordPress installation with WooCommerce and the feed plugin available.

The benchmark guard requires:

- CLI execution through WP-CLI
- WordPress environment type `local`
- Explicit benchmark enablement
- Available WooCommerce product classes

Enable benchmark execution in the local environment:

```bash
ddev wp config set WP_ENVIRONMENT_TYPE local

ddev wp config set ZENCODE_COMMERCE_FEED_BENCHMARK true --raw
```

Create a database backup before preparing or modifying the benchmark dataset.

### Dataset Preparation

Deactivate the feed plugin during bulk product creation to avoid unnecessary generation scheduling.

```bash
ddev wp plugin deactivate woocommerce-xml-feed
```

Prepare the target catalog:

```bash
ddev wp eval '
$args = ["100"];

require WP_PLUGIN_DIR
    . "/woocommerce-xml-feed/benchmarks/woocommerce/seed.php";
'
```

Supported target catalog sizes are 100, 1,000 and 10,000 products.

The seed script creates the additional products required to reach the requested catalog size.

Reactivate the feed plugin after dataset preparation:

```bash
ddev wp plugin activate woocommerce-xml-feed
```

### Execute a Measurement

```bash
ddev wp eval '
$args = ["100"];

require WP_PLUGIN_DIR
    . "/woocommerce-xml-feed/benchmarks/woocommerce/run.php";
'
```

Each execution returns JSON containing:

- Exported product count
- Generation duration
- Additional PHP memory
- Absolute peak PHP memory
- XML file size
- Product throughput
- SHA-256 checksum
- Validation result

Repeat the command in separate WP-CLI processes using the documented warm-up and measurement counts.

The current runner measures the optimized implementation. Historical baseline measurements were collected before runtime cache optimization was introduced.

### Cleanup

The cleanup script was designed for the original benchmark sandbox.

It checks benchmark metadata, SKU patterns and protected product identities before deleting synthetic products.

Its protected product IDs and expected SKUs are specific to that environment. Review and adapt these safeguards before using the script in another installation.

Cleanup permanently deletes the selected synthetic products and is not transactional.

Maintain a verified database backup before executing any cleanup operation.

After benchmark work is complete, remove explicit benchmark enablement:

```bash
ddev wp config delete ZENCODE_COMMERCE_FEED_BENCHMARK
```

## Limitations

- Measurements were performed on one local hardware and software environment.
- Synthetic products do not represent every production catalog's complexity.
- WordPress and WP-CLI bootstrap duration is excluded.
- WooCommerce integration measurements report PHP allocator memory, not process RSS.
- Database and filesystem caches were not reset between every execution.
- Baseline and optimized measurements were collected in sequential sessions rather than randomized execution order.
- No statistical significance testing was performed for generation duration.
- External persistent object cache implementations were not benchmarked.
- Runtime cache release affects the entire current request's object cache.
- Memory consumption may increase with larger individual products, CSV override datasets or different batch sizes.
- No production performance guarantees are established.
- No direct performance comparison with the original version 1 implementation was conducted.

## Conclusion

The standalone engine demonstrated stable additional PHP memory consumption across the tested catalog sizes.

The initial WooCommerce integration benchmark revealed that paginated retrieval alone did not prevent request-local cache accumulation.

Releasing runtime object cache data at completed batch boundaries reduced additional PHP memory from approximately 225.11 MiB to 2.44 MiB for the 10,000-product catalog.

The optimized implementation maintained approximately 2.44 MiB of additional PHP memory across all three tested catalog sizes while preserving successful XML generation and validation.

The primary engineering outcome is improved memory stability during full-catalog feed generation.

## Related Documentation

- [Architecture](ARCHITECTURE.md)
- [Security](SECURITY.md)
- [Deployment](DEPLOYMENT.md)
