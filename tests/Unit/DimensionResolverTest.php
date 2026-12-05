<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZenCode\CommerceFeed\Product\DimensionResolver;

final class DimensionResolverTest extends TestCase
{
    #[DataProvider('dimensionCases')]
    public function testResolve(
        string $width,
        string $length,
        string $height,
        string $weight,
        string $description,
        array $expected
    ): void {
        $resolver = new DimensionResolver();

        self::assertSame(
            $expected,
            $resolver->resolve(
                $width,
                $length,
                $height,
                $weight,
                $description
            )
        );
    }

    public static function dimensionCases(): array
    {
        return [
            'native dimensions' => [
                '45', '35', '60', '12.5', '',
                [
                    'width' => '45',
                    'length' => '35',
                    'height' => '60',
                    'weight' => '12.5',
                ],
            ],
            'native dimensions take precedence' => [
                '45', '35', '60', '12.5', '90x80x70',
                [
                    'width' => '45',
                    'length' => '35',
                    'height' => '60',
                    'weight' => '12.5',
                ],
            ],
            'partial width' => [
                '45', '', '', '', '90x80x70',
                [
                    'width' => '45',
                    'length' => '',
                    'height' => '',
                    'weight' => '',
                ],
            ],
            'partial length' => [
                '', '35', '', '', '90x80x70',
                [
                    'width' => '',
                    'length' => '35',
                    'height' => '',
                    'weight' => '',
                ],
            ],
            'partial height' => [
                '', '', '60', '', '90x80x70',
                [
                    'width' => '',
                    'length' => '',
                    'height' => '60',
                    'weight' => '',
                ],
            ],
            'fallback dimensions' => [
                '', '', '', '10', '45x35x60cm',
                [
                    'width' => '45',
                    'length' => '35',
                    'height' => '60',
                    'weight' => '10',
                ],
            ],
            'decimal fallback' => [
                '', '', '', '2.75', '45.5 x 35.2 x 60.8',
                [
                    'width' => '45.5',
                    'length' => '35.2',
                    'height' => '60.8',
                    'weight' => '2.75',
                ],
            ],
            'decimal comma fallback' => [
                '', '', '', '', '45,5 x 35,2 x 60,8',
                [
                    'width' => '45.5',
                    'length' => '35.2',
                    'height' => '60.8',
                    'weight' => '',
                ],
            ],
            'localized dimensions' => [
                '', '', '', '8', 'Š:90 cm D:18 cm V:35 cm',
                [
                    'width' => '90',
                    'length' => '18',
                    'height' => '35',
                    'weight' => '8',
                ],
            ],
            'empty dimensions' => [
                '', '', '', '', '',
                [
                    'width' => '',
                    'length' => '',
                    'height' => '',
                    'weight' => '',
                ],
            ],
            'invalid description' => [
                '', '', '', '5', 'Product without dimensions',
                [
                    'width' => '',
                    'length' => '',
                    'height' => '',
                    'weight' => '5',
                ],
            ],
            'negative fallback rejected' => [
                '', '', '', '', '-45x35x60',
                [
                    'width' => '',
                    'length' => '',
                    'height' => '',
                    'weight' => '',
                ],
            ],
            'zero fallback rejected' => [
                '', '', '', '', '0x35x60',
                [
                    'width' => '',
                    'length' => '',
                    'height' => '',
                    'weight' => '',
                ],
            ],
            'legacy zero dimensions' => [
                '0', '0', '0', '3', '45x35x60',
                [
                    'width' => '45',
                    'length' => '35',
                    'height' => '60',
                    'weight' => '3',
                ],
            ],
            'native decimal precision preserved' => [
                '45.123456789', '35.0001', '60.00001',
                '12.123456789', '',
                [
                    'width' => '45.123456789',
                    'length' => '35.0001',
                    'height' => '60.00001',
                    'weight' => '12.123456789',
                ],
            ],
            'weight without dimensions' => [
                '', '', '', '15.75', '',
                [
                    'width' => '',
                    'length' => '',
                    'height' => '',
                    'weight' => '15.75',
                ],
            ],
        ];
    }

    public function testIndependentProducts(): void
    {
        $resolver = new DimensionResolver();

        $first = $resolver->resolve(
            '',
            '',
            '',
            '5',
            '45x35x60'
        );

        $second = $resolver->resolve(
            '',
            '',
            '',
            '',
            ''
        );

        self::assertSame('45', $first['width']);
        self::assertSame('', $second['width']);
        self::assertSame('', $second['weight']);
    }
}
