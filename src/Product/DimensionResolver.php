<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Product;

final class DimensionResolver
{
    public function __construct(
        private readonly DimensionParser $parser = new DimensionParser()
    ) {
    }

    /** @return array{width: string, length: string, height: string, weight: string} */
    public function resolve(
        string $width,
        string $length,
        string $height,
        string $weight,
        string $shortDescription
    ): array {
        if (empty($width) && empty($length) && empty($height)) {
            $dimensions = $this->parser->parse($shortDescription);

            if ($dimensions !== false) {
                $width = (string) $dimensions['width'];
                $length = (string) $dimensions['length'];
                $height = (string) $dimensions['height'];
            }
        }

        return [
            'width' => $width,
            'length' => $length,
            'height' => $height,
            'weight' => $weight,
        ];
    }
}
