<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Product;

use Closure;

final class ImageResolver
{
    public function __construct(
        private readonly Closure $urlResolver
    ) {
    }

    /**
     * @param list<int> $galleryIds
     * @return list<string>
     */
    public function resolve(
        int $featuredId,
        array $galleryIds
    ): array {
        $ids = array_unique([
            $featuredId,
            ...$galleryIds,
        ]);

        $urls = [];

        foreach ($ids as $id) {
            if ($id <= 0) {
                continue;
            }

            $url = ($this->urlResolver)((int) $id);

            if (!is_string($url) || trim($url) === '') {
                continue;
            }

            $urls[] = $url;
        }

        return array_values(array_unique($urls));
    }
}
