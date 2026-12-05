<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Xml;

use InvalidArgumentException;
use RuntimeException;
use XMLReader;

final class PublishedFeedReader
{
    /** @return list<array{Name: string, SKU: string, ProdajnaCena: string}> */
    public function preview(string $path, int $limit = 50): array
    {
        if ($limit < 1) {
            throw new InvalidArgumentException(
                'Preview limit must be greater than zero.'
            );
        }

        if (!is_file($path) || !is_readable($path)) {
            throw new RuntimeException(
                'Published feed is unavailable.'
            );
        }

        $reader = new XMLReader();
        $previous = libxml_use_internal_errors(true);

        libxml_clear_errors();

        try {
            if (!$reader->open($path, null, LIBXML_NONET)) {
                throw new RuntimeException(
                    'Unable to open published feed.'
                );
            }

            $reader->setParserProperty(XMLReader::LOADDTD, false);
            $reader->setParserProperty(XMLReader::SUBST_ENTITIES, false);

            $products = [];
            $product = null;

            while ($reader->read()) {
                if ($reader->nodeType === XMLReader::DOC_TYPE) {
                    throw new RuntimeException(
                        'Unexpected document type.'
                    );
                }

                if (
                    $reader->nodeType === XMLReader::ELEMENT
                    && $reader->depth === 1
                    && $reader->name === FeedSchema::PRODUCT
                ) {
                    $product = [
                        'Name' => '',
                        'SKU' => '',
                        'ProdajnaCena' => '',
                    ];

                    continue;
                }

                if (
                    $product !== null
                    && $reader->nodeType === XMLReader::ELEMENT
                    && $reader->depth === 2
                    && array_key_exists($reader->name, $product)
                ) {
                    $product[$reader->name] = $reader->readString();
                }

                if (
                    $product !== null
                    && $reader->nodeType === XMLReader::END_ELEMENT
                    && $reader->depth === 1
                    && $reader->name === FeedSchema::PRODUCT
                ) {
                    $products[] = $product;
                    $product = null;

                    if (count($products) >= $limit) {
                        break;
                    }
                }
            }

            foreach (libxml_get_errors() as $error) {
                if ($error->level >= LIBXML_ERR_ERROR) {
                    throw new RuntimeException(
                        'Unable to read published feed.'
                    );
                }
            }

            return $products;
        } finally {
            $reader->close();
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }
}
