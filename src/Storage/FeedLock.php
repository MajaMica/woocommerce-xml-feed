<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Storage;

use Closure;
use RuntimeException;

final class FeedLock
{
    public function execute(
        string $path,
        Closure $operation
    ): mixed {
        $handle = @fopen($path, 'c+b');

        if ($handle === false) {
            throw new RuntimeException(
                'Unable to open feed lock file.'
            );
        }

        $acquired = false;

        try {
            $wouldBlock = 0;

            $acquired = flock(
                $handle,
                LOCK_EX | LOCK_NB,
                $wouldBlock
            );

            if (!$acquired) {
                if ($wouldBlock === 1) {
                    throw new FeedLockException(
                        'Feed generation is already running.'
                    );
                }

                throw new RuntimeException(
                    'Unable to acquire feed lock.'
                );
            }

            return $operation();
        } finally {
            if ($acquired) {
                flock($handle, LOCK_UN);
            }

            fclose($handle);
        }
    }
}
