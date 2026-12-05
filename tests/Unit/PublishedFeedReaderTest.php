<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use ZenCode\CommerceFeed\Xml\PublishedFeedReader;

final class PublishedFeedReaderTest extends TestCase
{
    private string $path;

    protected function setUp(): void
    {
        $this->path = tempnam(
            sys_get_temp_dir(),
            'feed-preview-'
        );
    }

    protected function tearDown(): void
    {
        if (is_file($this->path)) {
            unlink($this->path);
        }
    }

    private function write(string $xml): void
    {
        file_put_contents($this->path, $xml);
    }

    public function testReadsPublishedProduct(): void
    {
        $this->write(
            '<Products><Product>'
            . '<Name>Test Product</Name>'
            . '<SKU>TEST-001</SKU>'
            . '<ProdajnaCena>89.59</ProdajnaCena>'
            . '</Product></Products>'
        );

        self::assertSame(
            [
                [
                    'Name' => 'Test Product',
                    'SKU' => 'TEST-001',
                    'ProdajnaCena' => '89.59',
                ],
            ],
            (new PublishedFeedReader())->preview($this->path)
        );
    }

    public function testPreservesUnicodeAndEntities(): void
    {
        $this->write(
            '<Products><Product>'
            . '<Name>Čelik &amp; Drvo</Name>'
            . '<SKU>TEST-002</SKU>'
            . '<ProdajnaCena>100</ProdajnaCena>'
            . '</Product></Products>'
        );

        $products = (new PublishedFeedReader())->preview(
            $this->path
        );

        self::assertSame(
            'Čelik & Drvo',
            $products[0]['Name']
        );
    }

    public function testLimitsPreviewRows(): void
    {
        $xml = '<Products>';

        for ($i = 1; $i <= 100; $i++) {
            $xml .= '<Product>'
                . '<Name>Product ' . $i . '</Name>'
                . '<SKU>SKU-' . $i . '</SKU>'
                . '<ProdajnaCena>100</ProdajnaCena>'
                . '</Product>';
        }

        $this->write($xml . '</Products>');

        $reader = new PublishedFeedReader();

        self::assertCount(50, $reader->preview($this->path));

        $products = $reader->preview($this->path, 2);

        self::assertCount(2, $products);
        self::assertSame('SKU-1', $products[0]['SKU']);
        self::assertSame('SKU-2', $products[1]['SKU']);
    }

    public function testReadsEmptyCatalog(): void
    {
        $this->write('<Products/>');

        self::assertSame(
            [],
            (new PublishedFeedReader())->preview($this->path)
        );
    }

    public function testRejectsInvalidLimit(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new PublishedFeedReader())->preview(
            $this->path,
            0
        );
    }

    public function testRejectsMissingFile(): void
    {
        unlink($this->path);

        $this->expectException(RuntimeException::class);

        (new PublishedFeedReader())->preview($this->path);
    }

    public function testRejectsMalformedXml(): void
    {
        $this->write('<Products><Product>');

        $this->expectException(RuntimeException::class);

        (new PublishedFeedReader())->preview($this->path);
    }

    public function testRejectsDocumentType(): void
    {
        $this->write(
            '<!DOCTYPE Products [<!ENTITY test "value">]>'
            . '<Products/>'
        );

        $this->expectException(RuntimeException::class);

        (new PublishedFeedReader())->preview($this->path);
    }

    public function testRestoresLibxmlErrorMode(): void
    {
        $this->write('<Products/>');

        $previous = libxml_use_internal_errors(false);

        try {
            (new PublishedFeedReader())->preview($this->path);

            self::assertFalse(libxml_use_internal_errors());
        } finally {
            libxml_use_internal_errors($previous);
        }
    }
}
