<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Product;

final class DimensionParser
{
    private const NUMBER = '[0-9]+(?:[.,][0-9]+)?';

    /** @return array{width: float, length: float, height: float}|false */
    public function parse(string $description): array|false
    {
        $description = trim($description);

        if ($description === '' || preg_match('//u', $description) !== 1) {
            return false;
        }

        $number = self::NUMBER;

        $patterns = [
            '/Š\s*:?\s*(' . $number . ')\s*(?:cm)?'
                . '\s*D\s*:?\s*(' . $number . ')\s*(?:cm)?'
                . '\s*V\s*:?\s*(' . $number . ')(?![\d.,])/iu',
            '/(?<![\d.,+\-xX×])(' . $number . ')'
                . '\s*[xX×]\s*(' . $number . ')'
                . '\s*[xX×]\s*(' . $number . ')(?![\d.,]|\s*[xX×])/u',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $description, $matches, PREG_OFFSET_CAPTURE) !== 1) {
                continue;
            }

            $prefix = substr($description, 0, $matches[0][1]);

            if (preg_match('/[xX×+\-]\s*$/u', $prefix) === 1) {
                continue;
            }

            $width = $this->toFloat($matches[1][0]);
            $length = $this->toFloat($matches[2][0]);
            $height = $this->toFloat($matches[3][0]);

            if (
                !is_finite($width) ||
                !is_finite($length) ||
                !is_finite($height) ||
                $width <= 0 ||
                $length <= 0 ||
                $height <= 0
            ) {
                return false;
            }

            return [
                'width' => $width,
                'length' => $length,
                'height' => $height,
            ];
        }

        return false;
    }

    private function toFloat(string $value): float
    {
        return (float) str_replace(',', '.', $value);
    }
}
