<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed;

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

        require_once __DIR__ . '/Legacy.php';

        $path = defined('ZENCODE_COMMERCE_FEED_PATH')
            ? (string) constant('ZENCODE_COMMERCE_FEED_PATH')
            : '';

        (new FeedEndpoint($path))->register();
    }
}
