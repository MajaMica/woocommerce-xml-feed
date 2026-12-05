<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use ZenCode\CommerceFeed\Pricing\DecimalFormatter;

final class DecimalFormatterValidationTest extends TestCase
{
    public function testRejectsNegativeScale(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new DecimalFormatter())->format('1234.56', -1);
    }

    public function testPreservesMultibyteSeparator(): void
    {
        self::assertSame(
            "1\u{202F}234\u{202F}567,89",
            (new DecimalFormatter())->format(
                '1234567.89',
                2,
                ',',
                "\u{202F}"
            )
        );
    }

    public function testPreservesMulticharacterSeparator(): void
    {
        self::assertSame(
            '1ab234ab567,89',
            (new DecimalFormatter())->format(
                '1234567.89',
                2,
                ',',
                'ab'
            )
        );
    }

    public function testSupportsZeroScale(): void
    {
        self::assertSame(
            '1.235',
            (new DecimalFormatter())->format('1234.56', 0)
        );
    }
}
