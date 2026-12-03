<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZenCode\CommerceFeed\Product\StockMode;
use ZenCode\CommerceFeed\Product\StockPolicy;

final class StockPolicyTest extends TestCase
{
    public function testDefaults(): void
    {
        $policy = new StockPolicy();

        self::assertSame(StockMode::Fixed, $policy->mode);
        self::assertSame(100, $policy->fixedQuantity);
        self::assertSame(100, $policy->unmanagedQuantity);
        self::assertSame(0, $policy->backorderQuantity);
    }

    public function testZeroQuantitiesAllowed(): void
    {
        $policy = new StockPolicy(
            StockMode::Hybrid,
            0,
            0,
            0
        );

        self::assertSame(0, $policy->fixedQuantity);
        self::assertSame(0, $policy->unmanagedQuantity);
        self::assertSame(0, $policy->backorderQuantity);
    }

    #[DataProvider('invalidQuantities')]
    public function testRejectsNegativeQuantities(
        int $fixed,
        int $unmanaged,
        int $backorder
    ): void {
        $this->expectException(InvalidArgumentException::class);

        new StockPolicy(
            StockMode::Hybrid,
            $fixed,
            $unmanaged,
            $backorder
        );
    }

    public static function invalidQuantities(): array
    {
        return [
            'negative fixed' => [-1, 100, 0],
            'negative unmanaged' => [100, -1, 0],
            'negative backorder' => [100, 100, -1],
        ];
    }
}
