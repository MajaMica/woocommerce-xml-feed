<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZenCode\CommerceFeed\Product\AttributeResolver;

final class AttributeResolverTest extends TestCase
{
    #[DataProvider('attributeCases')]
    public function testResolve(
        array|false $brands,
        array $attributes,
        array $expected
    ): void {
        $resolver = new AttributeResolver(
            static fn (int $id, string $taxonomy) => $brands
        );

        self::assertSame(
            $expected,
            $resolver->resolve(
                42,
                static fn (string $name) => $attributes[$name] ?? ''
            )
        );
    }

    public static function attributeCases(): array
    {
        return [
            'all attributes' => [
                ['Zen Brand'],
                ['pa_color' => 'Black', 'pa_size' => 'Large'],
                ['brand' => 'Zen Brand', 'color' => 'Black', 'size' => 'Large'],
            ],
            'no attributes' => [
                [],
                [],
                ['brand' => '', 'color' => '', 'size' => ''],
            ],
            'missing brand taxonomy' => [
                false,
                ['pa_color' => 'Red'],
                ['brand' => '', 'color' => 'Red', 'size' => ''],
            ],
            'multiple brands' => [
                ['First Brand', 'Second Brand'],
                [],
                ['brand' => 'First Brand', 'color' => '', 'size' => ''],
            ],
            'multiple colors' => [
                ['Zen Brand'],
                ['pa_color' => 'Red, Blue'],
                ['brand' => 'Zen Brand', 'color' => 'Red, Blue', 'size' => ''],
            ],
            'multiple sizes' => [
                [],
                ['pa_size' => 'S, M, L'],
                ['brand' => '', 'color' => '', 'size' => 'S, M, L'],
            ],
            'unicode attributes' => [
                ['Živanović'],
                ['pa_color' => 'Crvena, Žuta', 'pa_size' => 'Široko'],
                ['brand' => 'Živanović', 'color' => 'Crvena, Žuta', 'size' => 'Široko'],
            ],
            'special characters preserved' => [
                ['Brand & Co'],
                ['pa_color' => 'Black & White'],
                ['brand' => 'Brand & Co', 'color' => 'Black & White', 'size' => ''],
            ],
        ];
    }

    public function testCustomAttributeMapping(): void
    {
        $resolver = new AttributeResolver(
            static fn (int $id, string $taxonomy): array =>
                $taxonomy === 'pa_manufacturer' ? ['Custom Brand'] : [],
            'pa_manufacturer',
            'pa_colour',
            'pa_dimensions'
        );

        $attributes = [
            'pa_colour' => 'Blue',
            'pa_dimensions' => 'XL',
        ];

        self::assertSame(
            [
                'brand' => 'Custom Brand',
                'color' => 'Blue',
                'size' => 'XL',
            ],
            $resolver->resolve(
                42,
                static fn (string $name) => $attributes[$name] ?? ''
            )
        );
    }

    public function testProductIdAndTaxonomyAreForwarded(): void
    {
        $calls = [];

        $resolver = new AttributeResolver(
            static function (
                int $id,
                string $taxonomy
            ) use (&$calls): array {
                $calls[] = [$id, $taxonomy];

                return [];
            }
        );

        $resolver->resolve(
            123,
            static fn (string $name): string => ''
        );

        self::assertSame(
            [[123, 'pa_brand']],
            $calls
        );
    }

    public function testIndependentProducts(): void
    {
        $resolver = new AttributeResolver(
            static fn (int $id, string $taxonomy): array =>
                $id === 1 ? ['First Brand'] : ['Second Brand']
        );

        $first = $resolver->resolve(
            1,
            static fn (string $name): string => ''
        );

        $second = $resolver->resolve(
            2,
            static fn (string $name): string => ''
        );

        self::assertSame('First Brand', $first['brand']);
        self::assertSame('Second Brand', $second['brand']);
    }
}
