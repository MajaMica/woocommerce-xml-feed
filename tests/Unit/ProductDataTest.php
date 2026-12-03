<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Tests\Unit;

use Error;
use PHPUnit\Framework\TestCase;
use ZenCode\CommerceFeed\Product\ProductData;

final class ProductDataTest extends TestCase
{
    private function createProduct(): ProductData
    {
        return new ProductData(
            id: 42,
            ean: '0012345678901',
            sku: '00042',
            name: 'Test Product',
            description: 'Product description',
            images: [
                'https://example.com/image.jpg',
                'https://example.com/gallery.jpg',
            ],
            brand: 'Test Brand',
            categoryPath: 'Furniture > Chairs',
            purchasePrice: '',
            salePrice: '9007199254740993.01',
            taxClass: '',
            width: '45.5',
            length: '35',
            height: '60',
            weight: '12.75',
            color: 'Black',
            size: 'Large',
            groupId: 42,
            stock: 100
        );
    }

    public function testProductIdentity(): void
    {
        $product = $this->createProduct();

        self::assertSame(42, $product->id);
        self::assertSame('0012345678901', $product->ean);
        self::assertSame('00042', $product->sku);
        self::assertSame('Test Product', $product->name);
        self::assertSame('Product description', $product->description);
    }

    public function testPricePrecision(): void
    {
        $product = $this->createProduct();

        self::assertSame('', $product->purchasePrice);
        self::assertSame(
            '9007199254740993.01',
            $product->salePrice
        );
    }

    public function testImages(): void
    {
        self::assertSame(
            [
                'https://example.com/image.jpg',
                'https://example.com/gallery.jpg',
            ],
            $this->createProduct()->images
        );
    }

    public function testDimensions(): void
    {
        $product = $this->createProduct();

        self::assertSame('45.5', $product->width);
        self::assertSame('35', $product->length);
        self::assertSame('60', $product->height);
        self::assertSame('12.75', $product->weight);
    }

    public function testAttributes(): void
    {
        $product = $this->createProduct();

        self::assertSame('Test Brand', $product->brand);
        self::assertSame('Furniture > Chairs', $product->categoryPath);
        self::assertSame('Black', $product->color);
        self::assertSame('Large', $product->size);
        self::assertSame('', $product->taxClass);
    }

    public function testInventory(): void
    {
        $product = $this->createProduct();

        self::assertSame(42, $product->groupId);
        self::assertSame(100, $product->stock);
    }

    public function testProductIsImmutable(): void
    {
        $product = $this->createProduct();

        $this->expectException(Error::class);

        $product->salePrice = '100';
    }

    public function testImagesAreImmutable(): void
    {
        $product = $this->createProduct();

        $this->expectException(Error::class);

        $product->images[] = 'https://example.com/new.jpg';
    }
}
