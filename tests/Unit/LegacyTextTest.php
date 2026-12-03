<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/Fixtures/legacy-bootstrap.php';

final class LegacyTextTest extends TestCase
{
    #[DataProvider('normalizationCases')]
    public function testTextNormalization(
        ?string $input,
        string $expected
    ): void {
        self::assertSame($expected, \woo_xml_clean_raw($input));
    }

    public static function normalizationCases(): array
    {
        return [
            'null value' => [null, ''],
            'empty string' => ['', ''],
            'plain text' => ['Product name', 'Product name'],
            'html tags' => ['<p>Product</p>', 'Product'],
            'html entities' => ['A &amp; B', 'A & B'],
            'whitespace' => ["  A \n\t B  ", 'A B'],
            'non breaking space' => ['A&nbsp;B', 'A B'],
            'unicode' => ['Širina Čaša Đorđe', 'Širina Čaša Đorđe'],
            'script removal' => [
                '<script>alert(1)</script>Product',
                'Product'
            ],
            'style removal' => [
                '<style>body{color:red}</style>Product',
                'Product'
            ],
        ];
    }

    #[DataProvider('escapingCases')]
    public function testXmlEscaping(
        ?string $input,
        string $expected
    ): void {
        self::assertSame($expected, \woo_xml_escape($input));
    }

    public static function escapingCases(): array
    {
        return [
            'null value' => [null, ''],
            'empty string' => ['', ''],
            'ampersand' => ['A & B', 'A &amp; B'],
            'double quotes' => ['"Product"', '&quot;Product&quot;'],
            'apostrophe' => ["Product's", "Product's"],
            'encoded brackets' => [
                '&lt;Product&gt;',
                '&lt;Product&gt;'
            ],
            'encoded ampersand' => ['A &amp; B', 'A &amp; B'],
            'unicode' => ['Širina 90 cm', 'Širina 90 cm'],
        ];
    }
}
