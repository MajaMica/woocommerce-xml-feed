<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Infrastructure\WooCommerce;

use WP_Term;
use ZenCode\CommerceFeed\Pricing\PricingEngine;
use ZenCode\CommerceFeed\Pricing\PricingPolicy;
use ZenCode\CommerceFeed\Product\AttributeResolver;
use ZenCode\CommerceFeed\Product\CategoryMode;
use ZenCode\CommerceFeed\Product\CategoryResolver;
use ZenCode\CommerceFeed\Product\DimensionResolver;
use ZenCode\CommerceFeed\Product\ImageResolver;
use ZenCode\CommerceFeed\Product\ProductMapper;
use ZenCode\CommerceFeed\Product\StockPolicy;
use ZenCode\CommerceFeed\Product\StockResolver;

final class ProductMapperFactory
{
    public function create(
        ?PricingPolicy $pricingPolicy = null,
        ?StockPolicy $stockPolicy = null,
        CategoryMode $categoryMode = CategoryMode::Legacy,
        string $brandAttribute = 'pa_brand',
        string $colorAttribute = 'pa_color',
        string $sizeAttribute = 'pa_size'
    ): ProductMapper {
        return new ProductMapper(
            pricingEngine: new PricingEngine(
                $pricingPolicy ?? PricingPolicy::legacy()
            ),
            imageResolver: new ImageResolver(
                static function (int $id): string|false {
                    $image = wp_get_attachment_image_src(
                        $id,
                        'full'
                    );

                    return $image ? $image[0] : false;
                }
            ),
            attributeResolver: new AttributeResolver(
                static function (
                    int $id,
                    string $taxonomy
                ): array {
                    $terms = wp_get_post_terms(
                        $id,
                        $taxonomy,
                        ['fields' => 'names']
                    );

                    return is_wp_error($terms)
                        ? []
                        : $terms;
                },
                $brandAttribute,
                $colorAttribute,
                $sizeAttribute
            ),
            categoryResolver: new CategoryResolver(
                /** @return array{id: int, name: string, parent: int}|null */
                static function (int $id): ?array {
                    $term = get_term($id, 'product_cat');

                    if (!$term instanceof WP_Term) {
                        return null;
                    }

                    return [
                        'id' => (int) $term->term_id,
                        'name' => $term->name,
                        'parent' => (int) $term->parent,
                    ];
                },
                $categoryMode
            ),
            dimensionResolver: new DimensionResolver(),
            stockResolver: new StockResolver(
                $stockPolicy ?? StockPolicy::legacy()
            )
        );
    }
}
