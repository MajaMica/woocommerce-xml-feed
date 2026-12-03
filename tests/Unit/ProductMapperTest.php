<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Tests\Unit;

use PHPUnit\Framework\TestCase;
use ZenCode\CommerceFeed\Pricing\PricingEngine;
use ZenCode\CommerceFeed\Pricing\PricingPolicy;
use ZenCode\CommerceFeed\Product\AttributeResolver;
use ZenCode\CommerceFeed\Product\CategoryResolver;
use ZenCode\CommerceFeed\Product\DimensionResolver;
use ZenCode\CommerceFeed\Product\ImageResolver;
use ZenCode\CommerceFeed\Product\ProductData;
use ZenCode\CommerceFeed\Product\ProductMapper;
use ZenCode\CommerceFeed\Product\ProductSnapshot;
use ZenCode\CommerceFeed\Product\StockMode;
use ZenCode\CommerceFeed\Product\StockPolicy;
use ZenCode\CommerceFeed\Product\StockResolver;

final class ProductMapperTest extends TestCase
{
    private function mapper(
        StockMode $stockMode = StockMode::Fixed
    ): ProductMapper {
        return new ProductMapper(
            pricingEngine: new PricingEngine(
                PricingPolicy::legacy()
            ),
            imageResolver: new ImageResolver(
                static fn (int $id): string =>
                    'https://example.com/image-' . $id . '.jpg'
            ),
            attributeResolver: new AttributeResolver(
                static fn (int $id, string $taxonomy): array =>
                    ['Zen Brand']
            ),
            categoryResolver: new CategoryResolver(
                static fn (int $id): ?array => null
            ),
            dimensionResolver: new DimensionResolver(),
            stockResolver: new StockResolver(
                new StockPolicy($stockMode)
            )
        );
    }

    public function testCompleteProductMapping(): void
    {
        $snapshot = new ProductSnapshot(
            id: 42,
            sku: 'ZEN-001',
            name: 'Modern Sofa',
            description: '<p>Premium &amp; comfortable</p>',
            shortDescription: '90 x 80 x 70 cm',
            ean: '0123456789012',
            featuredImageId: 10,
            galleryImageIds: [10, 11, 12],
            attributes: [
                'pa_color' => 'Black',
                'pa_size' => 'Large',
            ],
            categories: [
                [
                    'id' => 1,
                    'name' => 'Furniture',
                    'parent' => 0,
                ],
                [
                    'id' => 2,
                    'name' => 'Sofas',
                    'parent' => 1,
                ],
            ],
            regularPrice: '1000',
            salePrice: '800',
            taxClass: 'standard',
            weight: '12.5',
            manageStock: true,
            stockQuantity: 25
        );

        $data = $this->mapper(
            StockMode::Inventory
        )->map($snapshot);

        self::assertInstanceOf(ProductData::class, $data);
        self::assertSame(42, $data->id);
        self::assertSame('ZEN-001', $data->sku);
        self::assertSame('Modern Sofa', $data->name);
        self::assertSame(
            'Premium & comfortable',
            $data->description
        );
        self::assertSame('0123456789012', $data->ean);
        self::assertSame([
            'https://example.com/image-10.jpg',
            'https://example.com/image-11.jpg',
            'https://example.com/image-12.jpg',
        ], $data->images);
        self::assertSame('Zen Brand', $data->brand);
        self::assertSame(
            'Furniture > Sofas',
            $data->categoryPath
        );
        self::assertSame('', $data->purchasePrice);
        self::assertSame('896', $data->salePrice);
        self::assertSame('standard', $data->taxClass);
        self::assertSame('90', $data->width);
        self::assertSame('80', $data->length);
        self::assertSame('70', $data->height);
        self::assertSame('12.5', $data->weight);
        self::assertSame('Black', $data->color);
        self::assertSame('Large', $data->size);
        self::assertSame(42, $data->groupId);
        self::assertSame(25, $data->stock);
    }

    public function testMissingSkuReturnsNull(): void
    {
        $snapshot = new ProductSnapshot(
            id: 1,
            sku: '',
            name: 'Product'
        );

        self::assertNull(
            $this->mapper()->map($snapshot)
        );
    }

    public function testLegacyZeroSkuReturnsNull(): void
    {
        $snapshot = new ProductSnapshot(
            id: 1,
            sku: '0',
            name: 'Product'
        );

        self::assertNull(
            $this->mapper()->map($snapshot)
        );
    }

    public function testCsvPriceOverride(): void
    {
        $snapshot = new ProductSnapshot(
            id: 1,
            sku: 'ZEN-001',
            name: 'Product',
            regularPrice: '1000',
            salePrice: '800'
        );

        $data = $this->mapper()->map(
            $snapshot,
            '750.25'
        );

        self::assertSame('750.25', $data->salePrice);
    }

    public function testRegularPriceFallback(): void
    {
        $snapshot = new ProductSnapshot(
            id: 1,
            sku: 'ZEN-001',
            name: 'Product',
            regularPrice: '199.99'
        );

        $data = $this->mapper()->map($snapshot);

        self::assertSame('199.99', $data->salePrice);
    }

    public function testNativeDimensionsTakePrecedence(): void
    {
        $snapshot = new ProductSnapshot(
            id: 1,
            sku: 'ZEN-001',
            name: 'Product',
            shortDescription: '90 x 80 x 70',
            width: '45',
            length: '35',
            height: '60'
        );

        $data = $this->mapper()->map($snapshot);

        self::assertSame('45', $data->width);
        self::assertSame('35', $data->length);
        self::assertSame('60', $data->height);
    }

    public function testLegacyStockPolicy(): void
    {
        $snapshot = new ProductSnapshot(
            id: 1,
            sku: 'ZEN-001',
            name: 'Product',
            manageStock: true,
            stockQuantity: 0,
            stockStatus: 'outofstock'
        );

        $data = $this->mapper()->map($snapshot);

        self::assertSame(100, $data->stock);
    }

    public function testHybridStockPolicy(): void
    {
        $snapshot = new ProductSnapshot(
            id: 1,
            sku: 'ZEN-001',
            name: 'Product'
        );

        $data = $this->mapper(
            StockMode::Hybrid
        )->map($snapshot);

        self::assertSame(100, $data->stock);
    }

    public function testInventoryStockPolicy(): void
    {
        $snapshot = new ProductSnapshot(
            id: 1,
            sku: 'ZEN-001',
            name: 'Product',
            manageStock: true,
            stockQuantity: 17
        );

        $data = $this->mapper(
            StockMode::Inventory
        )->map($snapshot);

        self::assertSame(17, $data->stock);
    }

    public function testUnicodeAndEntityNormalization(): void
    {
        $snapshot = new ProductSnapshot(
            id: 1,
            sku: 'ZEN-001',
            name: 'Čelični stolovi &amp; stolice',
            description: '<p>Široko&nbsp; sedište</p>'
        );

        $data = $this->mapper()->map($snapshot);

        self::assertSame(
            'Čelični stolovi & stolice',
            $data->name
        );
        self::assertSame(
            'Široko sedište',
            $data->description
        );
    }

    public function testEmptyOptionalFields(): void
    {
        $snapshot = new ProductSnapshot(
            id: 1,
            sku: 'ZEN-001',
            name: 'Product'
        );

        $data = $this->mapper()->map($snapshot);

        self::assertSame('', $data->ean);
        self::assertSame('', $data->description);
        self::assertSame([], $data->images);
        self::assertSame('', $data->categoryPath);
        self::assertSame('', $data->width);
        self::assertSame('', $data->length);
        self::assertSame('', $data->height);
        self::assertSame('', $data->weight);
        self::assertSame('', $data->color);
        self::assertSame('', $data->size);
        self::assertSame('0', $data->salePrice);
    }
}
