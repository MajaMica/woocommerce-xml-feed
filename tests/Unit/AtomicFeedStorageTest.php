<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use ZenCode\CommerceFeed\Storage\AtomicFeedStorage;

final class AtomicFeedStorageTest extends TestCase
{
    private string $directory;

    private string $destination;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir()
            . '/zen-feed-'
            . bin2hex(random_bytes(8));

        mkdir($this->directory, 0700);

        $this->destination = $this->directory . '/feed.xml';
    }

    protected function tearDown(): void
    {
        foreach (scandir($this->directory) as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $path = $this->directory . '/' . $entry;

            if (is_dir($path)) {
                rmdir($path);
            } else {
                unlink($path);
            }
        }

        rmdir($this->directory);
    }

    private function assertNoTemporaryFiles(): void
    {
        self::assertSame(
            [],
            glob($this->directory . '/.feed-*')
        );
    }

    public function testPublishesNewFeed(): void
    {
        $storage = new AtomicFeedStorage();

        $storage->publish(
            $this->destination,
            static function (string $path): void {
                file_put_contents($path, '<Products/>');
            }
        );

        self::assertSame(
            '<Products/>',
            file_get_contents($this->destination)
        );

        $this->assertNoTemporaryFiles();
    }

    public function testReplacesExistingFeed(): void
    {
        file_put_contents(
            $this->destination,
            '<Products>old</Products>'
        );

        (new AtomicFeedStorage())->publish(
            $this->destination,
            static function (string $path): void {
                file_put_contents(
                    $path,
                    '<Products>new</Products>'
                );
            }
        );

        self::assertSame(
            '<Products>new</Products>',
            file_get_contents($this->destination)
        );

        $this->assertNoTemporaryFiles();
    }

    public function testExistingFeedRemainsAvailableDuringGeneration(): void
    {
        $destination = $this->destination;

        file_put_contents($destination, 'previous feed');

        (new AtomicFeedStorage())->publish(
            $destination,
            static function (string $path) use ($destination): void {
                self::assertSame(
                    'previous feed',
                    file_get_contents($destination)
                );

                file_put_contents($path, 'new feed');

                self::assertSame(
                    'previous feed',
                    file_get_contents($destination)
                );
            }
        );

        self::assertSame(
            'new feed',
            file_get_contents($destination)
        );
    }

    public function testPreservesExistingFeedOnGenerationFailure(): void
    {
        file_put_contents(
            $this->destination,
            'previous feed'
        );

        try {
            (new AtomicFeedStorage())->publish(
                $this->destination,
                static function (string $path): void {
                    file_put_contents($path, 'partial output');

                    throw new RuntimeException(
                        'Generation failed.'
                    );
                }
            );

            self::fail('Expected generation failure.');
        } catch (RuntimeException $exception) {
            self::assertSame(
                'Generation failed.',
                $exception->getMessage()
            );
        }

        self::assertSame(
            'previous feed',
            file_get_contents($this->destination)
        );

        $this->assertNoTemporaryFiles();
    }

    public function testDoesNotPublishPartialFirstFeed(): void
    {
        try {
            (new AtomicFeedStorage())->publish(
                $this->destination,
                static function (string $path): void {
                    file_put_contents($path, 'partial output');

                    throw new RuntimeException(
                        'Generation failed.'
                    );
                }
            );

            self::fail('Expected generation failure.');
        } catch (RuntimeException $exception) {
            self::assertSame(
                'Generation failed.',
                $exception->getMessage()
            );
        }

        self::assertFileDoesNotExist($this->destination);

        $this->assertNoTemporaryFiles();
    }

    public function testRejectsEmptyFeed(): void
    {
        file_put_contents(
            $this->destination,
            'previous feed'
        );

        try {
            (new AtomicFeedStorage())->publish(
                $this->destination,
                static function (string $path): void {
                }
            );

            self::fail('Expected empty feed rejection.');
        } catch (RuntimeException $exception) {
            self::assertSame(
                'Generated feed file is empty or missing.',
                $exception->getMessage()
            );
        }

        self::assertSame(
            'previous feed',
            file_get_contents($this->destination)
        );

        $this->assertNoTemporaryFiles();
    }

    public function testRejectsMissingGeneratedFile(): void
    {
        try {
            (new AtomicFeedStorage())->publish(
                $this->destination,
                static function (string $path): void {
                    unlink($path);
                }
            );

            self::fail('Expected missing file rejection.');
        } catch (RuntimeException $exception) {
            self::assertSame(
                'Generated feed file is empty or missing.',
                $exception->getMessage()
            );
        }

        self::assertFileDoesNotExist($this->destination);

        $this->assertNoTemporaryFiles();
    }

    public function testRejectsMissingDirectory(): void
    {
        $this->expectException(RuntimeException::class);

        $this->expectExceptionMessage(
            'Feed directory is not writable.'
        );

        (new AtomicFeedStorage())->publish(
            $this->directory . '/missing/feed.xml',
            static function (string $path): void {
                file_put_contents($path, 'new feed');
            }
        );
    }

    public function testCleansTemporaryFileOnPublishFailure(): void
    {
        $destination = $this->destination;

        try {
            (new AtomicFeedStorage())->publish(
                $destination,
                static function (string $path) use ($destination): void {
                    file_put_contents($path, 'new feed');

                    mkdir($destination);
                }
            );

            self::fail('Expected publish failure.');
        } catch (RuntimeException $exception) {
            self::assertSame(
                'Unable to publish feed file.',
                $exception->getMessage()
            );
        }

        self::assertDirectoryExists($destination);

        $this->assertNoTemporaryFiles();
    }

    public function testRejectsInvalidDestinationBeforeGeneration(): void
    {
        mkdir($this->destination);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid feed destination.');

        try {
            (new AtomicFeedStorage())->publish(
                $this->destination,
                static fn () => self::fail(
                    'Generation must not execute.'
                )
            );
        } finally {
            self::assertDirectoryExists($this->destination);

            $this->assertNoTemporaryFiles();
        }
    }

    public function testCreatesTemporaryFileInDestinationDirectory(): void
    {
        $directory = $this->directory;

        (new AtomicFeedStorage())->publish(
            $this->destination,
            static function (string $path) use ($directory): void {
                self::assertSame(
                    realpath($directory),
                    realpath(dirname($path))
                );

                file_put_contents($path, 'new feed');
            }
        );

        $this->assertNoTemporaryFiles();
    }
}
