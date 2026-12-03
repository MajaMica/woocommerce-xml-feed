<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZenCode\CommerceFeed\Pricing\PricingEngine;
use ZenCode\CommerceFeed\Pricing\PricingPolicy;

final class DecimalPricingTest extends TestCase
{
    #[DataProvider('decimalCases')]
    public function testExactCalculation(
        string $regular,
        string $sale,
        ?string $override,
        string $multiplier,
        string $expected
    ): void {
        $engine = new PricingEngine(
            new PricingPolicy($multiplier)
        );

        self::assertSame(
            $expected,
            $engine->calculate($regular, $sale, $override)
        );
    }

    public static function decimalCases(): array
    {
        return [
            'empty prices' => ['', '', null, '1', '0'],
            'empty sale' => ['100', '', null, '1', '100'],
            'empty override' => ['100', '80', '', '1', '80'],
            'half up boundary' => ['10', '1.005', null, '1', '1.01'],
            'below rounding boundary' => ['10', '1.0049', null, '1', '1'],
            'small decimal' => ['1', '0.10', null, '1.12', '0.11'],
            'large regular price' => [
                '9007199254740993.01', '', null,
                '1', '9007199254740993.01'
            ],
            'large sale price' => [
                '9999999999999999', '9007199254740993.01',
                null, '1', '9007199254740993.01'
            ],
            'large override' => [
                '100', '80', '9007199254740993.01',
                '1.12', '9007199254740993.01'
            ],
            'precise multiplier' => [
                '1000000', '1000000', null,
                '1.00000001', '1000000.01'
            ],
            'regular precision' => [
                '100.123456789', '', null,
                '1', '100.123456789'
            ],
            'override precision' => [
                '100', '80', '75.123456789',
                '1.12', '75.123456789'
            ],
        ];
    }
}
