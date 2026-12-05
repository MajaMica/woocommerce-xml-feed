<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZenCode\CommerceFeed\Xml\FeedValidator;
use ZenCode\CommerceFeed\Xml\FeedValidationException;

final class FeedValidatorTest extends TestCase
{
    private string $path;

    private const PRODUCT = '<Product>'
        . '<EAN>0123456789012</EAN>'
        . '<SKU>ZEN-001</SKU>'
        . '<Name>Modern Sofa</Name>'
        . '<Description>Wood &amp; metal</Description>'
        . '<Images></Images>'
        . '<Brand>Zen Brand</Brand>'
        . '<BackendCategory>Furniture</BackendCategory>'
        . '<NabavnaCena></NabavnaCena>'
        . '<ProdajnaCena>896</ProdajnaCena>'
        . '<TaxClass></TaxClass>'
        . '<Width>90</Width>'
        . '<Length>80</Length>'
        . '<Height>70</Height>'
        . '<Weight>12.5</Weight>'
        . '<Color>Black</Color>'
        . '<Size>Large</Size>'
        . '<GroupID>42</GroupID>'
        . '<Lager>100</Lager>'
        . '</Product>';

    protected function setUp(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'zen-validator-');

        self::assertNotFalse($path);

        $this->path = $path;
    }

    protected function tearDown(): void
    {
        if (isset($this->path) && is_file($this->path)) {
            unlink($this->path);
        }
    }

    private function validate(string $xml): int
    {
        file_put_contents($this->path, $xml);

        return (new FeedValidator())->validate($this->path);
    }

    private static function wrap(string $content): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?>'
            . '<Products>'
            . $content
            . '</Products>';
    }

    #[DataProvider('validFeeds')]
    public function testAcceptsValidFeed(
        string $xml,
        int $expected
    ): void {
        self::assertSame($expected, $this->validate($xml));
    }

    public static function validFeeds(): iterable
    {
        yield 'empty root' => [
            '<Products/>', 0,
        ];

        yield 'explicit empty root' => [
            self::wrap(''), 0,
        ];

        yield 'one product' => [
            self::wrap(self::PRODUCT), 1,
        ];

        yield 'multiple products' => [
            self::wrap(str_repeat(self::PRODUCT, 10)), 10,
        ];

        yield 'self-closing field' => [
            self::wrap(str_replace(
                '<Images></Images>',
                '<Images/>',
                self::PRODUCT
            )), 1,
        ];

        yield 'unicode' => [
            self::wrap(str_replace(
                'Modern Sofa',
                'Čelični stolovi 产品',
                self::PRODUCT
            )), 1,
        ];

        yield 'cdata' => [
            self::wrap(str_replace(
                'Modern Sofa',
                '<![CDATA[Wood & Metal]]>',
                self::PRODUCT
            )), 1,
        ];

        yield 'formatted document' => [
            self::wrap(str_replace(
                '><',
                ">\n  <",
                self::PRODUCT
            )), 1,
        ];

        yield 'escaped markup' => [
            self::wrap(str_replace(
                'Modern Sofa',
                '&lt;Premium&gt;',
                self::PRODUCT
            )), 1,
        ];
    }

    #[DataProvider('invalidFeeds')]
    public function testRejectsInvalidFeed(string $xml): void
    {
        $this->expectException(FeedValidationException::class);

        $this->validate($xml);
    }

    public static function invalidFeeds(): iterable
    {
        yield 'empty file' => [''];

        yield 'plain text' => ['not xml'];

        yield 'incorrect root' => ['<Catalog/>'];

        yield 'incorrect child' => [
            self::wrap('<Item/>'),
        ];

        yield 'empty product' => [
            self::wrap('<Product/>'),
        ];

        yield 'missing field' => [
            self::wrap(str_replace(
                '<SKU>ZEN-001</SKU>',
                '',
                self::PRODUCT
            )),
        ];

        yield 'duplicate field' => [
            self::wrap(str_replace(
                '<SKU>ZEN-001</SKU>',
                '<SKU>ZEN-001</SKU><SKU>ZEN-002</SKU>',
                self::PRODUCT
            )),
        ];

        yield 'incorrect field order' => [
            self::wrap(str_replace(
                '<EAN>0123456789012</EAN><SKU>ZEN-001</SKU>',
                '<SKU>ZEN-001</SKU><EAN>0123456789012</EAN>',
                self::PRODUCT
            )),
        ];

        yield 'unexpected field' => [
            self::wrap(str_replace(
                '</Product>',
                '<Unknown>value</Unknown></Product>',
                self::PRODUCT
            )),
        ];

        yield 'nested element' => [
            self::wrap(str_replace(
                'Modern Sofa',
                '<Nested>value</Nested>',
                self::PRODUCT
            )),
        ];

        yield 'root attribute' => [
            '<Products version="2"/>',
        ];

        yield 'product attribute' => [
            self::wrap(str_replace(
                '<Product>',
                '<Product id="42">',
                self::PRODUCT
            )),
        ];

        yield 'field attribute' => [
            self::wrap(str_replace(
                '<SKU>',
                '<SKU id="42">',
                self::PRODUCT
            )),
        ];

        yield 'namespace' => [
            '<Products xmlns="urn:feed"/>',
        ];

        yield 'truncated document' => [
            '<Products>' . self::PRODUCT,
        ];

        yield 'truncated product' => [
            '<Products><Product><EAN>123',
        ];

        yield 'unescaped ampersand' => [
            self::wrap(str_replace(
                'Wood &amp; metal',
                'Wood & metal',
                self::PRODUCT
            )),
        ];

        yield 'unexpected root text' => [
            self::wrap('unexpected'),
        ];

        yield 'unexpected product text' => [
            self::wrap(str_replace(
                '<Product>',
                '<Product>unexpected',
                self::PRODUCT
            )),
        ];

        yield 'multiple roots' => [
            '<Products/><Products/>',
        ];

        yield 'trailing content' => [
            '<Products/>unexpected',
        ];

        yield 'doctype' => [
            '<!DOCTYPE Products><Products/>',
        ];

        yield 'internal entity' => [
            '<!DOCTYPE Products [<!ENTITY value "test">]>'
            . '<Products>&value;</Products>',
        ];

        yield 'external entity' => [
            '<!DOCTYPE Products ['
            . '<!ENTITY external SYSTEM "file:///nonexistent-feed-fixture">'
            . ']><Products>&external;</Products>',
        ];

        yield 'processing instruction' => [
            '<?custom value?><Products/>',
        ];

        yield 'comment' => [
            '<Products><!-- comment --></Products>',
        ];

        yield 'cdata outside field' => [
            '<Products><![CDATA[ ]]></Products>',
        ];

        yield 'invalid utf8' => [
            "<Products>\xFF</Products>",
        ];
    }

    public function testRejectsMissingFile(): void
    {
        unlink($this->path);

        $this->expectException(FeedValidationException::class);

        (new FeedValidator())->validate($this->path);
    }

    #[DataProvider('errorModes')]
    public function testRestoresLibxmlErrorMode(bool $mode): void
    {
        $previous = libxml_use_internal_errors($mode);

        try {
            try {
                $this->validate('<Products>');
                self::fail('Expected validation failure.');
            } catch (FeedValidationException) {
                self::assertSame(
                    $mode,
                    libxml_use_internal_errors()
                );
            }
        } finally {
            libxml_use_internal_errors($previous);
        }
    }

    public static function errorModes(): iterable
    {
        yield 'disabled' => [false];
        yield 'enabled' => [true];
    }

    public function testCanValidateAfterFailure(): void
    {
        try {
            $this->validate('<Products>');
            self::fail('Expected validation failure.');
        } catch (FeedValidationException) {
            self::assertSame(
                1,
                $this->validate(self::wrap(self::PRODUCT))
            );
        }
    }
}
