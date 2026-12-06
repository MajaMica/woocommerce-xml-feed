# Security

## Security Model

WooCommerce XML Feed generates and publishes product data from a trusted WordPress installation.

The security model separates public feed retrieval, privileged administrative operations, background generation and private filesystem storage.

The implementation applies defensive controls at these boundaries rather than treating the generated XML document as inherently trusted.

## Trust Boundaries

| Component | Trust boundary |
|---|---|
| Public HTTP endpoint | Unauthenticated external requests |
| Administration | Authorized WooCommerce management users |
| Product data | Database content requiring normalization and serialization |
| CSV input | Administrator-configured local files |
| Configuration | Trusted PHP configuration |
| Background execution | WordPress and Action Scheduler |
| Feed storage | Private local filesystem |
| Dependencies | Composer-managed runtime and development packages |

The implementation assumes that WordPress, WooCommerce, PHP configuration and installed executable extensions are trusted.

A compromised administrator, malicious installed plugin or compromised hosting environment is outside the protection scope of this implementation.

## Administrative Access

Administrative feed management requires the `manage_woocommerce` capability.

Manual generation requests additionally require:

- HTTP POST
- A valid WordPress nonce
- A configured feed destination

Authorization is checked before processing the generation request.

Administrative requests enqueue background work instead of performing complete feed generation within the HTTP request.

Published product names, SKUs, prices and administrative metadata are escaped before HTML output.

## Public Endpoint

The feed endpoint is intentionally public:

`?xml=customexport`

It supports GET and HEAD requests. Unsupported methods are rejected with HTTP 405.

The endpoint serves the previously published XML document without initiating product retrieval or feed generation.

This prevents ordinary public feed requests from directly triggering expensive catalog processing.

Responses include an XML content type and the `X-Content-Type-Options: nosniff` header.

When a readable published document is unavailable, the endpoint returns HTTP 503.

### Data Exposure

The published document may contain product identifiers, prices, descriptions, inventory quantities and other commercial information.

The implementation does not provide endpoint authentication, partner-specific authorization or confidential pricing protection.

Private filesystem storage prevents direct web-server access to the storage directory. It does not make the intentionally public feed endpoint confidential.

Deployments requiring restricted access must introduce an appropriate authorization mechanism.

## Filesystem Security

### Destination Validation

`FeedPath` validates the configured feed destination.

The destination must:

- Be an absolute local filesystem path.
- Use the expected XML file extension.
- Have an existing destination directory.
- Reside outside known public document roots.
- Satisfy regular-file checks when an existing destination is present.

Stream-wrapper paths and invalid path representations are rejected.

The destination is supplied through trusted application configuration rather than public HTTP request parameters.

### File Identity

`LocalFile` provides filesystem inspection and file-identity verification.

The implementation checks for:

- Regular files
- Symbolic links
- Multiple hard links
- File identity changes between inspection and opening

File identity is compared using filesystem device and inode information where applicable.

These checks reduce filesystem substitution risks but do not eliminate every possible race condition in an attacker-controlled directory.

### Storage Permissions

Feed storage must be located in a private directory writable by the application process.

Temporary feed files and newly created lock files use restrictive permissions.

Existing filesystem permissions must be reviewed during deployment.

Recommended deployment permissions, subject to hosting requirements:

| Resource | Suggested permissions |
|---|---|
| Private storage directory | `0750` |
| Published XML file | `0600` |
| Generation lock file | `0600` |
| Private CSV input | `0600` |

The application process must have the access required to generate and serve the document.

The storage directory must not be writable by untrusted users or unrelated application processes.

## Atomic Publication

Feed generation writes to a temporary file in the destination directory.

The generated document is structurally validated before replacing the published feed.

An exclusive filesystem lock prevents overlapping generation operations targeting the same destination.

Failed generation or validation before publication preserves the previously published document.

Temporary files are removed during failure handling where possible.

Atomic replacement protects against partial document publication under the supported local filesystem assumptions.

It does not provide guaranteed crash durability or transactional consistency with the WooCommerce database.

## XML Security

### Serialization

XML output is generated using XMLWriter rather than manual string concatenation.

Product values are serialized as text content.

`XmlCharacterSanitizer` rejects invalid UTF-8 and removes characters prohibited by XML 1.0.

Product descriptions and other text values are normalized before serialization.

### Validation

`FeedValidator` verifies the expected document structure, element ordering and product count using XMLReader.

The XML reader is configured with network access restrictions.

DTD loading and entity substitution are disabled.

Unsupported document constructs, including document type declarations, are rejected by the feed validator.

These controls reduce XML injection and external entity risks.

Structural validation does not establish the commercial correctness of every exported value.

### External Resources

Image URLs are serialized as product data.

The feed generation pipeline does not download images or retrieve their contents from remote servers.

## CSV Input Security

CSV price overrides are optional and configured through a trusted local path.

The CSV provider does not accept remote URLs or public file uploads.

Input processing applies explicit limits:

| Resource | Default limit |
|---|---:|
| CSV file size | 16 MiB |
| Data rows | 100,000 |
| SKU length | 255 bytes |
| Price length | 64 bytes |

The provider validates local file identity and checks file metadata for changes during processing.

Invalid or non-positive price values are not applied as overrides.

CSV content is treated as data, not executable PHP or shell instructions.

The CSV source must be stored in a trusted location. Atomic replacement is recommended when updating the source file.

Metadata checks cannot reliably detect every possible concurrent modification, particularly changes that preserve file size and observable timestamps.

## Database Access

WooCommerce product retrieval uses WooCommerce APIs.

Direct database operations are limited to scheduling coordination and revision tracking.

Database queries use WordPress prepared statements, including identifier placeholders where required.

The implementation does not construct database queries from public feed request parameters.

Database-backed scheduling locks coordinate refresh requests. Filesystem generation locks separately coordinate publication.

Neither mechanism establishes a transactional snapshot of the complete product catalog.

## Resource Consumption

The implementation reduces generation-related resource consumption through:

- Paginated product retrieval
- Incremental XML serialization
- Streaming XML validation
- Bounded CSV input processing
- Exclusive generation locking
- Deferred and deduplicated product-change refresh requests
- Runtime object cache release when supported

The public endpoint does not initiate feed generation.

These controls reduce resource amplification but do not provide comprehensive denial-of-service protection.

Public requests still consume application, filesystem and network resources.

Rate limiting, monitoring and infrastructure-level abuse protection remain deployment responsibilities.

Memory consumption can vary with individual product complexity, batch size, CSV data and third-party extensions.

## Configuration Security

Configuration is supplied through trusted PHP code and WordPress configuration constants.

The plugin validates the configuration object and configured feed destination before registering generation services.

Invalid configuration prevents normal generation initialization.

Configuration values are not accepted from unauthenticated HTTP requests.

The configuration filter is an extension interface for trusted executable code, not a security sandbox.

## Development Tools

Benchmark scripts are intended exclusively for dedicated local development environments.

Their execution guard requires WP-CLI, a local WordPress environment and explicit benchmark enablement.

Dataset cleanup additionally verifies benchmark metadata, SKU patterns and protected product identities.

Benchmark cleanup is destructive and non-transactional.

Benchmark scripts, test fixtures, development tools and development dependencies should not be included in the production distribution.

## Security Verification

The modernization includes automated tests covering filesystem boundaries, XML processing, CSV input, pricing validation and generation failure handling.

Verification performed during development:

| Check | Result |
|---|---|
| PHPUnit | 496 passing tests, 722 assertions |
| PHPStan | Level 10, no baseline |
| PHP_CodeSniffer | PSR-12 compliance |
| Composer audit | No known vulnerability advisories reported |
| Gitleaks | 45 commits scanned, no secrets detected |
| CI | PHP 8.2, 8.3 and 8.4 |

Integration verification also exercised administrative request restrictions, HTTP method handling, invalid storage destinations, generation locking and preservation of previously published output.

These results describe the verified development state.

They do not constitute an independent penetration test, a complete supply-chain audit or a guarantee that vulnerabilities are absent.

## Residual Risks

| Risk | Remaining consideration |
|---|---|
| Public data disclosure | Endpoint authentication is not implemented |
| Filesystem races | Storage requires a trusted private directory |
| Concurrent catalog changes | No transactional catalog snapshot |
| Unsupported product changes | Some modifications require manual or recurring refresh |
| External object caches | Runtime cache behavior depends on the implementation |
| Resource exhaustion | Infrastructure-level protection remains necessary |
| Dependency vulnerabilities | New vulnerabilities may be disclosed after verification |
| Privileged compromise | Malicious executable extensions are outside the trust model |
| Crash durability | Atomic publication does not guarantee persistence after power loss |

## Operational Recommendations

- Keep WordPress, WooCommerce, PHP and dependencies updated.
- Use a private storage directory with restrictive permissions.
- Do not expose CSV sources through the web server.
- Review the exported fields before enabling public access.
- Monitor generation failures and publication timestamps.
- Apply infrastructure-level request limits where appropriate.
- Maintain database and filesystem backups.
- Review configuration changes before deployment.
- Repeat dependency and security checks before releasing updates.
- Exclude development and benchmark tooling from production packages.

## Reporting Security Issues

Security reports should include the affected version, relevant configuration, reproduction steps and expected security impact.

Avoid publishing credentials, private catalog data or working exploit details in public GitHub issues.

Contact the maintainer privately before public disclosure where possible.

## Related Documentation

- [Architecture](ARCHITECTURE.md)
- [Benchmarks](BENCHMARKS.md)
- [Deployment](DEPLOYMENT.md)
