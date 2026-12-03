<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZenCode\CommerceFeed\Product\DimensionParser;

final class ExtendedDimensionParserTest extends TestCase
{
    #[DataProvider('dimensionCases')]
    public function testExtendedParsing(
        string $input,
        array|false $expected
    ): void {
        self::assertSame(
            $expected,
            (new DimensionParser())->parse($input)
        );
    }

    public static function dimensionCases(): array
    {
        $decimal = [
            'width' => 45.5,
            'length' => 35.2,
            'height' => 60.0,
        ];

        $standard = [
            'width' => 45.0,
            'length' => 35.0,
            'height' => 60.0,
        ];

        return [
            'decimal point' => ['45.5x35.2x60', $decimal],
            'decimal comma' => ['45,5x35,2x60', $decimal],
            'unicode separator' => ['45 × 35 × 60', $standard],
            'mixed separators' => ['45 x 35 × 60', $standard],
            'decimal labels' => [
                'Š:90,5 cm D:18 cm V:35 cm',
                [
                    'width' => 90.5,
                    'length' => 18.0,
                    'height' => 35.0,
                ]
            ],
            'decimal with unit' => [
                'Dim:45.5x35.2x60cm',
                $decimal
            ],
            'negative width' => ['-45x35x60', false],
            'negative length' => ['45x-35x60', false],
            'negative height' => ['45x35x-60', false],
            'zero width' => ['0x35x60', false],
            'zero length' => ['45x0x60', false],
            'zero height' => ['45x35x0', false],
            'four dimensions' => ['45x35x60x20', false],
            'malformed decimal' => ['45..5x35x60', false],
            'incomplete decimal' => ['45.5x35.2', false],
            'invalid unicode' => ["\xFF", false],
            'decimal zero' => ['0.0x35x60', false],
            'negative labeled width' => [
                'Š:-90 cm D:18 cm V:35 cm',
                false
            ],
        ];
    }
}
