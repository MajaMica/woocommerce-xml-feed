<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZenCode\CommerceFeed\Configuration\FeedConfiguration;
use ZenCode\CommerceFeed\Feed\FeedManager;

final class FeedManagerTest extends TestCase
{
    #[DataProvider('invalidPaths')]
    public function testRejectsUnconfiguredStorage(
        string $path
    ): void {
        $manager = new FeedManager(
            FeedConfiguration::legacy(),
            $path
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Feed storage path is not configured.'
        );

        $manager->generate();
    }

    public static function invalidPaths(): array
    {
        return [
            [''],
            ['   '],
            ["\t\n"],
        ];
    }
}
