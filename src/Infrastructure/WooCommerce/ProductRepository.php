<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Infrastructure\WooCommerce;

use Generator;
use InvalidArgumentException;
use WC_Product;

final class ProductRepository
{
    public function __construct(
        private readonly int $batchSize = 100
    ) {
        if ($this->batchSize < 1) {
            throw new InvalidArgumentException(
                'Batch size must be greater than zero.'
            );
        }
    }

    public function products(): Generator
    {
        $page = 1;

        do {
            $ids = wc_get_products([
                'status' => 'publish',
                'limit' => $this->batchSize,
                'page' => $page,
                'orderby' => 'ID',
                'order' => 'ASC',
                'return' => 'ids',
                'paginate' => false,
            ]);

            foreach ($ids as $id) {
                $product = wc_get_product($id);

                if (!$product instanceof WC_Product) {
                    continue;
                }

                if (!$product->get_sku()) {
                    continue;
                }

                yield $product;
            }

            $page++;
        } while (count($ids) === $this->batchSize);
    }
}
