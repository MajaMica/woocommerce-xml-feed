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
            1.0,
            (new PricingPolicy())->saleMultiplier
        );
    }

    public function testLegacyPolicy(): void
    {
        self::assertSame(
            1.12,
            PricingPolicy::legacy()->saleMultiplier
        );
    }

    public function testDefaultEngine(): void
    {
        self::assertSame(
            800.0,
            (new PricingEngine())->calculate(1000.0, 800.0)
        );
    }

    #[DataProvider('validPolicies')]
    public function testConfigurableMultiplier(
        float $multiplier,
        float $expected
    ): void {
        $engine = new PricingEngine(
            new PricingPolicy($multiplier)
        );

        self::assertSame(
            $expected,
            $engine->calculate(1000.0, 800.0)
        );
    }

    public static function validPolicies(): array
    {
        return [
            'standard' => [1.0, 800.0],
            'legacy' => [1.12, 896.0],
            'custom increase' => [1.05, 840.0],
            'custom discount' => [0.95, 760.0],
            'half price' => [0.5, 400.0],
            'double price' => [2.0, 1600.0],
        ];
    }

    #[DataProvider('invalidPolicies')]
    public function testInvalidMultiplier(float $multiplier): void
    {
        $this->expectException(InvalidArgumentException::class);

        new PricingPolicy($multiplier);
    }

    public static function invalidPolicies(): array
    {
        return [
            'zero' => [0.0],
            'negative' => [-1.0],
            'positive infinity' => [INF],
            'negative infinity' => [-INF],
            'not a number' => [NAN],
        ];
    }

    public function testOverrideIgnoresMultiplier(): void
    {
        $engine = new PricingEngine(new PricingPolicy(2.0));

        self::assertSame(
            750.0,
            $engine->calculate(1000.0, 800.0, 750.0)
        );
    }

    public function testRegularPriceIgnoresMultiplier(): void
    {
        $engine = new PricingEngine(new PricingPolicy(2.0));

        self::assertSame(
            1000.0,
            $engine->calculate(1000.0, 0.0)
        );
    }

    public function testIndependentPolicies(): void
    {
        $standard = new PricingEngine(new PricingPolicy());
        $legacy = new PricingEngine(PricingPolicy::legacy());

        self::assertSame(800.0, $standard->calculate(1000.0, 800.0));
        self::assertSame(896.0, $legacy->calculate(1000.0, 800.0));
    }
}
