<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Scheduling;

use Closure;

final class ProductChangeListener
{
    public function __construct(
        private readonly Closure $onChange
    ) {
    }

    public function register(): void
    {
        foreach (
            [
                'woocommerce_new_product',
                'woocommerce_update_product',
                'woocommerce_delete_product',
                'woocommerce_trash_product',
                'woocommerce_new_product_variation',
                'woocommerce_update_product_variation',
                'woocommerce_delete_product_variation',
                'woocommerce_product_set_stock',
                'woocommerce_variation_set_stock',
                'woocommerce_product_set_stock_status',
                'woocommerce_variation_set_stock_status',
                'woocommerce_scheduled_sales'
            ] as $hook
        ) {
            add_action($hook, [$this, 'changed'], 20, 0);
        }

        add_action(
            'set_object_terms',
            [$this, 'termsChanged'],
            20,
            4
        );

        add_action(
            'transition_post_status',
            [$this, 'statusChanged'],
            20,
            3
        );
    }

    public function changed(): void
    {
        ($this->onChange)();
    }

    /** @param array<int, int> $termTaxonomyIds */
    public function termsChanged(
        int $objectId,
        mixed $terms,
        array $termTaxonomyIds,
        string $taxonomy
    ): void {
        if (get_post_type($objectId) !== 'product') {
            return;
        }

        if (
            $taxonomy === 'product_cat'
            || str_starts_with($taxonomy, 'pa_')
        ) {
            $this->changed();
        }
    }

    public function statusChanged(
        string $newStatus,
        string $oldStatus,
        \WP_Post $post
    ): void {
        if (
            $newStatus !== $oldStatus
            && in_array(
                $post->post_type,
                ['product', 'product_variation'],
                true
            )
        ) {
            $this->changed();
        }
    }
}
