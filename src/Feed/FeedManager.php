<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Feed;

use InvalidArgumentException;
use ZenCode\CommerceFeed\Configuration\FeedConfiguration;
use ZenCode\CommerceFeed\Infrastructure\WooCommerce\WooCommerceProductSource;

final class FeedManager
{
    public function __construct(
        private readonly FeedConfiguration $configuration,
        private readonly string $path,
        private readonly FeedGenerationService $service = new FeedGenerationService()
    ) {
    }

    public function generate(): FeedGenerationResult
    {
        if (trim($this->path) === '') {
            throw new InvalidArgumentException(
                'Feed storage path is not configured.'
            );
        }

        $source = new WooCommerceProductSource(
            $this->configuration
        );

        return $this->service->generate(
            $source->products(),
            $this->path
        );
    }
}
