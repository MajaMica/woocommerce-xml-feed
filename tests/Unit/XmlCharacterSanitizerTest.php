<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZenCode\CommerceFeed\Xml\XmlCharacterSanitizer;

final class XmlCharacterSanitizerTest extends TestCase
{
    #[DataProvider('validValues')]
    public function testPreservesValidCharacters(
        string $value
    ): void {
        self::assertSame(
            $value,
            (new XmlCharacterSanitizer())->sanitize($value)
        );
    }

    public static function validValues(): iterable
    {
        yield 'empty' => [''];
        yield 'ascii' => ['Product name'];
        yield 'serbian' => ['ČĆŽŠĐ čćžšđ'];
        yield 'german' => ['ÄÖÜ äöü ß'];
        yield 'cyrillic' => ['Производ'];
        yield 'arabic' => ['منتج'];
        yield 'chinese' => ['产品'];
        yield 'supplementary unicode' => ["\u{1F600}"];
        yield 'xml characters' => ['<>&"\''];
        yield 'entities' => ['&amp; &lt; &gt;'];
        yield 'tab' => ["A\tB"];
        yield 'line feed' => ["A\nB"];
        yield 'carriage return' => ["A\rB"];
        yield 'whitespace' => ['  Product  '];
        yield 'minimum supplementary' => ["\u{10000}"];
        yield 'maximum unicode' => ["\u{10FFFF}"];
        yield 'upper bmp boundary' => ["\u{FFFD}"];
        yield 'lower surrogate boundary' => ["\u{D7FF}"];
        yield 'upper surrogate boundary' => ["\u{E000}"];
    }

    #[DataProvider('invalidCharacters')]
    public function testRemovesForbiddenCharacters(
        string $value,
        string $expected
    ): void {
        self::assertSame(
            $expected,
            (new XmlCharacterSanitizer())->sanitize($value)
        );
    }

    public static function invalidCharacters(): iterable
    {
        yield 'null byte' => ["A\x00B", 'AB'];
        yield 'start of heading' => ["A\x01B", 'AB'];
        yield 'vertical tab' => ["A\x0BB", 'AB'];
        yield 'form feed' => ["A\x0CB", 'AB'];
        yield 'escape' => ["A\x1BB", 'AB'];
        yield 'unit separator' => ["A\x1FB", 'AB'];
        yield 'fffe' => ["A\u{FFFE}B", 'AB'];
        yield 'ffff' => ["A\u{FFFF}B", 'AB'];
        yield 'multiple' => [
            "\x00A\x01B\x0BC\x1F",
            'ABC',
        ];
        yield 'only invalid' => [
            "\x00\x01\x02",
            '',
        ];
        yield 'mixed unicode' => [
            "Čelik\x00 & drvo\u{FFFF}",
            'Čelik & drvo',
        ];
    }

    #[DataProvider('invalidUtf8Values')]
    public function testRejectsInvalidUtf8(
        string $value
    ): void {
        $this->expectException(
            InvalidArgumentException::class
        );

        (new XmlCharacterSanitizer())->sanitize($value);
    }

    public static function invalidUtf8Values(): iterable
    {
        yield 'invalid byte' => ["\xFF"];
        yield 'truncated sequence' => ["\xE2\x82"];
        yield 'invalid continuation' => ["\xC3\x28"];
        yield 'overlong encoding' => ["\xC0\xAF"];
        yield 'encoded surrogate' => ["\xED\xA0\x80"];
    }

    public function testSanitizationIsIdempotent(): void
    {
        $sanitizer = new XmlCharacterSanitizer();

        $value = "Čelik\x00 & drvo\u{FFFF}";

        $sanitized = $sanitizer->sanitize($value);

        self::assertSame(
            $sanitized,
            $sanitizer->sanitize($sanitized)
        );
    }
}
