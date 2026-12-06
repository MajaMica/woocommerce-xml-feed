# WooCommerce XML Feed

Generates a WooCommerce product XML feed in batches, validates it and publishes it atomically. The public endpoint serves the last published file without triggering feed generation.

![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4)
![PHPStan](https://img.shields.io/badge/PHPStan-Level%2010-brightgreen)
![CI](https://github.com/MajaMica/woocommerce-xml-feed/actions/workflows/ci.yml/badge.svg?branch=modernization/v2)
![License](https://img.shields.io/badge/License-GPL--2.0--or--later-blue)

## Quick Start

### Requirements

- PHP 8.2+
- WordPress 6.2+, subject to WooCommerce compatibility requirements
- Active WooCommerce installation
- PHP XMLWriter and XMLReader extensions
- Composer runtime dependencies
- Private, writable local storage directory

The declared minimum WordPress version does not imply integration testing across every supported WordPress and WooCommerce combination.

### Installation

Install runtime dependencies from the repository:

```bash
composer install --no-dev --optimize-autoloader
```

Place the plugin directory inside `wp-content/plugins/`.

Create a private storage directory outside public document roots and configure the feed destination in `wp-config.php`:

```php
define(
    'ZENCODE_COMMERCE_FEED_PATH',
    '/absolute/private/storage/commerce-feed/products.xml'
);
```

Activate the plugin and navigate to **WooCommerce → XML Feed**.

Select **Generate feed** to enqueue a generation job. Once Action Scheduler processes the job, the published document becomes available at:

```text
https://example.com/?xml=customexport
```

The endpoint supports GET and HEAD requests. It returns HTTP 503 when no readable published feed is available.

The administration page displays publication status, file size, last publication time and a price preview of the first 50 published products.

## XML Output

The following example uses synthetic product data from the local integration environment, with image URLs replaced by example URLs.

```xml
<?xml version="1.0" encoding="UTF-8"?>
<Products>
  <Product>
    <EAN></EAN>
    <SKU>ZEN-PRICE-001</SKU>
    <Name>Pricing Test ZEN-PRICE-001</Name>
    <Description></Description>
    <Images>https://example.com/red.png|https://example.com/green.png|https://example.com/blue.png</Images>
    <Brand>Zen Brand</Brand>
    <BackendCategory>Sofas</BackendCategory>
    <NabavnaCena></NabavnaCena>
    <ProdajnaCena>1000</ProdajnaCena>
    <TaxClass></TaxClass>
    <Width>45</Width>
    <Length>35</Length>
    <Height>60</Height>
    <Weight>12.5</Weight>
    <Color>Black</Color>
    <Size>Large</Size>
    <GroupID>13</GroupID>
    <Lager>100</Lager>
  </Product>
</Products>
```

### Field Mapping

| XML field | Data source |
|---|---|
| `EAN` | Configurable product metadata key, `_alg_ean` by default |
| `SKU` | WooCommerce product SKU |
| `Name` | Product title |
| `Description` | Normalized product description |
| `Images` | Featured and gallery image URLs, separated by `\|` |
| `Brand` | Configurable brand taxonomy |
| `BackendCategory` | Product categories resolved according to category policy |
| `NabavnaCena` | Reserved purchase-price field, currently empty |
| `ProdajnaCena` | Calculated price, including optional CSV override |
| `TaxClass` | WooCommerce tax class |
| `Width`, `Length`, `Height` | Product dimensions, with short-description fallback |
| `Weight` | WooCommerce product weight |
| `Color`, `Size` | Configurable product attributes |
| `GroupID` | WooCommerce product ID |
| `Lager` | Quantity determined by the configured stock policy |

The XML element names, ordering and endpoint are retained from the original commercial integration for compatibility.

## Architecture

```mermaid
flowchart TD
    A[Scheduled or Manual Generation] --> B[Exclusive Generation Lock]
    B --> C[Paginated Product Repository]
    C --> D[Product Snapshot]
    D --> E[Product Mapper]
    F[Configuration and Pricing Rules] --> E
    E --> G[Streaming XML Writer]
    G --> H[Temporary Feed]
    H --> I[Structural Validation]
    I -->|Valid| J[Atomic Publication]
    I -->|Invalid| K[Preserve Existing Feed]
    J --> L[Published XML File]
    L --> M[HTTP Endpoint]
    L --> N[Admin Preview]
```

Product retrieval, business rules, serialization, validation, storage and delivery are separated into dedicated components.

### Generation Lifecycle

1. Acquire an exclusive generation lock.
2. Retrieve and map published products in batches.
3. Serialize product data incrementally using XMLWriter.
4. Validate the temporary document using XMLReader.
5. Verify the serialized product count.
6. Atomically replace the published file.
7. Release the generation lock.

A failed generation or validation does not replace the previously published feed.

Generation runs through Action Scheduler. Product changes request a deferred refresh, while revision tracking detects supported changes occurring during generation and requests a subsequent refresh.

The HTTP endpoint and administrative preview read the published document independently of the generation process.

See [Architecture](docs/ARCHITECTURE.md) for component responsibilities, scheduling behavior and concurrency boundaries.

## Configuration

The plugin exposes the `zencode_commerce_feed_configuration` WordPress filter.

Configuration can be supplied through a site-specific plugin or an MU plugin without modifying the feed implementation.

```php
<?php

use ZenCode\CommerceFeed\Configuration\FeedConfiguration;
use ZenCode\CommerceFeed\Product\StockMode;
use ZenCode\CommerceFeed\Product\StockPolicy;

add_filter(
    'zencode_commerce_feed_configuration',
    static fn (): FeedConfiguration => new FeedConfiguration(
        stockPolicy: new StockPolicy(mode: StockMode::Inventory),
        batchSize: 100
    )
);
```

This example selects inventory-based stock representation and uses the standard pricing and hierarchical category policies.

### Configuration Options

| Option | Purpose |
|---|---|
| `pricingPolicy` | Sale-price multiplier and decimal pricing |
| `stockPolicy` | Inventory representation |
| `categoryMode` | Legacy or hierarchical category paths |
| `brandAttribute` | Brand taxonomy mapping |
| `colorAttribute` | Color attribute mapping |
| `sizeAttribute` | Size attribute mapping |
| `eanMetaKey` | EAN metadata mapping |
| `csvPath` | Optional local CSV price source |
| `batchSize` | Product query batch size |
| `releaseRuntimeCache` | Runtime object cache release at batch boundaries |

### Legacy and Standard Policies

Without a configuration filter, the plugin uses `FeedConfiguration::legacy()` to preserve the original integration's behavior.

| Policy | Legacy configuration | Standard configuration |
|---|---|---|
| Sale-price multiplier | `1.12` | `1.00` |
| Inventory | Fixed quantity of 100 | WooCommerce inventory |
| Categories | Legacy representation | Hierarchical paths |
| Batch size | 100 | 100 |
| Runtime cache release | Enabled | Enabled |

The legacy multiplier originated from a specific commercial pricing requirement. It is not a universal tax calculation.

The fixed inventory quantity was introduced because the original integration required a numeric stock representation. It does not represent actual inventory.

### Pricing

Pricing uses arbitrary-precision decimal arithmetic with explicit rounding.

Price selection follows this precedence:

1. Valid positive CSV price override.
2. Positive sale price multiplied by the configured multiplier.
3. Regular product price.

### Inventory

Three stock policies are available:

- **Fixed:** returns a configured quantity.
- **Inventory:** derives quantity from WooCommerce inventory information.
- **Hybrid:** uses tracked inventory and a configurable quantity for unmanaged products.

See [Deployment](docs/DEPLOYMENT.md) for configuration examples and operational requirements.

## Performance

### Runtime Object Cache Growth

The standalone streaming engine maintained a low memory footprint, but WooCommerce integration benchmarks revealed increasing memory consumption as the product catalog grew.

Pagination alone was insufficient because product retrieval populated the WordPress runtime object cache throughout generation.

The implementation now releases runtime cache data at completed batch boundaries when the active cache implementation supports runtime flushing.

Persistent cache invalidation is not requested. Runtime cache release can be disabled through configuration.

### WooCommerce Integration Benchmarks

| Products | Baseline additional memory | Optimized additional memory | Reduction |
|---:|---:|---:|---:|
| 100 | 2.48 MiB | 2.44 MiB | 1.38% |
| 1,000 | 21.89 MiB | 2.44 MiB | 88.84% |
| 10,000 | 225.11 MiB | 2.44 MiB | 98.92% |

Additional memory is measured as the increase in peak PHP allocator memory above the starting baseline.

Across the tested catalog sizes, additional memory remained approximately 2.44 MiB after optimization.

### Median Generation Time

| Products | Baseline | Optimized |
|---:|---:|---:|
| 100 | 269.43 ms | 241.63 ms |
| 1,000 | 2,248.10 ms | 2,298.88 ms |
| 10,000 | 25,439.69 ms | 24,688.96 ms |

The optimization targets memory stability rather than execution speed. The 1,000-product benchmark recorded a small increase in median generation time.

### Methodology

- Local DDEV environment with PHP 8.3, WooCommerce and MariaDB
- Three catalog sizes and two implementation configurations
- Two warm-up executions per catalog size and configuration
- Ten measured executions per catalog size and configuration
- Separate WP-CLI processes
- 60 successful measured executions
- Structural XML validation for every execution
- SHA-256 consistency verification for optimized executions

For the 10,000-product catalog, baseline and optimized XML content also matched by SHA-256.

These results describe the tested environment and workload. They do not establish production performance guarantees or prove constant-space complexity.

See [Benchmarks](docs/BENCHMARKS.md) for detailed methodology, standalone engine measurements and measurement limitations.

## Security & Reliability

The implementation includes:

- Administrative capability and nonce verification
- Private feed storage and local path validation
- Symbolic link and hard link checks
- Exclusive generation locking and atomic publication
- XML character sanitization and structural validation
- DTD and external entity restrictions
- Bounded CSV processing
- Prepared database queries
- HTTP method restrictions
- Dependency auditing and Git history secret scanning

The XML endpoint is intentionally public. Integrations involving confidential pricing or restricted product information require additional access control.

Filesystem protections assume a trusted WordPress installation and a private storage directory that cannot be modified by untrusted users.

See [Security](docs/SECURITY.md) for the threat model, security controls and residual risks.

## Design Boundaries

- One configured feed destination per installation.
- Local filesystem storage and publication.
- No distributed generation coordination across independent storage systems.
- No transactional snapshot of the complete WooCommerce catalog.
- No universal partner-specific XML schema builder.
- No guaranteed memory bound when runtime cache flushing is unavailable or disabled.
- Runtime cache release affects the current request's object cache.
- Not every external product modification triggers immediate regeneration.
- Action Scheduler execution depends on the site's scheduling infrastructure.
- Structural XML validation does not establish compliance with every partner's business requirements.
- Compatibility with arbitrary third-party WooCommerce extensions is not guaranteed.

These constraints define the implementation's supported scope.

## Testing & Code Quality

| Quality measure | Result |
|---|---|
| PHPUnit | 496 passing tests |
| Assertions | 722 |
| PHPStan | Level 10 |
| Coding standard | PSR-12 |
| CI PHP matrix | 8.2, 8.3, 8.4 |
| Composer audit | No known vulnerability advisories at verification |
| Gitleaks | 45 commits scanned, no secrets detected |

PHPStan analysis runs without a baseline.

The historical implementation is retained separately for regression testing and excluded from modern static analysis and coding-standard checks.

### Development Commands

```bash
composer install
composer test
composer analyse
composer lint
composer audit
```

### Standalone Engine Benchmark

```bash
composer benchmark
```

This benchmark measures XML generation, validation and publication independently of WordPress and WooCommerce.

WooCommerce integration benchmarks require an explicitly enabled local development environment. Their dataset preparation and cleanup scripts must not be executed against production catalogs.

## Background

The original feed began as custom code in a WordPress theme's `functions.php`, developed for a commercial WooCommerce integration.

The integration required specific pricing rules, attribute mappings, inventory representation and a partner-defined XML contract. I implemented those requirements directly rather than introducing a general-purpose dependency that would require further adaptation.

Version 2 separates that implementation into a modular, tested architecture that can be adapted to future integrations.

The objective is not to replace established feed plugins or provide a universal one-click solution. Each integration has its own data contract and business rules. Custom development allows me to retain control over those requirements, implementation decisions, debugging and long-term maintenance.

The original implementation was used in production and remains available under the `v1.0.0` Git tag.

Version 2 has been developed and verified in a dedicated local environment. It has not been deployed to production.

## Documentation

- [Architecture](docs/ARCHITECTURE.md)
- [Benchmarks](docs/BENCHMARKS.md)
- [Security](docs/SECURITY.md)
- [Deployment](docs/DEPLOYMENT.md)

## Author

**Marija Dogandzic — ZenCode**

Full-stack development, software architecture and performance engineering.

- [Portfolio](https://zencodelab.dev/)
- [GitHub](https://github.com/MajaMica)

## License

[GPL-2.0-or-later](LICENSE).
