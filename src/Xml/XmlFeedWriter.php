<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Xml;

use Closure;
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

    /** @param iterable<ProductData> $products */
    public function toString(iterable $products): string
    {
        $writer = new XMLWriter();

        $this->ensure($writer->openMemory());

        $this->write($writer, $products);

        return $writer->outputMemory();
    }

    /** @param iterable<ProductData> $products */
    public function toFile(
        iterable $products,
        string $path
    ): void {
        $handle = @fopen($path, 'wb');

        if ($handle === false) {
            throw new RuntimeException(
                'Unable to open XML output file.'
            );
        }

        try {
            $writer = new XMLWriter();

            $this->ensure($writer->openMemory());

            $this->write(
                $writer,
                $products,
                function (XMLWriter $writer) use ($handle): void {
                    $this->writeChunk(
                        $handle,
                        $writer->outputMemory(true)
                    );
                }
            );

            if (!@fflush($handle)) {
                throw new RuntimeException(
                    'Unable to flush XML output.'
                );
            }
        } finally {
            $closed = @fclose($handle);
        }

        if (!$closed) {
            throw new RuntimeException(
                'Unable to close XML output file.'
            );
        }
    }

    /** @param iterable<ProductData> $products */
    private function write(
        XMLWriter $writer,
        iterable $products,
        ?Closure $flush = null
    ): void {
        $this->ensure($writer->setIndent(true));
        $this->ensure($writer->setIndentString('  '));
        $this->ensure(
            $writer->startDocument('1.0', 'UTF-8')
        );
        $this->ensure($writer->startElement(FeedSchema::ROOT));

        foreach ($products as $product) {
            $this->writeProduct($writer, $product);

            if ($flush !== null) {
                $flush($writer);
            }
        }

        $this->ensure($writer->endElement());
        $this->ensure($writer->endDocument());

        if ($flush !== null) {
            $flush($writer);
        }
    }

    /** @param resource $handle */
    private function writeChunk(
        mixed $handle,
        string $content
    ): void {
        $length = strlen($content);
        $offset = 0;

        while ($offset < $length) {
            $written = @fwrite(
                $handle,
                substr($content, $offset)
            );

            if ($written === false || $written === 0) {
                throw new RuntimeException(
                    'Unable to write XML output.'
                );
            }

            $offset += $written;
        }
    }

    private function writeProduct(
        XMLWriter $writer,
        ProductData $product
    ): void {
        $fields = [];

        foreach (FeedSchema::FIELDS as $element => $property) {
            $fields[$element] = match ($property) {
                'images' => implode('|', $product->images),
                'width' => $this->normalizer->normalize($product->width),
                'length' => $this->normalizer->normalize($product->length),
                'height' => $this->normalizer->normalize($product->height),
                'weight' => $this->normalizer->normalize($product->weight),
                default => (string) $product->{$property},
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
