<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZenCode\CommerceFeed\Pricing\PricingEngine;
use ZenCode\CommerceFeed\Pricing\PricingPolicy;

final class PricingPolicyTest extends TestCase
{
    public function testDefaultPolicy(): void
    {
        self::assertSame(
            '1.00',
            (string) (new PricingPolicy())->saleMultiplier
        );
    }

    public function testLegacyPolicy(): void
    {
        self::assertSame(
            '1.12',
            (string) PricingPolicy::legacy()->saleMultiplier
        );
    }

    public function testDefaultEngine(): void
    {
        self::assertSame(
            '800',
            (new PricingEngine())->calculate('1000', '800')
        );
    }

    #[DataProvider('validPolicies')]
    public function testConfigurableMultiplier(
        string $multiplier,
        string $expected
    ): void {
        $engine = new PricingEngine(
            new PricingPolicy($multiplier)
        );

        self::assertSame(
            $expected,
            $engine->calculate('1000', '800')
        );
    }

    public static function validPolicies(): array
    {
        return [
            'standard' => ['1', '800'],
            'legacy' => ['1.12', '896'],
            'custom increase' => ['1.05', '840'],
            'custom discount' => ['0.95', '760'],
            'half price' => ['0.5', '400'],
            'double price' => ['2', '1600'],
        ];
    }

    #[DataProvider('invalidPolicies')]
    public function testInvalidMultiplier(string $multiplier): void
    {
        $this->expectException(InvalidArgumentException::class);

        new PricingPolicy($multiplier);
    }

    public static function invalidPolicies(): array
    {
        return [
            'zero' => ['0'],
            'negative' => ['-1'],
            'positive infinity' => ['INF'],
            'negative infinity' => ['-INF'],
            'not a number' => ['NAN'],
        ];
    }

    public function testOverrideIgnoresMultiplier(): void
    {
        $engine = new PricingEngine(new PricingPolicy('2'));

        self::assertSame(
            '750',
            $engine->calculate('1000', '800', '750')
        );
    }

    public function testRegularPriceIgnoresMultiplier(): void
    {
        $engine = new PricingEngine(new PricingPolicy('2'));

        self::assertSame(
            '1000',
            $engine->calculate('1000', '0')
        );
    }

    public function testIndependentPolicies(): void
    {
        $standard = new PricingEngine(new PricingPolicy());
        $legacy = new PricingEngine(PricingPolicy::legacy());

        self::assertSame('800', $standard->calculate('1000', '800'));
        self::assertSame('896', $legacy->calculate('1000', '800'));
    }
}
