<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Tests\Unit\Storage;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZenCode\CommerceFeed\Storage\FeedPath;

final class FeedPathTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir()
            . '/commerce-feed-path-'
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

    public function testAcceptsNewXmlFile(): void
    {
        $path = $this->directory . '/feed.xml';

        self::assertSame(
            realpath($this->directory) . '/feed.xml',
            (new FeedPath())->validate($path)
        );
    }

    public function testAcceptsExistingXmlFile(): void
    {
        $path = $this->directory . '/feed.xml';

        file_put_contents($path, '<Products/>');

        self::assertSame(
            realpath($this->directory) . '/feed.xml',
            (new FeedPath())->validate($path)
        );
    }

    #[DataProvider('invalidPaths')]
    public function testRejectsInvalidPaths(string $path): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new FeedPath())->validate($path);
    }

    public static function invalidPaths(): array
    {
        return [
            [''],
            [' '],
            ['feed.xml'],
            ['../feed.xml'],
            ['php://memory'],
            ['https://example.com/feed.xml'],
            ['file:///tmp/feed.xml'],
            ["\0feed.xml"]
        ];
    }

    public function testRejectsNonXmlExtension(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new FeedPath())->validate(
            $this->directory . '/feed.php'
        );
    }

    public function testRejectsMissingDirectory(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new FeedPath())->validate(
            $this->directory . '/missing/feed.xml'
        );
    }

    public function testRejectsDirectoryAsFeed(): void
    {
        $path = $this->directory . '/feed.xml';

        mkdir($path);

        $this->expectException(InvalidArgumentException::class);

        (new FeedPath())->validate($path);
    }

    public function testRejectsFeedSymlink(): void
    {
        $target = $this->directory . '/target.xml';
        $path = $this->directory . '/feed.xml';

        file_put_contents($target, '<Products/>');
        symlink($target, $path);

        $this->expectException(InvalidArgumentException::class);

        (new FeedPath())->validate($path);
    }

    public function testRejectsLockSymlink(): void
    {
        $target = $this->directory . '/target';
        $path = $this->directory . '/feed.xml';

        file_put_contents($target, '');
        symlink($target, $path . '.lock');

        $this->expectException(InvalidArgumentException::class);

        (new FeedPath())->validate($path);
    }

    public function testRejectsDanglingSymlink(): void
    {
        $path = $this->directory . '/feed.xml';

        symlink($this->directory . '/missing.xml', $path);

        $this->expectException(InvalidArgumentException::class);

        (new FeedPath())->validate($path);
    }

    public function testRejectsPublicRoot(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new FeedPath())->validate(
            $this->directory . '/feed.xml',
            [$this->directory]
        );
    }

    public function testRejectsPublicSubdirectory(): void
    {
        $directory = $this->directory . '/uploads';

        mkdir($directory);

        $this->expectException(InvalidArgumentException::class);

        (new FeedPath())->validate(
            $directory . '/feed.xml',
            [$this->directory]
        );
    }

    public function testAcceptsPrivateDirectory(): void
    {
        $public = $this->directory . '/public';
        $private = $this->directory . '/private';

        mkdir($public);
        mkdir($private);

        self::assertSame(
            realpath($private) . '/feed.xml',
            (new FeedPath())->validate(
                $private . '/feed.xml',
                [$public]
            )
        );
    }

    public function testAcceptsSimilarDirectoryPrefix(): void
    {
        $public = $this->directory . '/web';
        $private = $this->directory . '/web-private';

        mkdir($public);
        mkdir($private);

        self::assertSame(
            realpath($private) . '/feed.xml',
            (new FeedPath())->validate(
                $private . '/feed.xml',
                [$public]
            )
        );
    }

    public function testRejectsSymlinkIntoPublicDirectory(): void
    {
        $public = $this->directory . '/public';
        $alias = $this->directory . '/alias';

        mkdir($public);
        symlink($public, $alias);

        $this->expectException(InvalidArgumentException::class);

        (new FeedPath())->validate(
            $alias . '/feed.xml',
            [$public]
        );
    }

    public function testRejectsUnresolvablePublicRoot(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new FeedPath())->validate(
            $this->directory . '/feed.xml',
            [$this->directory . '/missing']
        );
    }
}
