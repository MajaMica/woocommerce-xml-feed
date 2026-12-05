<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Support;

use RuntimeException;

final class TextNormalizer
{
    public function normalize(?string $value): string
    {
        if ($value === null) {
            return '';
        }

        $value = preg_replace(
            '@<(script|style)[^>]*?>.*?</\1>@si',
            '',
            $value
        );

        if ($value === null) {
            throw new RuntimeException(
                'Unable to normalize HTML content.'
            );
        }

        $value = strip_tags($value);

        $value = html_entity_decode(
            $value,
            ENT_QUOTES | ENT_HTML5,
            'UTF-8'
        );

        $value = str_replace(
            ["\xc2\xa0", '&nbsp;'],
            ' ',
            $value
        );

        $value = preg_replace('/\s+/', ' ', $value);

        if ($value === null) {
            throw new RuntimeException(
                'Unable to normalize whitespace.'
            );
        }

        return trim($value);
    }
}
