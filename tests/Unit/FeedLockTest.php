<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Tests\Unit;

use LogicException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use ZenCode\CommerceFeed\Storage\FeedLock;
use ZenCode\CommerceFeed\Storage\FeedLockException;

final class FeedLockTest extends TestCase
{
    private string $directory;

    private string $path;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir()
            . '/zen-lock-'
            . bin2hex(random_bytes(8));

        mkdir($this->directory, 0700);

        $this->path = $this->directory . '/feed.lock';
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory . '/*') as $path) {
            unlink($path);
        }

        rmdir($this->directory);
    }

    public function testExecutesOperation(): void
    {
        $result = (new FeedLock())->execute(
            $this->path,
            static fn (): string => 'generated'
        );

        self::assertSame('generated', $result);
    }

    public function testReturnsOperationResult(): void
    {
        $expected = [
            'products' => 500,
            'status' => 'completed',
        ];

        $result = (new FeedLock())->execute(
            $this->path,
            static fn (): array => $expected
        );

        self::assertSame($expected, $result);
    }

    public function testCreatesLockFile(): void
    {
        (new FeedLock())->execute(
            $this->path,
            static fn (): bool => true
        );

        self::assertFileExists($this->path);
    }

    public function testReleasesLockAfterSuccess(): void
    {
        $lock = new FeedLock();

        $first = $lock->execute(
            $this->path,
            static fn (): int => 1
        );

        $second = $lock->execute(
            $this->path,
            static fn (): int => 2
        );

        self::assertSame(1, $first);
        self::assertSame(2, $second);
    }

    public function testReleasesLockAfterException(): void
    {
        $lock = new FeedLock();

        try {
            $lock->execute(
                $this->path,
                static function (): void {
                    throw new LogicException(
                        'Generation failed.'
                    );
                }
            );

            self::fail('Expected operation exception.');
        } catch (LogicException $exception) {
            self::assertSame(
                'Generation failed.',
                $exception->getMessage()
            );
        }

        $result = $lock->execute(
            $this->path,
            static fn (): string => 'recovered'
        );

        self::assertSame('recovered', $result);
    }

    public function testRejectsConcurrentLock(): void
    {
        $handle = fopen($this->path, 'c+b');

        self::assertNotFalse($handle);
        self::assertTrue(flock($handle, LOCK_EX | LOCK_NB));

        try {
            $this->expectException(
                FeedLockException::class
            );

            $this->expectExceptionMessage(
                'Feed generation is already running.'
            );

            (new FeedLock())->execute(
                $this->path,
                static function (): void {
                    self::fail(
                        'Operation must not execute.'
                    );
                }
            );
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    public function testRejectsNestedGeneration(): void
    {
        $lock = new FeedLock();
        $path = $this->path;

        $this->expectException(
            FeedLockException::class
        );

        $lock->execute(
            $path,
            static function () use ($lock, $path): void {
                $lock->execute(
                    $path,
                    static fn (): bool => true
                );
            }
        );
    }

    public function testDifferentFeedsUseIndependentLocks(): void
    {
        $lock = new FeedLock();

        $secondPath = $this->directory . '/second.lock';

        $result = $lock->execute(
            $this->path,
            static function () use ($lock, $secondPath): string {
                return $lock->execute(
                    $secondPath,
                    static fn (): string => 'independent'
                );
            }
        );

        self::assertSame('independent', $result);
    }

    public function testRejectsMissingDirectory(): void
    {
        $this->expectException(
            RuntimeException::class
        );

        $this->expectExceptionMessage(
            'Unable to open feed lock file.'
        );

        (new FeedLock())->execute(
            $this->directory . '/missing/feed.lock',
            static fn (): bool => true
        );
    }

    public function testExistingLockFileDoesNotPreventExecution(): void
    {
        file_put_contents($this->path, '');

        $result = (new FeedLock())->execute(
            $this->path,
            static fn (): bool => true
        );

        self::assertTrue($result);
        self::assertFileExists($this->path);
    }
}
