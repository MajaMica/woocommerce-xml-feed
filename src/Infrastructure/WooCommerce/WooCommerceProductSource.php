<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Infrastructure\WooCommerce;

use Generator;
use ZenCode\CommerceFeed\Product\ProductData;
use ZenCode\CommerceFeed\Configuration\FeedConfiguration;
use ZenCode\CommerceFeed\Pricing\CsvPriceProvider;

final class WooCommerceProductSource
{
    public function __construct(
        private readonly FeedConfiguration $configuration
    ) {
    }

    /** @return Generator<int, ProductData> */
    public function products(): Generator
    {
        $configuration = $this->configuration;

        $prices = (new CsvPriceProvider())->load(
            $configuration->csvPath
        );

        $repository = new ProductRepository(
            $configuration->batchSize
        );

        $snapshotFactory = new ProductSnapshotFactory(
            colorAttribute: $configuration->colorAttribute,
            sizeAttribute: $configuration->sizeAttribute,
            eanMetaKey: $configuration->eanMetaKey
        );

        $mapper = (new ProductMapperFactory())->create(
            pricingPolicy: $configuration->pricingPolicy,
            stockPolicy: $configuration->stockPolicy,
            categoryMode: $configuration->categoryMode,
            brandAttribute: $configuration->brandAttribute,
            colorAttribute: $configuration->colorAttribute,
            sizeAttribute: $configuration->sizeAttribute
        );

        $runtimeCache = new RuntimeCacheManager(
            $configuration->releaseRuntimeCache
        );

        foreach ($repository->products($runtimeCache->release(...)) as $product) {
            $snapshot = $snapshotFactory->create($product);

            $data = $mapper->map(
                $snapshot,
                $prices[$snapshot->sku] ?? null
            );

            if ($data !== null) {
                yield $data;
            }
        }
    }
}
