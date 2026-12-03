<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Pricing;

use Brick\Math\BigDecimal;
use RuntimeException;

final class CsvPriceProvider
{
    public function load(string $path): array
    {
        if ($path === '') {
            return [];
        }

        if (!is_file($path) || !is_readable($path)) {
            throw new RuntimeException('CSV price file is not readable.');
        }

        $handle = @fopen($path, 'rb');

        if ($handle === false) {
            throw new RuntimeException('Unable to open CSV price file.');
        }

        $prices = [];

        try {
            fgetcsv($handle, 0, ',', '"', '');

            while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                if (count($row) < 2) {
                    continue;
                }

                $sku = trim($row[0] ?? '');
                $price = trim($row[1] ?? '');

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

            if (!feof($handle)) {
                throw new RuntimeException('Unable to read CSV price file.');
            }
        } finally {
            fclose($handle);
        }

        return $prices;
    }
}
