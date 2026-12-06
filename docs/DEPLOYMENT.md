# Deployment

## Requirements

- PHP 8.2 or later
- WordPress 6.2 or later, subject to WooCommerce compatibility
- Active WooCommerce installation
- XMLWriter and XMLReader extensions
- Composer runtime dependencies
- Operational Action Scheduler
- Private local filesystem storage

Integration testing was performed with WordPress 7.1.5, WooCommerce 11.3.1, PHP 8.3 and MariaDB 10.11.

The declared minimum versions do not represent a comprehensive integration compatibility matrix.

## Installation

Install runtime dependencies:

    composer install --no-dev --optimize-autoloader

Place the plugin directory inside `wp-content/plugins/`.

Create a private storage directory outside all public document roots.

Configure the destination in `wp-config.php`:

    define(
        'ZENCODE_COMMERCE_FEED_PATH',
        '/absolute/private/storage/commerce-feed/products.xml'
    );

The destination directory must exist before plugin initialization and must be writable by the application process.

## Filesystem Permissions

| Resource | Recommended permissions |
|---|---|
| Private storage directory | 0750 |
| Published XML document | 0600 |
| Generation lock file | 0600 |
| Private CSV source | 0600 |

Adapt ownership and permissions to the hosting environment.

The storage directory must not be writable by untrusted users or unrelated applications.

Do not use unrestricted permissions such as 0777 to resolve access problems.

Review existing lock file permissions separately.

## Activation and First Publication

1. Activate WooCommerce.
2. Activate WooCommerce XML Feed.
3. Navigate to WooCommerce > XML Feed.
4. Select Generate feed.
5. Allow Action Scheduler to process the request.
6. Verify publication metadata and the price preview.
7. Open the published XML endpoint.

The endpoint is:

    https://example.com/?xml=customexport

Until a readable feed is available, the endpoint returns HTTP 503.

An accepted generation request does not indicate that publication has completed.

## Configuration

The plugin uses the legacy integration configuration by default.

Register a site-specific configuration through the `zencode_commerce_feed_configuration` filter to customize pricing, inventory, category representation, attribute mappings and CSV overrides.

See the configuration examples in the [README](../README.md).

Review all business rules against the receiving partner's requirements before publication.

External CSV changes require an explicit refresh or the next recurring generation.

## Background Generation

Generation uses Action Scheduler.

The default recurring interval is 3600 seconds. Supported product changes request a deferred refresh with a default delay of 60 seconds.

These values describe scheduling configuration, not guaranteed publication deadlines.

Actual execution depends on available workers, queued actions and the site's scheduling infrastructure.

Monitor pending and failed actions through the Scheduled Actions administration interface.

## Runtime Cache Management

Runtime cache release is enabled by default.

The implementation checks whether the active object cache supports runtime flushing.

It does not request persistent cache invalidation.

Set `releaseRuntimeCache` to false in the configuration object to disable this optimization.

Memory consumption may increase when runtime cache release is disabled or unsupported.

Review external object cache compatibility before production deployment.

## HTTP Verification

Verify the published endpoint:

    curl -fsS 'https://example.com/?xml=customexport' -o feed.xml

    curl -I 'https://example.com/?xml=customexport'

Confirm that GET returns HTTP 200 with the expected XML document and HEAD returns HTTP 200 without a response body.

Verify the XML content type, exported product count, pricing, inventory and administrative preview.

The endpoint is intentionally public. Introduce appropriate access control before publishing confidential commercial information.

## Troubleshooting

| Symptom | Investigation |
|---|---|
| HTTP 503 | Destination configuration and publication status |
| Generation remains pending | Action Scheduler and background execution |
| Publication fails | Application logs and filesystem permissions |
| Missing products | Publication status, SKU and product eligibility |
| Incorrect prices | Pricing policy and CSV overrides |
| Incorrect stock | Inventory policy |
| Incorrect categories | Category mode and product taxonomy |
| High memory consumption | Batch size, runtime cache support and CSV size |
| Stale feed | Scheduled actions and supported change events |

A generation failure before publication preserves the previous published document.

Invalid plugin configuration may prevent the endpoint from serving that document until configuration is corrected.

## Updates and Rollback

Before updating:

1. Back up the database and plugin files.
2. Preserve the published XML document and configuration.
3. Verify WooCommerce compatibility.
4. Install the updated runtime package.
5. Request generation and verify the resulting document.

If rollback is required, restore the previous compatible plugin version and its corresponding configuration.

Do not delete generation lock files while generation may still be running.

Plugin deactivation removes its scheduled generation actions but does not automatically remove published feed files.

## Production Distribution

Include:

- Plugin entry point
- Runtime source files
- Composer metadata and lock file
- Installed runtime dependencies
- License and documentation

Exclude development dependencies, tests, benchmark scripts, fixtures, development caches and Git metadata.

The historical regression implementation is not required by the modern runtime pipeline.

## Deployment Checklist

- [ ] PHP and WooCommerce compatibility verified
- [ ] Runtime dependencies installed
- [ ] Private storage configured
- [ ] Restrictive filesystem permissions
- [ ] Business rules and product mappings verified
- [ ] Public data exposure reviewed
- [ ] Action Scheduler operational
- [ ] Initial feed published
- [ ] HTTP endpoint verified
- [ ] XML validated against partner requirements
- [ ] Monitoring and backups configured
- [ ] Development tools excluded

## Related Documentation

- [Architecture](ARCHITECTURE.md)
- [Benchmarks](BENCHMARKS.md)
- [Security](SECURITY.md)
