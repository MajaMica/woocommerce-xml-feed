<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed;

use ZenCode\CommerceFeed\Admin\FeedAdmin;
use ZenCode\CommerceFeed\Configuration\FeedConfiguration;
use ZenCode\CommerceFeed\Feed\FeedManager;
use ZenCode\CommerceFeed\Http\FeedEndpoint;
use ZenCode\CommerceFeed\Scheduling\FeedScheduler;

final class Plugin
{
    private static bool $booted = false;

    public static function boot(): void
    {
        if (self::$booted || !class_exists(\WooCommerce::class)) {
            return;
        }

        self::$booted = true;

        $path = defined('ZENCODE_COMMERCE_FEED_PATH')
            ? (string) constant('ZENCODE_COMMERCE_FEED_PATH')
            : '';

        $configuration = FeedConfiguration::legacy();

        $manager = new FeedManager(
            $configuration,
            $path
        );

        $interval = defined('ZENCODE_COMMERCE_FEED_INTERVAL')
            ? (int) constant('ZENCODE_COMMERCE_FEED_INTERVAL')
            : 3600;

        $scheduler = new FeedScheduler(
            $manager,
            max(60, $interval)
        );

        if (trim($path) !== '') {
            $scheduler->register();
        }

        (new FeedEndpoint($path))->register();

        (new FeedAdmin(
            $scheduler,
            $path
        ))->register();
    }
}
