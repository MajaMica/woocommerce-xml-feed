<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Feed;

final readonly class FeedGenerationResult
{
    public function __construct(
        public string $path,
        public int $productCount,
        public int $fileSize,
        public float $durationMs
    ) {
    }
}
