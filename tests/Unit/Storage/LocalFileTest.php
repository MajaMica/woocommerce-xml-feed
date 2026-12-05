<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Tests\Unit\Storage;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use ZenCode\CommerceFeed\Storage\LocalFile;

final class LocalFileTest extends TestCase
{
    private string $directory;
    private string $path;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir()
            . '/commerce-feed-local-'
            . bin2hex(random_bytes(8));

        mkdir($this->directory, 0700);

        $this->path = $this->directory . '/file';

        file_put_contents($this->path, 'original');
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory . '/*') ?: [] as $file) {
            unlink($file);
        }

        rmdir($this->directory);
    }

    public function testAllowsMissingOptionalFile(): void
    {
        self::assertNull(
            (new LocalFile())->inspectIfExists(
                $this->directory . '/missing'
            )
        );
    }

    public function testInspectsExistingOptionalFile(): void
    {
        $stat = (new LocalFile())->inspectIfExists(
            $this->path
        );

        self::assertNotNull($stat);
        self::assertSame(8, $stat['size']);
    }

    public function testRejectsDanglingSymbolicLink(): void
    {
        $link = $this->directory . '/link';

        symlink(
            $this->directory . '/missing',
            $link
        );

        $this->expectException(RuntimeException::class);

        (new LocalFile())->inspectIfExists($link);
    }

    public function testVerifiesMatchingFile(): void
    {
        $file = new LocalFile();
        $handle = fopen($this->path, 'rb');

        try {
            $stat = $file->verify($handle, $this->path);

            self::assertSame(8, $stat['size']);
        } finally {
            fclose($handle);
        }
    }

    public function testRejectsReplacedFile(): void
    {
        $handle = fopen($this->path, 'rb');

        try {
            rename($this->path, $this->path . '.original');

            file_put_contents($this->path, 'replacement');

            $this->expectException(RuntimeException::class);

            (new LocalFile())->verify(
                $handle,
                $this->path
            );
        } finally {
            fclose($handle);
        }
    }

    public function testRejectsSymlinkAfterOpening(): void
    {
        $handle = fopen($this->path, 'rb');

        try {
            rename($this->path, $this->path . '.original');

            symlink(
                $this->path . '.original',
                $this->path
            );

            $this->expectException(RuntimeException::class);

            (new LocalFile())->verify(
                $handle,
                $this->path
            );
        } finally {
            fclose($handle);
        }
    }

    public function testRejectsHardLinkAfterOpening(): void
    {
        $handle = fopen($this->path, 'rb');

        try {
            link(
                $this->path,
                $this->path . '.alias'
            );

            $this->expectException(RuntimeException::class);

            (new LocalFile())->verify(
                $handle,
                $this->path
            );
        } finally {
            fclose($handle);
        }
    }

    public function testRejectsRemovedFile(): void
    {
        $handle = fopen($this->path, 'rb');

        try {
            unlink($this->path);

            $this->expectException(RuntimeException::class);

            (new LocalFile())->verify(
                $handle,
                $this->path
            );
        } finally {
            fclose($handle);
        }
    }
}
