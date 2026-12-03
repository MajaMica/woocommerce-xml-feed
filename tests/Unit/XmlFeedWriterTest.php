<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Tests\Unit;

use DOMDocument;
use DOMElement;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use ZenCode\CommerceFeed\Product\ProductData;
use ZenCode\CommerceFeed\Xml\XmlFeedWriter;

final class XmlFeedWriterTest extends TestCase
{
    private function product(
        string $sku = 'ZEN-001',
        string $name = 'Modern Sofa',
        string $description = 'Comfortable seating',
        array $images = []
    ): ProductData {
        return new ProductData(
            id: 42,
            ean: '0123456789012',
            sku: $sku,
            name: $name,
            description: $description,
            images: $images,
            brand: 'Zen Brand',
            categoryPath: 'Furniture > Sofas',
            purchasePrice: '',
            salePrice: '896',
            taxClass: 'standard',
            width: '90',
            length: '80',
            height: '70',
            weight: '12.5',
            color: 'Black',
            size: 'Large',
            groupId: 42,
            stock: 100
        );
    }

    private function parse(string $xml): DOMDocument
    {
        $document = new DOMDocument();

        self::assertTrue(
            $document->loadXML($xml, LIBXML_NONET)
        );

        return $document;
    }

    private function field(
        DOMDocument $document,
        string $name
    ): string {
        $element = $document
            ->getElementsByTagName($name)
            ->item(0);

        self::assertInstanceOf(
            DOMElement::class,
            $element
        );

        return $element->textContent;
    }

    public function testEmptyFeed(): void
    {
        $document = $this->parse(
            (new XmlFeedWriter())->toString([])
        );

        self::assertSame(
            'Products',
            $document->documentElement->tagName
        );

        self::assertSame(
            0,
            $document->getElementsByTagName('Product')->length
        );
    }

    public function testXmlDeclaration(): void
    {
        $document = $this->parse(
            (new XmlFeedWriter())->toString([])
        );

        self::assertSame('1.0', $document->xmlVersion);
        self::assertSame('UTF-8', $document->encoding);
    }

    public function testCompleteProductSchema(): void
    {
        $document = $this->parse(
            (new XmlFeedWriter())->toString([
                $this->product(),
            ])
        );

        $expected = [
            'EAN' => '0123456789012',
            'SKU' => 'ZEN-001',
            'Name' => 'Modern Sofa',
            'Description' => 'Comfortable seating',
            'Images' => '',
            'Brand' => 'Zen Brand',
            'BackendCategory' => 'Furniture > Sofas',
            'NabavnaCena' => '',
            'ProdajnaCena' => '896',
            'TaxClass' => 'standard',
            'Width' => '90',
            'Length' => '80',
            'Height' => '70',
            'Weight' => '12.5',
            'Color' => 'Black',
            'Size' => 'Large',
            'GroupID' => '42',
            'Lager' => '100',
        ];

        $product = $document
            ->getElementsByTagName('Product')
            ->item(0);

        $actual = [];

        foreach ($product->childNodes as $node) {
            if ($node instanceof DOMElement) {
                $actual[$node->tagName] = $node->textContent;
            }
        }

        self::assertSame($expected, $actual);
    }

    public function testSpecialCharacters(): void
    {
        $value = 'Wood & Metal <Premium> "Edition"';

        $document = $this->parse(
            (new XmlFeedWriter())->toString([
                $this->product(name: $value),
            ])
        );

        self::assertSame(
            $value,
            $this->field($document, 'Name')
        );
    }

    public function testPreservesUnicode(): void
    {
        $value = 'Čelični stolovi ÄÖÜ 产品';

        $document = $this->parse(
            (new XmlFeedWriter())->toString([
                $this->product(name: $value),
            ])
        );

        self::assertSame(
            $value,
            $this->field($document, 'Name')
        );
    }

    public function testDoesNotDecodeEntitiesAgain(): void
    {
        $value = 'Literal &amp; entity';

        $document = $this->parse(
            (new XmlFeedWriter())->toString([
                $this->product(description: $value),
            ])
        );

        self::assertSame(
            $value,
            $this->field($document, 'Description')
        );
    }

    public function testImageUrls(): void
    {
        $images = [
            'https://example.com/a.jpg?w=800&h=600',
            'https://example.com/b.jpg',
        ];

        $document = $this->parse(
            (new XmlFeedWriter())->toString([
                $this->product(images: $images),
            ])
        );

        self::assertSame(
            implode('|', $images),
            $this->field($document, 'Images')
        );
    }

    public function testRemovesForbiddenCharacters(): void
    {
        $document = $this->parse(
            (new XmlFeedWriter())->toString([
                $this->product(
                    description: "Wood\x00 & metal\u{FFFF}"
                ),
            ])
        );

        self::assertSame(
            'Wood & metal',
            $this->field($document, 'Description')
        );
    }

    public function testRejectsInvalidUtf8(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        (new XmlFeedWriter())->toString([
            $this->product(name: "\xFF"),
        ]);
    }

    public function testXmlInjectionIsEscaped(): void
    {
        $value = '</Name><Injected>value</Injected>';

        $document = $this->parse(
            (new XmlFeedWriter())->toString([
                $this->product(name: $value),
            ])
        );

        self::assertSame(
            $value,
            $this->field($document, 'Name')
        );

        self::assertSame(
            0,
            $document->getElementsByTagName('Injected')->length
        );
    }

    public function testPreservesProductOrder(): void
    {
        $document = $this->parse(
            (new XmlFeedWriter())->toString([
                $this->product(sku: 'ZEN-003'),
                $this->product(sku: 'ZEN-001'),
                $this->product(sku: 'ZEN-002'),
            ])
        );

        $skus = [];

        foreach ($document->getElementsByTagName('SKU') as $node) {
            $skus[] = $node->textContent;
        }

        self::assertSame([
            'ZEN-003',
            'ZEN-001',
            'ZEN-002',
        ], $skus);
    }

    public function testAcceptsGenerator(): void
    {
        $products = function (): iterable {
            for ($i = 1; $i <= 10; $i++) {
                yield $this->product(sku: 'ZEN-' . $i);
            }
        };

        $document = $this->parse(
            (new XmlFeedWriter())->toString($products())
        );

        self::assertSame(
            10,
            $document->getElementsByTagName('Product')->length
        );
    }

    public function testFileOutputMatchesMemoryOutput(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'zen-feed-');

        self::assertNotFalse($path);

        $writer = new XmlFeedWriter();

        $products = [
            $this->product(),
            $this->product(sku: 'ZEN-002'),
        ];

        try {
            $writer->toFile($products, $path);

            self::assertSame(
                $writer->toString($products),
                file_get_contents($path)
            );

            $document = $this->parse(
                file_get_contents($path)
            );

            self::assertSame(
                2,
                $document->getElementsByTagName('Product')->length
            );
        } finally {
            unlink($path);
        }
    }
}
