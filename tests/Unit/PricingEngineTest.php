<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZenCode\CommerceFeed\Pricing\PricingEngine;
use ZenCode\CommerceFeed\Pricing\PricingPolicy;

final class PricingEngineTest extends TestCase
{
    #[DataProvider('pricingCases')]
    public function testPriceCalculation(
        float $regularPrice,
        float $salePrice,
        ?float $overridePrice,
        float $expected
    ): void {
        self::assertSame(
            $expected,
            (new PricingEngine(PricingPolicy::legacy()))->calculate(
                $regularPrice,
                $salePrice,
                $overridePrice
            )
        );
    }

    public static function pricingCases(): array
    {
        return [
            'regular price' => [1000.0, 0.0, null, 1000.0],
            'sale price' => [1000.0, 800.0, null, 896.0],
            'csv override' => [1000.0, 800.0, 750.0, 750.0],
            'override without sale' => [1000.0, 0.0, 750.0, 750.0],
            'zero override' => [1000.0, 800.0, 0.0, 896.0],
            'negative override' => [1000.0, 800.0, -50.0, 896.0],
            'negative sale' => [1000.0, -100.0, null, 1000.0],
            'decimal sale' => [100.0, 79.99, null, 89.59],
            'rounding down' => [100.0, 10.01, null, 11.21],
            'rounding up' => [100.0, 10.05, null, 11.26],
            'regular decimal' => [199.99, 0.0, null, 199.99],
            'override decimal' => [1000.0, 800.0, 749.99, 749.99],
            'zero regular' => [0.0, 0.0, null, 0.0],
            'sale above regular' => [100.0, 120.0, null, 134.4],
            'large price' => [1000000.0, 500000.0, null, 560000.0],
            'override precision' => [100.0, 80.0, 75.123, 75.123],
            'regular precision' => [100.123, 0.0, null, 100.123],
            'negative regular' => [-100.0, 0.0, null, -100.0],
        ];
    }
}
