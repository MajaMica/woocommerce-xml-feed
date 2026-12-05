<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Xml;

use XMLReader;

final class FeedValidator
{
    public function validate(string $path): int
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new FeedValidationException(
                'Feed file is not readable.'
            );
        }

        $previous = libxml_use_internal_errors(true);

        libxml_clear_errors();

        $reader = new XMLReader();
        $opened = false;

        try {
            $opened = $reader->open($path, null, LIBXML_NONET);

            if (!$opened) {
                throw new FeedValidationException(
                    'Unable to open XML feed.'
                );
            }

            $reader->setParserProperty(XMLReader::LOADDTD, false);
            $reader->setParserProperty(XMLReader::SUBST_ENTITIES, false);

            return $this->read($reader);
        } finally {
            if ($opened) {
                $reader->close();
            }

            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    private function read(XMLReader $reader): int
    {
        $fields = FeedSchema::fieldNames();

        $rootSeen = false;
        $rootClosed = false;
        $productOpen = false;
        $fieldOpen = false;
        $fieldIndex = 0;
        $count = 0;

        while ($reader->read()) {
            $type = $reader->nodeType;
            $depth = $reader->depth;

            if ($type === XMLReader::ELEMENT) {
                if ($reader->hasAttributes || $reader->namespaceURI !== '') {
                    $this->invalid();
                }

                if ($depth === 0) {
                    if ($rootSeen || $reader->name !== FeedSchema::ROOT) {
                        $this->invalid();
                    }

                    $rootSeen = true;
                    $rootClosed = $reader->isEmptyElement;

                    continue;
                }

                if ($depth === 1) {
                    if (
                        !$rootSeen
                        || $rootClosed
                        || $productOpen
                        || $reader->name !== FeedSchema::PRODUCT
                        || $reader->isEmptyElement
                    ) {
                        $this->invalid();
                    }

                    $productOpen = true;
                    $fieldIndex = 0;

                    continue;
                }

                if ($depth === 2) {
                    if (
                        !$productOpen
                        || $fieldOpen
                        || $reader->name !== ($fields[$fieldIndex] ?? null)
                    ) {
                        $this->invalid();
                    }

                    $fieldOpen = !$reader->isEmptyElement;
                    $fieldIndex++;

                    continue;
                }

                $this->invalid();
            }

            if ($type === XMLReader::END_ELEMENT) {
                if ($depth === 2 && $fieldOpen) {
                    $fieldOpen = false;

                    continue;
                }

                if ($depth === 1 && $productOpen) {
                    if ($fieldOpen || $fieldIndex !== count($fields)) {
                        $this->invalid();
                    }

                    $productOpen = false;
                    $count++;

                    continue;
                }

                if ($depth === 0 && $rootSeen && !$productOpen) {
                    $rootClosed = true;

                    continue;
                }

                $this->invalid();
            }

            if (
                in_array($type, [
                    XMLReader::TEXT,
                    XMLReader::CDATA,
                    XMLReader::WHITESPACE,
                    XMLReader::SIGNIFICANT_WHITESPACE,
                ], true)
            ) {
                if ($fieldOpen && $depth === 3) {
                    continue;
                }

                if (
                    $type !== XMLReader::CDATA
                    && trim($reader->value, " \t\r\n") === ''
                ) {
                    continue;
                }

                $this->invalid();
            }

            $this->invalid();
        }

        foreach (libxml_get_errors() as $error) {
            if ($error->level >= LIBXML_ERR_ERROR) {
                throw new FeedValidationException(
                    'Malformed XML feed.'
                );
            }
        }

        if (
            !$rootSeen
            || !$rootClosed
            || $productOpen
            || $fieldOpen
        ) {
            $this->invalid();
        }

        return $count;
    }

    private function invalid(): never
    {
        throw new FeedValidationException(
            'Invalid XML feed structure.'
        );
    }
}
