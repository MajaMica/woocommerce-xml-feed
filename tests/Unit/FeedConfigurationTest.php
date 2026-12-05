<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZenCode\CommerceFeed\Configuration\FeedConfiguration;
use ZenCode\CommerceFeed\Pricing\PricingPolicy;
use ZenCode\CommerceFeed\Product\CategoryMode;
use ZenCode\CommerceFeed\Product\StockMode;
use ZenCode\CommerceFeed\Product\StockPolicy;

final class FeedConfigurationTest extends TestCase
{
    public function testDefaultConfiguration(): void
    {
        $configuration = new FeedConfiguration();

        self::assertSame(
            '1.00',
            (string) $configuration->pricingPolicy->saleMultiplier
        );

        self::assertSame(
            StockMode::Inventory,
            $configuration->stockPolicy->mode
        );

        self::assertSame(
            CategoryMode::Hierarchical,
            $configuration->categoryMode
        );

        self::assertSame('pa_brand', $configuration->brandAttribute);
        self::assertSame('pa_color', $configuration->colorAttribute);
        self::assertSame('pa_size', $configuration->sizeAttribute);
        self::assertSame('_alg_ean', $configuration->eanMetaKey);
        self::assertSame('', $configuration->csvPath);
        self::assertSame(100, $configuration->batchSize);
    }

    public function testLegacyConfiguration(): void
    {
        $configuration = FeedConfiguration::legacy();

        self::assertSame(
            '1.12',
            (string) $configuration->pricingPolicy->saleMultiplier
        );

        self::assertSame(
            StockMode::Fixed,
            $configuration->stockPolicy->mode
        );

        self::assertSame(
            100,
            $configuration->stockPolicy->fixedQuantity
        );

        self::assertSame(
            CategoryMode::Legacy,
            $configuration->categoryMode
        );

        self::assertSame(100, $configuration->batchSize);
        self::assertSame('', $configuration->csvPath);
    }

    public function testCustomConfiguration(): void
    {
        $pricing = new PricingPolicy('1.05');

        $stock = new StockPolicy(
            mode: StockMode::Hybrid,
            unmanagedQuantity: 50
        );

        $configuration = new FeedConfiguration(
            pricingPolicy: $pricing,
            stockPolicy: $stock,
            categoryMode: CategoryMode::Legacy,
            brandAttribute: 'pa_manufacturer',
            colorAttribute: 'pa_colour',
            sizeAttribute: 'pa_dimensions',
            eanMetaKey: '_custom_ean',
            csvPath: '/private/prices.csv',
            batchSize: 250
        );

        self::assertSame($pricing, $configuration->pricingPolicy);
        self::assertSame($stock, $configuration->stockPolicy);
        self::assertSame(CategoryMode::Legacy, $configuration->categoryMode);
        self::assertSame('pa_manufacturer', $configuration->brandAttribute);
        self::assertSame('pa_colour', $configuration->colorAttribute);
        self::assertSame('pa_dimensions', $configuration->sizeAttribute);
        self::assertSame('_custom_ean', $configuration->eanMetaKey);
        self::assertSame('/private/prices.csv', $configuration->csvPath);
        self::assertSame(250, $configuration->batchSize);
    }

    #[DataProvider('invalidBatchSizes')]
    public function testRejectsInvalidBatchSize(int $batchSize): void
    {
        $this->expectException(InvalidArgumentException::class);

        new FeedConfiguration(batchSize: $batchSize);
    }

    public static function invalidBatchSizes(): array
    {
        return [
            [0],
            [-1],
            [-100],
        ];
    }

    #[DataProvider('invalidMappingKeys')]
    public function testRejectsEmptyMappingKeys(
        string $key,
        string $value
    ): void {
        $this->expectException(InvalidArgumentException::class);

        new FeedConfiguration(...[$key => $value]);
    }

    public static function invalidMappingKeys(): array
    {
        return [
            ['brandAttribute', ''],
            ['brandAttribute', '   '],
            ['colorAttribute', ''],
            ['colorAttribute', '   '],
            ['sizeAttribute', ''],
            ['sizeAttribute', '   '],
            ['eanMetaKey', ''],
            ['eanMetaKey', '   '],
        ];
    }

    public function testAcceptsMinimumBatchSize(): void
    {
        $configuration = new FeedConfiguration(batchSize: 1);

        self::assertSame(1, $configuration->batchSize);
    }

    public function testConfigurationsAreIndependent(): void
    {
        $standard = new FeedConfiguration();
        $legacy = FeedConfiguration::legacy();

        self::assertNotSame(
            $standard->pricingPolicy,
            $legacy->pricingPolicy
        );

        self::assertNotSame(
            $standard->stockPolicy,
            $legacy->stockPolicy
        );

        self::assertSame(
            StockMode::Inventory,
            $standard->stockPolicy->mode
        );

        self::assertSame(
            StockMode::Fixed,
            $legacy->stockPolicy->mode
        );
    }
}
