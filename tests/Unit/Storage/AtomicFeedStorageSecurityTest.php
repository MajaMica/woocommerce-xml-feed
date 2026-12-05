<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Tests\Unit\Storage;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use ZenCode\CommerceFeed\Storage\AtomicFeedStorage;

final class AtomicFeedStorageSecurityTest extends TestCase
{
    private string $directory;
    private string $destination;
    private string $target;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir()
            . '/commerce-feed-storage-'
            . bin2hex(random_bytes(8));

        mkdir($this->directory, 0700);

        $this->destination = $this->directory . '/feed.xml';
        $this->target = $this->directory . '/target';

        file_put_contents(
            $this->destination,
            '<Products/>'
        );

        file_put_contents(
            $this->target,
            'protected content'
        );
    }

    protected function tearDown(): void
    {
        foreach (scandir($this->directory) ?: [] as $name) {
            if ($name === '.' || $name === '..') {
                continue;
            }

            unlink($this->directory . '/' . $name);
        }

        rmdir($this->directory);
    }

    public function testRejectsTemporarySymlink(): void
    {
        $this->assertRejected(
            function (string $temporary): void {
                unlink($temporary);
                symlink($this->target, $temporary);
            }
        );
    }

    public function testRejectsTemporaryHardLink(): void
    {
        $this->assertRejected(
            function (string $temporary): void {
                unlink($temporary);
                link($this->target, $temporary);
            }
        );
    }

    public function testRejectsReplacedTemporaryFile(): void
    {
        $this->assertRejected(
            static function (string $temporary): void {
                rename($temporary, $temporary . '.original');

                file_put_contents(
                    $temporary,
                    '<Products/>'
                );

                chmod($temporary, 0600);
            }
        );
    }

    public function testRejectsInsecurePermissions(): void
    {
        $this->assertRejected(
            static function (string $temporary): void {
                file_put_contents(
                    $temporary,
                    '<Products/>'
                );

                chmod($temporary, 0644);
            }
        );
    }

    public function testPublishesWithPrivatePermissions(): void
    {
        (new AtomicFeedStorage())->publish(
            $this->destination,
            static function (string $temporary): void {
                file_put_contents(
                    $temporary,
                    '<Products><Product/></Products>'
                );
            }
        );

        clearstatcache(true, $this->destination);

        self::assertSame(
            0600,
            fileperms($this->destination) & 0777
        );
    }

    private function assertRejected(
        \Closure $generate
    ): void {
        $this->expectException(RuntimeException::class);

        try {
            (new AtomicFeedStorage())->publish(
                $this->destination,
                $generate
            );
        } finally {
            self::assertSame(
                '<Products/>',
                file_get_contents($this->destination)
            );

            self::assertSame(
                'protected content',
                file_get_contents($this->target)
            );
        }
    }
}
