<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use ZenCode\CommerceFeed\Pricing\CsvPriceProvider;

final class CsvPriceProviderTest extends TestCase
{
    #[DataProvider('csvCases')]
    public function testLoad(
        string $fixture,
        array $expected
    ): void {
        $provider = new CsvPriceProvider();

        self::assertSame(
            $expected,
            $provider->load(
                __DIR__ . '/../Fixtures/csv/' . $fixture
            )
        );
    }

    public static function csvCases(): array
    {
        return [
            'valid prices' => [
                'valid.csv',
                [
                    'ZEN-001' => '100.50',
                    'ZEN-002' => '89.59',
                    'ZEN-003' => '9007199254740993.01',
                    'ZEN-004' => '75.123456789',
                ],
            ],
            'invalid rows' => [
                'invalid.csv',
                [
                    'ZEN-001' => '100',
                    'ZEN-009' => '50.25',
                ],
            ],
            'duplicate SKUs' => [
                'duplicates.csv',
                [
                    'ZEN-001' => '150',
                    'ZEN-002' => '200',
                ],
            ],
            'quoted fields' => [
                'quoted.csv',
                [
                    'ZEN,001' => '100.50',
                    'ZEN-002' => '200.25',
                    'ZEN-003' => '0.01',
                ],
            ],
            'header only' => [
                'header-only.csv',
                [],
            ],
            'empty file' => [
                'empty.csv',
                [],
            ],
        ];
    }

    public function testDisabledProvider(): void
    {
        self::assertSame(
            [],
            (new CsvPriceProvider())->load('')
        );
    }

    public function testMissingFile(): void
    {
        $this->expectException(RuntimeException::class);

        (new CsvPriceProvider())->load(
            __DIR__ . '/../Fixtures/csv/missing.csv'
        );
    }

    public function testDirectoryInsteadOfFile(): void
    {
        $this->expectException(RuntimeException::class);

        (new CsvPriceProvider())->load(
            __DIR__ . '/../Fixtures/csv'
        );
    }

    public function testIndependentLoads(): void
    {
        $provider = new CsvPriceProvider();

        $provider->load(
            __DIR__ . '/../Fixtures/csv/valid.csv'
        );

        self::assertSame(
            [],
            $provider->load(
                __DIR__ . '/../Fixtures/csv/empty.csv'
            )
        );
    }
}
