<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Infrastructure\WooCommerce;

use WC_Product;
use WP_Term;
use ZenCode\CommerceFeed\Product\ProductSnapshot;

final class ProductSnapshotFactory
{
    public function __construct(
        private readonly string $colorAttribute = 'pa_color',
        private readonly string $sizeAttribute = 'pa_size',
        private readonly string $eanMetaKey = '_alg_ean'
    ) {
    }

    public function create(WC_Product $product): ProductSnapshot
    {
        $id = $product->get_id();

        $ean = get_post_meta(
            $id,
            $this->eanMetaKey,
            true
        );

        return new ProductSnapshot(
            id: $id,
            sku: $product->get_sku(),
            name: (string) get_post_field('post_title', $id),
            description: $product->get_description(),
            shortDescription: $product->get_short_description(),
            ean: is_string($ean) || is_int($ean)
                ? (string) $ean
                : '',
            featuredImageId: (int) $product->get_image_id(),
            galleryImageIds: $this->galleryImageIds($product),
            attributes: [
                $this->colorAttribute => $product->get_attribute(
                    $this->colorAttribute
                ),
                $this->sizeAttribute => $product->get_attribute(
                    $this->sizeAttribute
                ),
            ],
            categories: $this->categories($id),
            regularPrice: (string) $product->get_regular_price(),
            salePrice: (string) $product->get_sale_price(),
            taxClass: $product->get_tax_class(),
            width: (string) $product->get_width(),
            length: (string) $product->get_length(),
            height: (string) $product->get_height(),
            weight: (string) $product->get_weight(),
            manageStock: $product->managing_stock(),
            stockQuantity: $product->get_stock_quantity(),
            stockStatus: $product->get_stock_status(),
            backordersAllowed: $product->backorders_allowed()
        );
    }

    /** @return list<int> */
    private function galleryImageIds(WC_Product $product): array
    {
        $ids = [];

        foreach ($product->get_gallery_image_ids() as $id) {
            if (is_int($id) || (is_string($id) && ctype_digit($id))) {
                $ids[] = (int) $id;
            }
        }

        return $ids;
    }

    /** @return list<array{id: int, name: string, parent: int}> */
    private function categories(int $productId): array
    {
        $terms = wp_get_post_terms(
            $productId,
            'product_cat',
            [
                'orderby' => 'name',
                'order' => 'ASC',
            ]
        );

        if (is_wp_error($terms)) {
            return [];
        }

        return array_values(array_map(
            static fn (WP_Term $term): array => [
                'id' => (int) $term->term_id,
                'name' => $term->name,
                'parent' => (int) $term->parent,
            ],
            $terms
        ));
    }
}
