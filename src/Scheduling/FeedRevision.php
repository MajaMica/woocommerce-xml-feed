<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Scheduling;

use RuntimeException;

final class FeedRevision
{
    private const OPTION = 'zencode_commerce_feed_revision';

    public function current(): int
    {
        global $wpdb;

        $value = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT option_value
                 FROM {$wpdb->options}
                 WHERE option_name = %s",
                self::OPTION
            )
        );

        if ($wpdb->last_error !== '') {
            throw new RuntimeException(
                'Unable to read feed revision.'
            );
        }

        return (int) $value;
    }

    public function increment(): void
    {
        global $wpdb;

        $result = $wpdb->query(
            $wpdb->prepare(
                "INSERT INTO {$wpdb->options}
                    (option_name, option_value, autoload)
                 VALUES (%s, '1', 'no')
                 ON DUPLICATE KEY UPDATE
                    option_value =
                    CAST(option_value AS UNSIGNED) + 1",
                self::OPTION
            )
        );

        if ($result === false) {
            throw new RuntimeException(
                'Unable to increment feed revision.'
            );
        }
    }
}
