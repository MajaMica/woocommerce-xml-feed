<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZenCode\CommerceFeed\Pricing\DecimalFormatter;

final class DecimalFormatterTest extends TestCase
{
    #[DataProvider('formatCases')]
    public function testFormatting(
        string $amount,
        string $expected
    ): void {
        self::assertSame(
            $expected,
            (new DecimalFormatter())->format($amount)
        );
    }

    public static function formatCases(): array
    {
        return [
            'zero' => ['0', '0,00'],
            'integer' => ['1000', '1.000,00'],
            'decimal' => ['1234.56', '1.234,56'],
            'rounding up' => ['1.005', '1,01'],
            'rounding down' => ['1.004', '1,00'],
            'negative' => ['-1234.56', '-1.234,56'],
            'large amount' => [
                '9007199254740993.01',
                '9.007.199.254.740.993,01'
            ],
            'trailing zeros' => ['100.0000', '100,00'],
            'rounding carry' => ['999.999', '1.000,00'],
        ];
    }
}
