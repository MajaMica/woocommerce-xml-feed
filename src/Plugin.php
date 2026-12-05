<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed;

use ZenCode\CommerceFeed\Admin\FeedAdmin;
use ZenCode\CommerceFeed\Configuration\FeedConfiguration;
use ZenCode\CommerceFeed\Feed\FeedManager;
use ZenCode\CommerceFeed\Http\FeedEndpoint;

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

        (new FeedEndpoint($path))->register();

        (new FeedAdmin(
            $manager,
            $path
        ))->register();
    }
}
