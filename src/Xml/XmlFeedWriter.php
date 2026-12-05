<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Xml;

use RuntimeException;
use XMLWriter;
use ZenCode\CommerceFeed\Product\ProductData;
use ZenCode\CommerceFeed\Support\TextNormalizer;

final class XmlFeedWriter
{
    public function __construct(
        private readonly XmlCharacterSanitizer $sanitizer = new XmlCharacterSanitizer(),
        private readonly TextNormalizer $normalizer = new TextNormalizer()
    ) {
    }

    public function toString(iterable $products): string
    {
        $writer = new XMLWriter();

        $this->ensure($writer->openMemory());

        $this->write($writer, $products);

        return $writer->outputMemory();
    }

    public function toFile(
        iterable $products,
        string $path
    ): void {
        $writer = new XMLWriter();

        $this->ensure($writer->openUri($path));

        $this->write($writer, $products);

        if ($writer->flush() === false) {
            throw new RuntimeException(
                'Unable to flush XML output.'
            );
        }
    }

    private function write(
        XMLWriter $writer,
        iterable $products
    ): void {
        $this->ensure($writer->setIndent(true));
        $this->ensure($writer->setIndentString('  '));
        $this->ensure(
            $writer->startDocument('1.0', 'UTF-8')
        );
        $this->ensure($writer->startElement(FeedSchema::ROOT));

        foreach ($products as $product) {
            $this->writeProduct($writer, $product);
        }

        $this->ensure($writer->endElement());
        $this->ensure($writer->endDocument());
    }

    private function writeProduct(
        XMLWriter $writer,
        ProductData $product
    ): void {
        $fields = [];

        foreach (FeedSchema::FIELDS as $element => $property) {
            $value = $product->{$property};

            $fields[$element] = match ($property) {
                'images' => implode('|', $value),
                'width', 'length', 'height', 'weight' =>
                    $this->normalizer->normalize($value),
                default => $value,
            };
        }

        $this->ensure($writer->startElement(FeedSchema::PRODUCT));

        foreach ($fields as $name => $value) {
            $this->ensure($writer->startElement($name));

            $this->ensure(
                $writer->text(
                    $this->sanitizer->sanitize((string) $value)
                )
            );

            $this->ensure($writer->fullEndElement());
        }

        $this->ensure($writer->endElement());
    }

    private function ensure(bool $result): void
    {
        if (!$result) {
            throw new RuntimeException(
                'Unable to write XML document.'
            );
        }
    }
}
