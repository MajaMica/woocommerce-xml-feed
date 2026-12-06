<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Tests\Unit\Infrastructure\WooCommerce;

use PHPUnit\Framework\TestCase;
use ZenCode\CommerceFeed\Configuration\FeedConfiguration;
use ZenCode\CommerceFeed\Infrastructure\WooCommerce\RuntimeCacheManager;

final class RuntimeCacheManagerTest extends TestCase
{
    public function testReleasesSupportedRuntimeCache(): void
    {
        $calls = 0;

        $manager = new RuntimeCacheManager(
            supports: static fn (): bool => true,
            flush: static function () use (&$calls): bool {
                $calls++;

                return true;
            }
        );

        $manager->release();
        $manager->release();

        self::assertSame(2, $calls);
    }

    public function testDisabledOptimizationDoesNotAccessCache(): void
    {
        $checks = 0;
        $calls = 0;

        $manager = new RuntimeCacheManager(
            enabled: false,
            supports: static function () use (&$checks): bool {
                $checks++;

                return true;
            },
            flush: static function () use (&$calls): bool {
                $calls++;

                return true;
            }
        );

        $manager->release();

        self::assertSame(0, $checks);
        self::assertSame(0, $calls);
    }

    public function testUnsupportedRuntimeCacheIsNotFlushed(): void
    {
        $calls = 0;

        $manager = new RuntimeCacheManager(
            supports: static fn (): bool => false,
            flush: static function () use (&$calls): bool {
                $calls++;

                return true;
            }
        );

        $manager->release();
        $manager->release();

        self::assertSame(0, $calls);
    }

    public function testFailedFlushDisablesFurtherAttempts(): void
    {
        $calls = 0;

        $manager = new RuntimeCacheManager(
            supports: static fn (): bool => true,
            flush: static function () use (&$calls): bool {
                $calls++;

                return false;
            }
        );

        $manager->release();
        $manager->release();
        $manager->release();

        self::assertSame(1, $calls);
    }

    public function testSupportIsCheckedOnlyOnce(): void
    {
        $checks = 0;

        $manager = new RuntimeCacheManager(
            supports: static function () use (&$checks): bool {
                $checks++;

                return true;
            },
            flush: static fn (): bool => true
        );

        $manager->release();
        $manager->release();

        self::assertSame(1, $checks);
    }

    public function testDefaultConfigurationEnablesOptimization(): void
    {
        self::assertTrue(
            (new FeedConfiguration())->releaseRuntimeCache
        );
    }

    public function testLegacyConfigurationEnablesOptimization(): void
    {
        self::assertTrue(
            FeedConfiguration::legacy()->releaseRuntimeCache
        );
    }

    public function testConfigurationAllowsOptOut(): void
    {
        self::assertFalse(
            (new FeedConfiguration(
                releaseRuntimeCache: false
            ))->releaseRuntimeCache
        );
    }
}
