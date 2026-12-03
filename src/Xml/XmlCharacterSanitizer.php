<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Xml;

use InvalidArgumentException;
use RuntimeException;

final class XmlCharacterSanitizer
{
    public function sanitize(string $value): string
    {
        if (preg_match('//u', $value) !== 1) {
            throw new InvalidArgumentException(
                'Invalid UTF-8 input.'
            );
        }

        $result = preg_replace(
            '/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u',
            '',
            $value
        );

        if ($result === null) {
            throw new RuntimeException(
                'Unable to sanitize XML characters.'
            );
        }

        return $result;
    }
}
