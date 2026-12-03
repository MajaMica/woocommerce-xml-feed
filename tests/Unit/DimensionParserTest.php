<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZenCode\CommerceFeed\Product\DimensionParser;

final class DimensionParserTest extends TestCase
{
    #[DataProvider('dimensionCases')]
    public function testParsing(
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
        $standard = [
            'width' => 45.0,
            'length' => 35.0,
            'height' => 60.0,
        ];

        return [
            'compact' => ['45x35x60', $standard],
            'spaced' => ['45 x 35 x 60', $standard],
            'uppercase' => ['45 X 35 X 60', $standard],
            'prefix and unit' => ['Dim:45x35x60cm', $standard],
            'surrounding text' => [
                'Product dimensions: 45x35x60 cm',
                $standard
            ],
            'labeled dimensions' => [
                'Š:90 cm D:18 cm V:35 cm',
                [
                    'width' => 90.0,
                    'length' => 18.0,
                    'height' => 35.0,
                ]
            ],
            'lowercase labels' => [
                'š:90 cm d:18 cm v:35 cm',
                [
                    'width' => 90.0,
                    'length' => 18.0,
                    'height' => 35.0,
                ]
            ],
            'leading whitespace' => ['  45x35x60  ', $standard],
            'empty' => ['', false],
            'incomplete' => ['45x35', false],
            'invalid text' => ['No dimensions available', false],
            'single dimension' => ['45 cm', false],
            'whitespace only' => [" \n\t ", false],
        ];
    }
}
