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

        if (!$wpdb instanceof \wpdb) {
            throw new RuntimeException(
                'WordPress database connection is unavailable.'
            );
        }

        $query = $wpdb->prepare(
            'SELECT option_value
             FROM %i
             WHERE option_name = %s',
            $wpdb->options,
            self::OPTION
        );

        if ($query === null) {
            throw new RuntimeException(
                'Unable to prepare feed revision query.'
            );
        }

        $value = $wpdb->get_var($query);

        if ($wpdb->last_error !== '') {
            throw new RuntimeException(
                'Unable to read feed revision.'
            );
        }

        if ($value === null) {
            return 0;
        }

        $revision = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 0]]
        );

        if (!is_int($revision)) {
            throw new RuntimeException(
                'Invalid feed revision.'
            );
        }

        return $revision;
    }

    public function increment(): void
    {
        global $wpdb;

        if (!$wpdb instanceof \wpdb) {
            throw new RuntimeException(
                'WordPress database connection is unavailable.'
            );
        }

        $query = $wpdb->prepare(
            "INSERT INTO %i
                (option_name, option_value, autoload)
             VALUES (%s, '1', 'no')
             ON DUPLICATE KEY UPDATE
                option_value =
                CAST(option_value AS UNSIGNED) + 1",
            $wpdb->options,
            self::OPTION
        );

        if ($query === null) {
            throw new RuntimeException(
                'Unable to prepare feed revision update.'
            );
        }

        $result = $wpdb->query($query);

        if ($result === false) {
            throw new RuntimeException(
                'Unable to increment feed revision.'
            );
        }
    }
}
