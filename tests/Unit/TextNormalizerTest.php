<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZenCode\CommerceFeed\Support\TextNormalizer;

final class TextNormalizerTest extends TestCase
{
    #[DataProvider('normalizationCases')]
    public function testNormalization(
        ?string $input,
        string $expected
    ): void {
        $normalizer = new TextNormalizer();

        self::assertSame(
            $expected,
            $normalizer->normalize($input)
        );
    }

    public static function normalizationCases(): array
    {
        return [
            'null' => [null, ''],
            'empty' => ['', ''],
            'plain text' => ['Product name', 'Product name'],
            'html' => ['<p>Product</p>', 'Product'],
            'entities' => ['A &amp; B', 'A & B'],
            'whitespace' => ["  A \n\t B  ", 'A B'],
            'non breaking space' => ['A&nbsp;B', 'A B'],
            'unicode' => ['Širina Čaša Đorđe', 'Širina Čaša Đorđe'],
            'script' => [
                '<script>alert(1)</script>Product',
                'Product'
            ],
            'style' => [
                '<style>body{color:red}</style>Product',
                'Product'
            ],
            'nested html' => [
                '<div><strong>Product</strong></div>',
                'Product'
            ],
            'numeric entity' => ['A&#160;B', 'A B'],
            'encoded brackets' => [
                '&lt;Product&gt;',
                '<Product>'
            ],
            'whitespace only' => [" \n\t ", ''],
            'multiple entities' => [
                'A &amp; B &quot;C&quot;',
                'A & B "C"'
            ],
        ];
    }
}
