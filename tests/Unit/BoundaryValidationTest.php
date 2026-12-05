<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use ZenCode\CommerceFeed\Product\AttributeResolver;
use ZenCode\CommerceFeed\Storage\LocalFile;

final class BoundaryValidationTest extends TestCase
{
    public function testRejectsArrayAttribute(): void
    {
        $resolver = new AttributeResolver(
            static fn () => []
        );

        self::assertSame(
            ['brand' => '', 'color' => '', 'size' => ''],
            $resolver->resolve(1, static fn () => ['invalid'])
        );
    }

    public function testRejectsObjectAttribute(): void
    {
        $resolver = new AttributeResolver(
            static fn () => []
        );

        self::assertSame(
            ['brand' => '', 'color' => '', 'size' => ''],
            $resolver->resolve(1, static fn () => new \stdClass())
        );
    }

    public function testRejectsInvalidBrandValue(): void
    {
        $resolver = new AttributeResolver(
            static fn () => [['invalid']]
        );

        self::assertSame(
            ['brand' => '', 'color' => 'Black', 'size' => 'Black'],
            $resolver->resolve(1, static fn () => 'Black')
        );
    }

    public function testPreservesNumericAttributes(): void
    {
        $resolver = new AttributeResolver(
            static fn () => ['Zen Brand']
        );

        self::assertSame(
            ['brand' => 'Zen Brand', 'color' => '42', 'size' => '42'],
            $resolver->resolve(1, static fn () => 42)
        );
    }

    public function testRejectsInvalidFileHandle(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid local file stream.');

        (new LocalFile())->verify(null, '/tmp/feed.xml');
    }

    public function testRejectsClosedFileHandle(): void
    {
        $handle = fopen('php://memory', 'w+b');

        self::assertIsResource($handle);

        fclose($handle);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid local file stream.');

        (new LocalFile())->verify($handle, '/tmp/feed.xml');
    }
}
