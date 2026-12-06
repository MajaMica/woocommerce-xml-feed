<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Configuration;

use InvalidArgumentException;
use ZenCode\CommerceFeed\Pricing\PricingPolicy;
use ZenCode\CommerceFeed\Product\CategoryMode;
use ZenCode\CommerceFeed\Product\StockMode;
use ZenCode\CommerceFeed\Product\StockPolicy;

final readonly class FeedConfiguration
{
    public function __construct(
        public PricingPolicy $pricingPolicy = new PricingPolicy(),
        public StockPolicy $stockPolicy = new StockPolicy(
            mode: StockMode::Inventory
        ),
        public CategoryMode $categoryMode = CategoryMode::Hierarchical,
        public string $brandAttribute = 'pa_brand',
        public string $colorAttribute = 'pa_color',
        public string $sizeAttribute = 'pa_size',
        public string $eanMetaKey = '_alg_ean',
        public string $csvPath = '',
        public int $batchSize = 100,
        public bool $releaseRuntimeCache = true
    ) {
        if ($this->batchSize < 1) {
            throw new InvalidArgumentException(
                'Batch size must be greater than zero.'
            );
        }

        foreach (
            [
                $this->brandAttribute,
                $this->colorAttribute,
                $this->sizeAttribute,
                $this->eanMetaKey
            ] as $key
        ) {
            if (trim($key) === '') {
                throw new InvalidArgumentException(
                    'Product mapping keys must not be empty.'
                );
            }
        }
    }

    public static function legacy(): self
    {
        return new self(
            pricingPolicy: PricingPolicy::legacy(),
            stockPolicy: StockPolicy::legacy(),
            categoryMode: CategoryMode::Legacy
        );
    }
}
