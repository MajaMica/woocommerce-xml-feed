<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Feed;

use RuntimeException;
use ZenCode\CommerceFeed\Storage\AtomicFeedStorage;
use ZenCode\CommerceFeed\Storage\FeedLock;
use ZenCode\CommerceFeed\Xml\FeedValidator;
use ZenCode\CommerceFeed\Xml\XmlFeedWriter;

final class FeedGenerationService
{
    public function __construct(
        private readonly XmlFeedWriter $writer = new XmlFeedWriter(),
        private readonly FeedValidator $validator = new FeedValidator(),
        private readonly AtomicFeedStorage $storage = new AtomicFeedStorage(),
        private readonly FeedLock $lock = new FeedLock()
    ) {
    }

    /** @param iterable<\ZenCode\CommerceFeed\Product\ProductData> $products */
    public function generate(
        iterable $products,
        string $destination
    ): FeedGenerationResult {
        return $this->lock->execute(
            $destination . '.lock',
            function () use ($products, $destination): FeedGenerationResult {
                $startedAt = hrtime(true);
                $productCount = 0;
                $fileSize = 0;

                $this->storage->publish(
                    $destination,
                    function (string $temporary) use (
                        $products,
                        &$productCount,
                        &$fileSize
                    ): void {
                        $expectedCount = 0;

                        $countedProducts = static function () use (
                            $products,
                            &$expectedCount
                        ): iterable {
                            foreach ($products as $product) {
                                $expectedCount++;

                                yield $product;
                            }
                        };

                        $this->writer->toFile(
                            $countedProducts(),
                            $temporary
                        );

                        $productCount = $this->validator->validate(
                            $temporary
                        );

                        if ($productCount !== $expectedCount) {
                            throw new RuntimeException(
                                'Generated product count does not match.'
                            );
                        }

                        clearstatcache(true, $temporary);

                        $size = filesize($temporary);

                        if ($size === false || $size === 0) {
                            throw new RuntimeException(
                                'Unable to determine feed file size.'
                            );
                        }

                        $fileSize = $size;
                    }
                );

                return new FeedGenerationResult(
                    path: $destination,
                    productCount: $productCount,
                    fileSize: $fileSize,
                    durationMs: (hrtime(true) - $startedAt) / 1_000_000
                );
            }
        );
    }
}
