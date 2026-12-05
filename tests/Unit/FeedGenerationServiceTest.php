<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use ZenCode\CommerceFeed\Feed\FeedGenerationService;
use ZenCode\CommerceFeed\Product\ProductData;
use ZenCode\CommerceFeed\Storage\FeedLock;
use ZenCode\CommerceFeed\Storage\FeedLockException;
use ZenCode\CommerceFeed\Xml\FeedValidator;

final class FeedGenerationServiceTest extends TestCase
{
    private string $directory;
    private string $destination;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir()
            . '/zen-generation-'
            . bin2hex(random_bytes(8));

        self::assertTrue(mkdir($this->directory));

        $this->destination = $this->directory . '/feed.xml';
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory . '/*') ?: [] as $file) {
            unlink($file);
        }

        foreach (glob($this->directory . '/.feed-*') ?: [] as $file) {
            unlink($file);
        }

        rmdir($this->directory);
    }

    private function product(int $id): ProductData
    {
        return new ProductData(
            id: $id,
            ean: '',
            sku: 'ZEN-' . $id,
            name: 'Test Product ' . $id,
            description: 'Test description',
            images: [],
            brand: 'Zen Brand',
            categoryPath: 'Furniture',
            purchasePrice: '',
            salePrice: '896',
            taxClass: '',
            width: '90',
            length: '80',
            height: '70',
            weight: '12.5',
            color: 'Black',
            size: 'Large',
            groupId: $id,
            stock: 100
        );
    }

    public function testGeneratesValidFeed(): void
    {
        $result = (new FeedGenerationService())->generate(
            [$this->product(1), $this->product(2)],
            $this->destination
        );

        self::assertFileExists($this->destination);
        self::assertSame($this->destination, $result->path);
        self::assertSame(2, $result->productCount);
        self::assertSame(
            filesize($this->destination),
            $result->fileSize
        );
        self::assertGreaterThanOrEqual(0, $result->durationMs);
        self::assertSame(
            2,
            (new FeedValidator())->validate($this->destination)
        );
    }

    public function testAcceptsEmptyCatalog(): void
    {
        $result = (new FeedGenerationService())->generate(
            [],
            $this->destination
        );

        self::assertSame(0, $result->productCount);
        self::assertGreaterThan(0, $result->fileSize);
        self::assertSame(
            0,
            (new FeedValidator())->validate($this->destination)
        );
    }

    public function testReplacesPreviousFeed(): void
    {
        $service = new FeedGenerationService();

        $service->generate(
            [$this->product(1)],
            $this->destination
        );

        $previous = file_get_contents($this->destination);

        $service->generate(
            [$this->product(2), $this->product(3)],
            $this->destination
        );

        self::assertNotSame(
            $previous,
            file_get_contents($this->destination)
        );

        self::assertSame(
            2,
            (new FeedValidator())->validate($this->destination)
        );
    }

    public function testConsumesGenerator(): void
    {
        $products = function (): iterable {
            for ($id = 1; $id <= 100; $id++) {
                yield $this->product($id);
            }
        };

        $result = (new FeedGenerationService())->generate(
            $products(),
            $this->destination
        );

        self::assertSame(100, $result->productCount);
    }

    public function testPreservesPreviousFeedDuringGeneration(): void
    {
        $service = new FeedGenerationService();

        $service->generate(
            [$this->product(1)],
            $this->destination
        );

        $previous = file_get_contents($this->destination);

        $products = function () use ($previous): iterable {
            yield $this->product(2);

            self::assertSame(
                $previous,
                file_get_contents($this->destination)
            );

            yield $this->product(3);
        };

        $service->generate(
            $products(),
            $this->destination
        );

        self::assertSame(
            2,
            (new FeedValidator())->validate($this->destination)
        );
    }

    public function testPreservesPreviousFeedOnFailure(): void
    {
        $service = new FeedGenerationService();

        $service->generate(
            [$this->product(1)],
            $this->destination
        );

        $previous = file_get_contents($this->destination);

        $products = function (): iterable {
            yield $this->product(2);

            throw new RuntimeException('Product source failed.');
        };

        try {
            $service->generate(
                $products(),
                $this->destination
            );

            self::fail('Expected generation failure.');
        } catch (RuntimeException $exception) {
            self::assertSame(
                'Product source failed.',
                $exception->getMessage()
            );
        }

        self::assertSame(
            $previous,
            file_get_contents($this->destination)
        );

        self::assertSame(
            [],
            glob($this->directory . '/.feed-*')
        );
    }

    public function testDoesNotPublishFailedFirstGeneration(): void
    {
        $products = function (): iterable {
            yield $this->product(1);

            throw new RuntimeException('Generation failed.');
        };

        try {
            (new FeedGenerationService())->generate(
                $products(),
                $this->destination
            );

            self::fail('Expected generation failure.');
        } catch (RuntimeException $exception) {
            self::assertSame(
                'Generation failed.',
                $exception->getMessage()
            );
        }

        self::assertFileDoesNotExist($this->destination);

        self::assertSame(
            [],
            glob($this->directory . '/.feed-*')
        );
    }

    public function testReleasesLockAfterFailure(): void
    {
        $service = new FeedGenerationService();

        $products = function (): iterable {
            yield $this->product(1);

            throw new RuntimeException('Generation failed.');
        };

        try {
            $service->generate(
                $products(),
                $this->destination
            );

            self::fail('Expected generation failure.');
        } catch (RuntimeException $exception) {
            self::assertSame(
                'Generation failed.',
                $exception->getMessage()
            );
        }

        $result = $service->generate(
            [$this->product(2)],
            $this->destination
        );

        self::assertSame(1, $result->productCount);
    }

    public function testRejectsConcurrentGeneration(): void
    {
        $lock = new FeedLock();

        $lock->execute(
            $this->destination . '.lock',
            function (): void {
                $this->expectException(FeedLockException::class);

                (new FeedGenerationService())->generate(
                    [$this->product(1)],
                    $this->destination
                );
            }
        );
    }

    public function testDoesNotConsumeProductsWhenLocked(): void
    {
        $consumed = false;

        $products = function () use (&$consumed): iterable {
            $consumed = true;

            yield $this->product(1);
        };

        (new FeedLock())->execute(
            $this->destination . '.lock',
            function () use ($products, &$consumed): void {
                try {
                    (new FeedGenerationService())->generate(
                        $products(),
                        $this->destination
                    );

                    self::fail('Expected lock failure.');
                } catch (FeedLockException) {
                    self::assertFalse($consumed);
                }
            }
        );

        self::assertFileDoesNotExist($this->destination);
    }

    public function testRemovesTemporaryFileAfterSuccess(): void
    {
        (new FeedGenerationService())->generate(
            [$this->product(1)],
            $this->destination
        );

        self::assertSame(
            [],
            glob($this->directory . '/.feed-*')
        );

        self::assertFileExists($this->destination . '.lock');
    }
}
