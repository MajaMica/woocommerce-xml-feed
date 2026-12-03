<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZenCode\CommerceFeed\Product\StockMode;
use ZenCode\CommerceFeed\Product\StockPolicy;
use ZenCode\CommerceFeed\Product\StockResolver;

final class StockResolverTest extends TestCase
{
    #[DataProvider('stockCases')]
    public function testResolve(
        StockMode $mode,
        bool $managed,
        int|float|string|null $quantity,
        string $status,
        bool $backorders,
        int $expected
    ): void {
        $resolver = new StockResolver(
            new StockPolicy($mode)
        );

        self::assertSame(
            $expected,
            $resolver->resolve(
                $managed,
                $quantity,
                $status,
                $backorders
            )
        );
    }

    public static function stockCases(): array
    {
        $fixed = StockMode::Fixed;
        $inventory = StockMode::Inventory;
        $hybrid = StockMode::Hybrid;

        return [
            'fixed managed' => [
                $fixed, true, 25, 'instock', false, 100,
            ],
            'fixed unmanaged' => [
                $fixed, false, null, 'instock', false, 100,
            ],
            'fixed unavailable' => [
                $fixed, true, 0, 'outofstock', false, 100,
            ],
            'fixed negative' => [
                $fixed, true, -5, 'instock', false, 100,
            ],
            'inventory positive' => [
                $inventory, true, 25, 'instock', false, 25,
            ],
            'inventory zero' => [
                $inventory, true, 0, 'instock', false, 0,
            ],
            'inventory negative' => [
                $inventory, true, -5, 'instock', false, 0,
            ],
            'inventory unknown' => [
                $inventory, true, null, 'instock', false, 0,
            ],
            'inventory unmanaged' => [
                $inventory, false, null, 'instock', false, 0,
            ],
            'inventory unavailable' => [
                $inventory, true, 25, 'outofstock', false, 0,
            ],
            'inventory decimal' => [
                $inventory, true, '12.75', 'instock', false, 12,
            ],
            'inventory decimal below one' => [
                $inventory, true, '0.75', 'instock', false, 0,
            ],
            'inventory numeric string' => [
                $inventory, true, '35', 'instock', false, 35,
            ],
            'inventory float' => [
                $inventory, true, 12.5, 'instock', false, 12,
            ],
            'inventory backorder default' => [
                $inventory, true, -3, 'onbackorder', true, 0,
            ],
            'hybrid managed' => [
                $hybrid, true, 25, 'instock', false, 25,
            ],
            'hybrid unmanaged' => [
                $hybrid, false, null, 'instock', false, 100,
            ],
            'hybrid unmanaged unavailable' => [
                $hybrid, false, null, 'outofstock', false, 0,
            ],
            'hybrid managed zero' => [
                $hybrid, true, 0, 'instock', false, 0,
            ],
            'hybrid managed unknown' => [
                $hybrid, true, null, 'instock', false, 0,
            ],
            'hybrid negative' => [
                $hybrid, true, -10, 'instock', false, 0,
            ],
            'hybrid decimal' => [
                $hybrid, true, '19.99', 'instock', false, 19,
            ],
            'unknown status' => [
                $hybrid, false, null, 'unknown', false, 0,
            ],
        ];
    }

    public function testLegacyPolicy(): void
    {
        $resolver = new StockResolver(
            StockPolicy::legacy()
        );

        self::assertSame(
            100,
            $resolver->resolve(false, null, 'instock')
        );
    }

    public function testDefaultPolicy(): void
    {
        $resolver = new StockResolver();

        self::assertSame(
            100,
            $resolver->resolve(true, 5, 'instock')
        );
    }

    public function testCustomFixedQuantity(): void
    {
        $resolver = new StockResolver(
            new StockPolicy(
                mode: StockMode::Fixed,
                fixedQuantity: 250
            )
        );

        self::assertSame(
            250,
            $resolver->resolve(true, 5, 'instock')
        );
    }

    public function testCustomUnmanagedQuantity(): void
    {
        $resolver = new StockResolver(
            new StockPolicy(
                mode: StockMode::Hybrid,
                unmanagedQuantity: 50
            )
        );

        self::assertSame(
            50,
            $resolver->resolve(false, null, 'instock')
        );
    }

    public function testCustomBackorderQuantity(): void
    {
        $resolver = new StockResolver(
            new StockPolicy(
                mode: StockMode::Inventory,
                backorderQuantity: 10
            )
        );

        self::assertSame(
            10,
            $resolver->resolve(true, -5, 'onbackorder', true)
        );

        self::assertSame(
            10,
            $resolver->resolve(true, 0, 'instock', true)
        );

        self::assertSame(
            0,
            $resolver->resolve(true, -5, 'onbackorder', false)
        );

        self::assertSame(
            0,
            $resolver->resolve(true, -5, 'outofstock', true)
        );
    }

    public function testInvalidQuantity(): void
    {
        $resolver = new StockResolver(
            new StockPolicy(StockMode::Inventory)
        );

        $this->expectException(InvalidArgumentException::class);

        $resolver->resolve(true, 'invalid', 'instock');
    }

    public function testExactLargeInteger(): void
    {
        $resolver = new StockResolver(
            new StockPolicy(StockMode::Inventory)
        );

        self::assertSame(
            9007199254740993,
            $resolver->resolve(
                true,
                '9007199254740993',
                'instock'
            )
        );
    }

    public function testMaximumIntegerQuantity(): void
    {
        $resolver = new StockResolver(
            new StockPolicy(StockMode::Inventory)
        );

        self::assertSame(
            PHP_INT_MAX,
            $resolver->resolve(
                true,
                (string) PHP_INT_MAX,
                'instock'
            )
        );
    }

    public function testIntegerOverflow(): void
    {
        $resolver = new StockResolver(
            new StockPolicy(StockMode::Inventory)
        );

        $quantity = \Brick\Math\BigDecimal::of(
            PHP_INT_MAX
        )->plus('1');

        $this->expectException(
            \Brick\Math\Exception\IntegerOverflowException::class
        );

        $resolver->resolve(
            true,
            (string) $quantity,
            'instock'
        );
    }
}
