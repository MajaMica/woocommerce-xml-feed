<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed;

use ZenCode\CommerceFeed\Admin\FeedAdmin;
use ZenCode\CommerceFeed\Configuration\FeedConfiguration;
use ZenCode\CommerceFeed\Feed\FeedManager;
use ZenCode\CommerceFeed\Http\FeedEndpoint;
use ZenCode\CommerceFeed\Scheduling\FeedScheduler;
use ZenCode\CommerceFeed\Scheduling\ProductChangeListener;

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

        $configuration = apply_filters(
            'zencode_commerce_feed_configuration',
            FeedConfiguration::legacy()
        );

        if (!$configuration instanceof FeedConfiguration) {
            error_log('Commerce Feed: invalid feed configuration.');
            return;
        }

        $manager = new FeedManager(
            $configuration,
            $path
        );

        $interval = defined('ZENCODE_COMMERCE_FEED_INTERVAL')
            ? (int) constant('ZENCODE_COMMERCE_FEED_INTERVAL')
            : 3600;

        $changeDelay = defined('ZENCODE_COMMERCE_FEED_CHANGE_DELAY')
            ? (int) constant('ZENCODE_COMMERCE_FEED_CHANGE_DELAY')
            : 60;

        $scheduler = new FeedScheduler(
            $manager,
            max(60, $interval),
            changeDelay: max(1, $changeDelay)
        );

        if (trim($path) !== '') {
            $scheduler->register();

            (new ProductChangeListener(
                $scheduler->requestRefresh(...)
            ))->register();
        }

        (new FeedEndpoint($path))->register();

        (new FeedAdmin(
            $scheduler,
            $path
        ))->register();
    }
}
