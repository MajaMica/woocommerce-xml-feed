<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed;

use ZenCode\CommerceFeed\Admin\FeedAdmin;
use ZenCode\CommerceFeed\Configuration\FeedConfiguration;
use ZenCode\CommerceFeed\Feed\FeedManager;
use ZenCode\CommerceFeed\Http\FeedEndpoint;
use ZenCode\CommerceFeed\Scheduling\FeedScheduler;
use ZenCode\CommerceFeed\Scheduling\ProductChangeListener;
use ZenCode\CommerceFeed\Storage\FeedPath;

final class Plugin
{
    private static bool $booted = false;

    public static function boot(): void
    {
        if (self::$booted || !class_exists(\WooCommerce::class)) {
            return;
        }

        self::$booted = true;

        $path = '';

        try {
            $configuredPath = defined('ZENCODE_COMMERCE_FEED_PATH')
                ? constant('ZENCODE_COMMERCE_FEED_PATH')
                : '';

            if (!is_string($configuredPath)) {
                throw new \InvalidArgumentException(
                    'Invalid feed storage path.'
                );
            }

            $publicRoots = [
                ABSPATH,
                WP_CONTENT_DIR
            ];

            $documentRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';

            if (is_string($documentRoot) && $documentRoot !== '') {
                $publicRoots[] = $documentRoot;
            }

            $path = (new FeedPath())->validate(
                $configuredPath,
                $publicRoots
            );

            $configuration = apply_filters(
                'zencode_commerce_feed_configuration',
                FeedConfiguration::legacy()
            );

            if (!$configuration instanceof FeedConfiguration) {
                throw new \InvalidArgumentException(
                    'Invalid feed configuration.'
                );
            }

            $interval = self::readIntegerConstant(
                'ZENCODE_COMMERCE_FEED_INTERVAL',
                3600
            );

            $changeDelay = self::readIntegerConstant(
                'ZENCODE_COMMERCE_FEED_CHANGE_DELAY',
                60
            );
        } catch (\Throwable $exception) {
            error_log('Commerce Feed: configuration validation failed.');

            (new FeedEndpoint(''))->register();

            return;
        }

        $manager = new FeedManager(
            $configuration,
            $path
        );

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

    private static function readIntegerConstant(
        string $name,
        int $default
    ): int {
        if (!defined($name)) {
            return $default;
        }

        $value = constant($name);

        if (is_int($value)) {
            return $value;
        }

        if (is_string($value)) {
            $integer = filter_var($value, FILTER_VALIDATE_INT);

            if (is_int($integer)) {
                return $integer;
            }
        }

        throw new \InvalidArgumentException(
            'Invalid scheduling configuration.'
        );
    }
}
