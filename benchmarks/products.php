<?php

declare(strict_types=1);

use ZenCode\CommerceFeed\Product\ProductData;

/** @return Generator<int, ProductData> */
function products(int $count): Generator
{
    for ($id = 1; $id <= $count; $id++) {
        yield new ProductData(
            id: $id,
            ean: str_pad((string) $id, 13, '0', STR_PAD_LEFT),
            sku: 'BENCH-' . $id,
            name: 'Benchmark Product ' . $id,
            description: str_repeat('Synthetic product description. ', 10),
            images: [
                'https://example.com/images/' . $id . '.jpg',
                'https://example.com/images/' . $id . '-2.jpg',
            ],
            brand: 'Benchmark Brand',
            categoryPath: 'Home > Furniture > Products',
            purchasePrice: '',
            salePrice: '199.99',
            taxClass: '',
            width: '45',
            length: '60',
            height: '90',
            weight: '12.5',
            color: 'Black',
            size: 'Medium',
            groupId: $id,
            stock: 25
        );
    }
}
