<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Tests\Unit\Pricing;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use ZenCode\CommerceFeed\Pricing\CsvPriceProvider;

final class CsvPriceProviderSecurityTest extends TestCase
{
    private string $directory;
    private string $path;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir()
            . '/commerce-feed-csv-'
            . bin2hex(random_bytes(8));

        mkdir($this->directory, 0700);

        $this->path = $this->directory . '/prices.csv';
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory . '/*') ?: [] as $file) {
            unlink($file);
        }

        rmdir($this->directory);
    }

    #[DataProvider('invalidPaths')]
    public function testRejectsInvalidPath(string $path): void
    {
        $this->expectException(RuntimeException::class);

        (new CsvPriceProvider())->load($path);
    }

    public static function invalidPaths(): array
    {
        return [
            ['prices.csv'],
            ['../prices.csv'],
            ['php://memory'],
            ['https://example.com/prices.csv'],
            ['file:///tmp/prices.csv'],
            ["\0prices.csv"],
            ["/tmp/prices\n.csv"]
        ];
    }

    public function testRejectsSymbolicLink(): void
    {
        $target = $this->directory . '/target.csv';

        file_put_contents($target, "SKU,Price\nZEN-001,100\n");

        symlink($target, $this->path);

        $this->expectException(RuntimeException::class);

        (new CsvPriceProvider())->load($this->path);
    }

    public function testRejectsHardLink(): void
    {
        $target = $this->directory . '/target.csv';

        file_put_contents($target, "SKU,Price\nZEN-001,100\n");

        link($target, $this->path);

        $this->expectException(RuntimeException::class);

        (new CsvPriceProvider())->load($this->path);
    }

    public function testRejectsOversizedFile(): void
    {
        file_put_contents(
            $this->path,
            "SKU,Price\nZEN-001,100\n"
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('size limit');

        (new CsvPriceProvider(
            maxBytes: 10
        ))->load($this->path);
    }

    public function testRejectsExcessiveRows(): void
    {
        file_put_contents(
            $this->path,
            "SKU,Price\nZEN-001,100\nZEN-002,200\n"
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('row limit');

        (new CsvPriceProvider(
            maxRows: 1
        ))->load($this->path);
    }

    public function testRejectsOversizedSku(): void
    {
        file_put_contents(
            $this->path,
            "SKU,Price\nZEN-001,100\n"
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('length limit');

        (new CsvPriceProvider(
            maxSkuLength: 3
        ))->load($this->path);
    }

    public function testRejectsOversizedPrice(): void
    {
        file_put_contents(
            $this->path,
            "SKU,Price\nZEN-001,123456789\n"
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('length limit');

        (new CsvPriceProvider(
            maxPriceLength: 4
        ))->load($this->path);
    }

    public function testAcceptsExactResourceLimits(): void
    {
        $content = "SKU,Price\nZEN-001,100\n";

        file_put_contents($this->path, $content);

        self::assertSame(
            ['ZEN-001' => '100'],
            (new CsvPriceProvider(
                maxBytes: strlen($content),
                maxRows: 1,
                maxSkuLength: 7,
                maxPriceLength: 3
            ))->load($this->path)
        );
    }

    public function testPreservesMultilineQuotedFields(): void
    {
        file_put_contents(
            $this->path,
            "SKU,Price\n\"ZEN\n001\",100.50\nZEN-002,200\n"
        );

        self::assertSame(
            [
                "ZEN\n001" => '100.50',
                'ZEN-002' => '200'
            ],
            (new CsvPriceProvider())->load($this->path)
        );
    }

    public function testReadsFileWithoutTrailingNewline(): void
    {
        $content = "SKU,Price\nZEN-001,100";

        file_put_contents($this->path, $content);

        self::assertSame(
            ['ZEN-001' => '100'],
            (new CsvPriceProvider(
                maxBytes: strlen($content)
            ))->load($this->path)
        );
    }

    public function testReadsBeyondTemporaryStreamMemoryThreshold(): void
    {
        $content = "SKU,Price,Description\n"
            . "ZEN-001,100,\""
            . str_repeat('a', 2097152)
            . "\"\nZEN-002,200\n";

        file_put_contents($this->path, $content);

        self::assertSame(
            [
                'ZEN-001' => '100',
                'ZEN-002' => '200'
            ],
            (new CsvPriceProvider(
                maxBytes: strlen($content)
            ))->load($this->path)
        );
    }

    public function testRejectsOverflowingReadLimit(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        new CsvPriceProvider(
            maxBytes: PHP_INT_MAX
        );
    }

    #[DataProvider('invalidLimits')]
    public function testRejectsInvalidLimits(array $limits): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        new CsvPriceProvider(...$limits);
    }

    public static function invalidLimits(): array
    {
        return [
            [['maxBytes' => 0]],
            [['maxRows' => 0]],
            [['maxSkuLength' => 0]],
            [['maxPriceLength' => 0]],
            [['maxBytes' => -1]]
        ];
    }
}
