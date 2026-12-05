<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Pricing;

use Brick\Math\BigDecimal;
use InvalidArgumentException;
use RuntimeException;
use ZenCode\CommerceFeed\Storage\LocalFile;

final class CsvPriceProvider
{
    public function __construct(
        private readonly int $maxBytes = 16777216,
        private readonly int $maxRows = 100000,
        private readonly int $maxSkuLength = 255,
        private readonly int $maxPriceLength = 64,
        private readonly LocalFile $file = new LocalFile()
    ) {
        if (
            $maxBytes < 1
            || $maxBytes === PHP_INT_MAX
            || $maxRows < 1
            || $maxSkuLength < 1
            || $maxPriceLength < 1
        ) {
            throw new InvalidArgumentException(
                'CSV resource limits must be positive.'
            );
        }
    }

    /** @return array<int|string, string> */
    public function load(string $path): array
    {
        if ($path === '') {
            return [];
        }

        $initial = $this->file->inspect($path);

        if ($initial['size'] > $this->maxBytes) {
            throw new RuntimeException(
                'CSV price file exceeds the size limit.'
            );
        }

        $handle = @fopen($path, 'rb');

        if ($handle === false) {
            throw new RuntimeException(
                'Unable to open CSV price file.'
            );
        }

        $prices = [];
        $rows = 0;
        $buffer = null;

        try {
            $opened = $this->file->verify($handle, $path);

            if (
                $initial['dev'] !== $opened['dev']
                || $initial['ino'] !== $opened['ino']
            ) {
                throw new RuntimeException(
                    'CSV price file identity changed.'
                );
            }

            if ($opened['size'] > $this->maxBytes) {
                throw new RuntimeException(
                    'CSV price file exceeds the size limit.'
                );
            }

            $content = stream_get_contents(
                $handle,
                $this->maxBytes + 1
            );

            if ($content === false) {
                throw new RuntimeException(
                    'Unable to read CSV price file.'
                );
            }

            if (strlen($content) > $this->maxBytes) {
                throw new RuntimeException(
                    'CSV price file exceeds the read limit.'
                );
            }

            $buffer = fopen('php://temp', 'w+b');

            if ($buffer === false) {
                throw new RuntimeException(
                    'Unable to create CSV parsing buffer.'
                );
            }

            if (fwrite($buffer, $content) !== strlen($content)) {
                throw new RuntimeException(
                    'Unable to populate CSV parsing buffer.'
                );
            }

            unset($content);

            if (!rewind($buffer)) {
                throw new RuntimeException(
                    'Unable to rewind CSV parsing buffer.'
                );
            }

            fgetcsv($buffer, 0, ',', '"', '');

            while (($row = fgetcsv($buffer, 0, ',', '"', '')) !== false) {

                if (++$rows > $this->maxRows) {
                    throw new RuntimeException(
                        'CSV price file exceeds the row limit.'
                    );
                }

                if (count($row) < 2) {
                    continue;
                }

                $sku = trim($row[0] ?? '');
                $price = trim($row[1] ?? '');

                if (
                    strlen($sku) > $this->maxSkuLength
                    || strlen($price) > $this->maxPriceLength
                ) {
                    throw new RuntimeException(
                        'CSV field exceeds the length limit.'
                    );
                }

                if ($sku === '') {
                    continue;
                }

                if (!preg_match('/^\d+(?:\.\d+)?$/D', $price)) {
                    continue;
                }

                if (!BigDecimal::of($price)->isGreaterThan('0')) {
                    continue;
                }

                $prices[$sku] = $price;
            }

            if (!feof($buffer)) {
                throw new RuntimeException(
                    'Unable to read CSV price file.'
                );
            }

            $final = $this->file->verify($handle, $path);

            if (
                $final['size'] !== $opened['size']
                || $final['mtime'] !== $opened['mtime']
                || $final['ctime'] !== $opened['ctime']
            ) {
                throw new RuntimeException(
                    'CSV price file changed during reading.'
                );
            }
        } finally {
            if (is_resource($buffer)) {
                fclose($buffer);
            }

            fclose($handle);
        }

        return $prices;
    }

}
