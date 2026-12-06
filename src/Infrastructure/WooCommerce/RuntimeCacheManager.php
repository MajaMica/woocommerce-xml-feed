<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Infrastructure\WooCommerce;

use Closure;

final class RuntimeCacheManager
{
    private bool $available;

    private readonly Closure $flush;

    public function __construct(
        bool $enabled = true,
        ?Closure $supports = null,
        ?Closure $flush = null
    ) {
        $supports ??= static fn (): bool =>
            wp_cache_supports('flush_runtime');

        $this->flush = $flush ?? static fn (): bool =>
            wp_cache_flush_runtime();

        $this->available = $enabled && $supports();
    }

    public function release(): void
    {
        if (!$this->available) {
            return;
        }

        if (!(($this->flush)())) {
            $this->available = false;
        }
    }
}
