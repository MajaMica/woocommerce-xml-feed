<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Product;

use ZenCode\CommerceFeed\Pricing\PricingEngine;
use ZenCode\CommerceFeed\Support\TextNormalizer;

final class ProductMapper
{
    public function __construct(
        private readonly PricingEngine $pricingEngine,
        private readonly ImageResolver $imageResolver,
        private readonly AttributeResolver $attributeResolver,
        private readonly CategoryResolver $categoryResolver,
        private readonly DimensionResolver $dimensionResolver,
        private readonly StockResolver $stockResolver,
        private readonly TextNormalizer $textNormalizer = new TextNormalizer()
    ) {
    }

    public function map(
        ProductSnapshot $product,
        ?string $overridePrice = null
    ): ?ProductData {
        if ($product->sku === '' || $product->sku === '0') {
            return null;
        }

        $attributes = $this->attributeResolver->resolve(
            $product->id,
            static fn (string $name): string =>
                (string) ($product->attributes[$name] ?? '')
        );

        $dimensions = $this->dimensionResolver->resolve(
            $product->width,
            $product->length,
            $product->height,
            $product->weight,
            $product->shortDescription
        );

        $images = $this->imageResolver->resolve(
            $product->featuredImageId,
            $product->galleryImageIds
        );

        $categoryPath = $this->categoryResolver->resolve(
            $product->categories
        );

        $price = $this->pricingEngine->calculate(
            $product->regularPrice,
            $product->salePrice,
            $overridePrice
        );

        $stock = $this->stockResolver->resolve(
            $product->manageStock,
            $product->stockQuantity,
            $product->stockStatus,
            $product->backordersAllowed
        );

        return new ProductData(
            id: $product->id,
            ean: $this->textNormalizer->normalize($product->ean),
            sku: $this->textNormalizer->normalize($product->sku),
            name: $this->textNormalizer->normalize($product->name),
            description: $this->textNormalizer->normalize(
                $product->description
            ),
            images: $images,
            brand: $this->textNormalizer->normalize(
                $attributes['brand']
            ),
            categoryPath: $this->textNormalizer->normalize(
                $categoryPath
            ),
            purchasePrice: '',
            salePrice: $price,
            taxClass: $this->textNormalizer->normalize(
                $product->taxClass
            ),
            width: $dimensions['width'],
            length: $dimensions['length'],
            height: $dimensions['height'],
            weight: $dimensions['weight'],
            color: $this->textNormalizer->normalize(
                $attributes['color']
            ),
            size: $this->textNormalizer->normalize(
                $attributes['size']
            ),
            groupId: $product->id,
            stock: $stock
        );
    }
}
