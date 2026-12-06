# Architecture

## Overview

WooCommerce XML Feed separates product retrieval, business rules, XML serialization, validation, publication and HTTP delivery.

Feed generation is a background operation. The public endpoint and administrative preview consume the published XML document independently of the generation process.

## Component Structure

| Namespace | Responsibility |
|---|---|
| `Configuration` | Immutable integration configuration |
| `Infrastructure\WooCommerce` | Product retrieval and WooCommerce adaptation |
| `Product` | Product mapping, data models and attribute resolution |
| `Pricing` | Decimal pricing and CSV overrides |
| `Xml` | XML serialization, sanitization and validation |
| `Storage` | Filesystem validation, locking and atomic publication |
| `Feed` | Generation orchestration |
| `Scheduling` | Background execution and change tracking |
| `Http` | Published feed delivery |
| `Admin` | Generation requests and published feed preview |
| `Support` | Shared text normalization |

The product mapping, pricing and XML components are separated from direct WordPress API calls wherever practical. WooCommerce-specific data access is concentrated in the infrastructure layer.

## Product Processing Pipeline

```mermaid
flowchart LR
    A[WooCommerce] --> B[ProductRepository]
    B --> C[ProductSnapshotFactory]
    C --> D[ProductSnapshot]
    D --> E[ProductMapper]
    F[Configuration] --> E
    G[CSV Overrides] --> E
    E --> H[ProductData]
    H --> I[XmlFeedWriter]
```

### Product Retrieval

`ProductRepository` retrieves published products through paginated WooCommerce queries.

Products are processed in ascending ID order. The repository yields product objects incrementally rather than returning the complete catalog as an array.

Products without a usable SKU are excluded.

The default batch size is 100 and can be configured through `FeedConfiguration`.

### Snapshot and Mapping

`ProductSnapshotFactory` adapts WooCommerce product objects into immutable `ProductSnapshot` instances.

`ProductMapper` coordinates the dedicated business-rule components:

- `PricingEngine`
- `ImageResolver`
- `AttributeResolver`
- `CategoryResolver`
- `DimensionResolver`
- `StockResolver`
- `TextNormalizer`

The resulting `ProductData` object represents the data required by the XML schema.

The XML writer does not calculate prices, resolve inventory or query WooCommerce.

### Pricing

Pricing uses `brick/math` for arbitrary-precision decimal arithmetic.

CSV overrides are loaded once per generation and matched by SKU. Valid positive overrides take precedence over sale and regular prices.

Sale-price multiplication uses explicit decimal rounding rather than binary floating-point arithmetic.

The original commercial multiplier is retained through the legacy pricing policy.

### Product Dimensions

Native WooCommerce dimensions take precedence over values extracted from the short description.

The fallback parser is used only when the native dimensions are empty. It supports the dimension formats covered by the regression tests.

The parser is not a general-purpose measurement extraction or unit conversion system.

## Feed Generation

`FeedManager` connects the configured WooCommerce product source to `FeedGenerationService`.

```mermaid
flowchart TD
    A[Generation Request] --> B[Acquire Exclusive Lock]
    B --> C{Lock Acquired?}
    C -->|No| D[Generation Deferred]
    C -->|Yes| E[Create Temporary File]
    E --> F[Stream Product XML]
    F --> G[Validate XML Structure]
    G --> H[Verify Product Count]
    H --> I{Valid?}
    I -->|Yes| J[Atomic Replacement]
    I -->|No| K[Discard Temporary File]
    J --> L[Release Lock]
    K --> L
```

The generation service coordinates the following operations:

1. Acquire an exclusive filesystem lock.
2. Create a temporary file in the destination directory.
3. Consume the product source incrementally.
4. Serialize each product using XMLWriter.
5. Validate the generated document using XMLReader.
6. Compare the validated product count with the serialized count.
7. Publish the validated document through atomic replacement.
8. Release the lock and return generation metadata.

Exceptions during generation or validation prevent publication of the temporary document.

The previously published feed is preserved when generation fails before replacement.

### Generation Result

`FeedGenerationResult` provides:

- Published file path
- Exported product count
- Published file size
- Generation duration

These values describe the completed generation operation.

## XML Serialization and Validation

`FeedSchema` defines the root element, product element and ordered product fields.

`XmlFeedWriter` serializes the mapped product data incrementally. XML output is flushed to the destination stream during generation rather than accumulated as a complete document in PHP memory.

`XmlCharacterSanitizer` rejects invalid UTF-8 and removes characters prohibited by XML 1.0.

`FeedValidator` reads the generated file incrementally and verifies:

- Expected root and product elements
- Required fields and field ordering
- Valid element nesting
- Complete document structure
- Absence of unsupported document constructs
- Product count

DTD loading and entity substitution are disabled.

Validation is structural. It does not establish that prices, inventory quantities or other business values satisfy every receiving partner's requirements.

## Storage and Publication

`FeedPath` validates the configured local destination and rejects storage inside known public document roots.

`LocalFile` provides regular-file and file-identity checks used by filesystem operations.

`AtomicFeedStorage` creates the temporary document in the destination directory and publishes it through a filesystem rename after successful generation and validation.

Keeping temporary and published files in the same directory avoids cross-filesystem publication.

`FeedLock` prevents simultaneous generation operations targeting the same configured feed.

The locking and publication design assumes a trusted local filesystem and a private directory that cannot be modified by untrusted users.

### Atomicity Boundaries

Atomic publication prevents readers from observing a partially written replacement document under the supported filesystem assumptions.

It does not provide:

- Transactional consistency with the WooCommerce database
- Distributed coordination across independent filesystems
- Guaranteed persistence following sudden power loss
- Protection against arbitrary modification by privileged local processes

The implementation does not perform an explicit filesystem synchronization operation before publication.

## Scheduling

Background generation uses WooCommerce's Action Scheduler infrastructure.

`FeedScheduler` coordinates three execution paths:

| Trigger | Purpose |
|---|---|
| Recurring generation | Periodic refresh and eventual recovery |
| Manual generation | Administrator-requested refresh |
| Product change | Deferred regeneration after supported catalog changes |

Manual generation requests enqueue background work rather than generating the complete document inside the administrative request.

### Change Tracking

`ProductChangeListener` registers supported WooCommerce and WordPress product-change hooks.

`FeedRevision` maintains a database-backed revision counter. Supported change events increment this counter.

`SchedulingLock` serializes the check-and-schedule operation used to deduplicate pending change-triggered jobs.

The revision counter and scheduling lock serve different purposes:

- The revision counter detects changes.
- The scheduling lock coordinates refresh requests.
- The generation lock prevents simultaneous file generation.

```mermaid
flowchart TD
    A[Supported Product Change] --> B[Increment Revision]
    B --> C[Acquire Scheduling Lock]
    C --> D{Refresh Already Pending?}
    D -->|Yes| E[Keep Existing Job]
    D -->|No| F[Schedule Deferred Refresh]
    E --> G[Release Scheduling Lock]
    F --> G
```

### Changes During Generation

The scheduler reads the revision before generation and checks it again after generation completes.

If the revision changed, a subsequent refresh is requested.

This reduces the likelihood that changes occurring during generation remain unpublished until the next recurring job.

Revision tracking does not establish a transactional catalog snapshot or guarantee that every database modification is detected.

Direct database changes, unsupported extension behavior and external CSV updates may require an explicit refresh.

## Runtime Cache Management

Integration benchmarks identified WordPress runtime object cache growth as a significant source of PHP memory consumption.

Although product queries were paginated, cached product-related objects accumulated throughout the generation process.

`RuntimeCacheManager` addresses this behavior by releasing runtime cache data at completed product-query batch boundaries.

The repository invokes a batch-completion callback independently of the number of successfully mapped products.

The cache manager:

- Checks whether runtime cache flushing is supported.
- Releases runtime cache data after completed batches.
- Stops attempting further releases if the operation reports failure.
- Supports an explicit configuration opt-out.

The implementation uses `wp_cache_flush_runtime()` rather than requesting a global persistent cache flush.

### Trade-offs

Runtime cache release affects the current request's object cache, not only objects created by this plugin.

Subsequent product operations may need to retrieve data that would otherwise remain cached.

The optimization therefore prioritizes predictable memory consumption over retaining every cached object throughout generation.

Memory stability was observed across the tested catalog sizes. Equivalent behavior is not guaranteed with every object cache implementation, extension combination or product dataset.

See [Benchmarks](BENCHMARKS.md) for measured results.

## HTTP Delivery

`FeedEndpoint` serves the published document through:

`?xml=customexport`

The endpoint supports GET and HEAD requests and rejects unsupported HTTP methods.

It returns HTTP 503 when a readable published feed is unavailable.

The endpoint does not invoke the product repository, pricing engine or XML generation service.

This separates catalog processing costs from feed retrieval requests.

The endpoint is intentionally public. Access restrictions must be introduced separately when required by the integration.

## Administration

`FeedAdmin` exposes the WooCommerce XML Feed administration page.

Administrative operations require the `manage_woocommerce` capability. Manual generation requests additionally require POST and a valid nonce.

The administration page displays publication metadata and a limited price preview.

`PublishedFeedReader` reads the first 50 products from the published document rather than independently recalculating their prices.

This keeps the preview aligned with the actual exported data.

## Architectural Decisions

| Decision | Rationale | Trade-off |
|---|---|---|
| Paginated retrieval | Avoid loading the entire product collection at once | Offset pagination is sensitive to concurrent catalog changes |
| Immutable data objects | Explicit data boundaries between processing stages | Additional mapping objects |
| Decimal arithmetic | Predictable pricing calculations | External runtime dependency |
| Incremental XML serialization | Avoid retaining the complete document in PHP memory | More explicit stream handling |
| Validation before publication | Preserve the previous feed on invalid output | Additional sequential file read |
| Atomic file replacement | Prevent partial document publication | Local filesystem assumptions |
| Exclusive generation lock | Prevent overlapping writes | Concurrent generation requests cannot run simultaneously |
| Deferred refresh | Consolidate repeated product changes | Publication is not immediate |
| Runtime cache release | Limit request-local cache growth | Potential additional database retrieval |
| Legacy configuration | Preserve the original integration contract | Compatibility-specific defaults |

## Supported Scope

The architecture is intended for a single configured feed destination within a WooCommerce installation using local filesystem storage.

The implementation does not provide distributed storage coordination, a transactional catalog snapshot, a universal schema builder or comprehensive compatibility with arbitrary third-party extensions.

Product variation behavior and compatibility with different WooCommerce data models require integration-specific verification.

The original implementation is retained in `src/Legacy.php` for regression testing. It is not part of the modern runtime generation pipeline.

## Related Documentation

- [Benchmarks](BENCHMARKS.md)
- [Security](SECURITY.md)
- [Deployment](DEPLOYMENT.md)
