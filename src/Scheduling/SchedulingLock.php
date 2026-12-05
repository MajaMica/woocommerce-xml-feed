<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Scheduling;

use Closure;
use RuntimeException;

final class SchedulingLock
{
    public function execute(Closure $operation): mixed
    {
        global $wpdb;

        if (!$wpdb instanceof \wpdb) {
            throw new RuntimeException(
                'WordPress database connection is unavailable.'
            );
        }

        $name = hash(
            'sha256',
            DB_NAME . ':' . $wpdb->options . ':commerce-feed-scheduling'
        );

        $acquired = $wpdb->get_var(
            $wpdb->prepare(
                'SELECT GET_LOCK(%s, %d)',
                $name,
                5
            )
        );

        if ($acquired !== '1') {
            throw new RuntimeException(
                'Unable to acquire feed scheduling lock.'
            );
        }

        try {
            return $operation();
        } finally {
            $wpdb->get_var(
                $wpdb->prepare(
                    'SELECT RELEASE_LOCK(%s)',
                    $name
                )
            );
        }
    }
}
