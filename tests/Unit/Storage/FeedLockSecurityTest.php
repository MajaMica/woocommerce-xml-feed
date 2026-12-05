<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Tests\Unit\Storage;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use ZenCode\CommerceFeed\Storage\FeedLock;

final class FeedLockSecurityTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir()
            . '/commerce-feed-lock-'
            . bin2hex(random_bytes(8));

        mkdir($this->directory, 0700);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory . '/*') ?: [] as $file) {
            if (is_link($file) || !is_dir($file)) {
                unlink($file);
            } else {
                rmdir($file);
            }
        }

        rmdir($this->directory);
    }

    #[DataProvider('invalidPaths')]
    public function testRejectsInvalidPath(string $path): void
    {
        $this->expectException(RuntimeException::class);

        (new FeedLock())->execute(
            $path,
            static fn () => true
        );
    }

    public static function invalidPaths(): array
    {
        return [
            [''],
            ['feed.lock'],
            ['../feed.lock'],
            ['php://memory'],
            ["\0feed.lock"]
        ];
    }

    public function testRejectsSymbolicLink(): void
    {
        $target = $this->directory . '/target';
        $path = $this->directory . '/feed.lock';

        file_put_contents($target, 'unchanged');
        symlink($target, $path);

        $this->expectException(RuntimeException::class);

        try {
            (new FeedLock())->execute(
                $path,
                static fn () => self::fail(
                    'Operation must not execute.'
                )
            );
        } finally {
            self::assertSame(
                'unchanged',
                file_get_contents($target)
            );
        }
    }

    public function testRejectsHardLink(): void
    {
        $target = $this->directory . '/target';
        $path = $this->directory . '/feed.lock';

        file_put_contents($target, 'unchanged');
        link($target, $path);

        $this->expectException(RuntimeException::class);

        try {
            (new FeedLock())->execute(
                $path,
                static fn () => self::fail(
                    'Operation must not execute.'
                )
            );
        } finally {
            self::assertSame(
                'unchanged',
                file_get_contents($target)
            );
        }
    }

    public function testRejectsDirectory(): void
    {
        $path = $this->directory . '/feed.lock';

        mkdir($path);

        $this->expectException(RuntimeException::class);

        (new FeedLock())->execute(
            $path,
            static fn () => self::fail(
                'Operation must not execute.'
            )
        );
    }

    public function testCreatesPrivateLockFile(): void
    {
        $path = $this->directory . '/feed.lock';

        (new FeedLock())->execute(
            $path,
            static fn () => true
        );

        clearstatcache(true, $path);

        self::assertSame(
            0600,
            fileperms($path) & 0777
        );
    }

    public function testRestoresProcessUmask(): void
    {
        $path = $this->directory . '/feed.lock';
        $original = umask();

        (new FeedLock())->execute(
            $path,
            static fn () => true
        );

        self::assertSame($original, umask());
    }
}
