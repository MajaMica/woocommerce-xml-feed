<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Support;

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

        return trim($value);
    }
}
