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
        $file = new LocalFile();

        $file->inspectIfExists($path);

        $previousMask = umask(0077);

        try {
            $handle = @fopen($path, 'c+b');
        } finally {
            umask($previousMask);
        }

        if ($handle === false) {
            throw new RuntimeException(
                'Unable to open feed lock file.'
            );
        }

        $acquired = false;

        try {
            $file->verify($handle, $path);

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

            $file->verify($handle, $path);

            return $operation();
        } finally {
            if ($acquired) {
                flock($handle, LOCK_UN);
            }

            fclose($handle);
        }
    }
}
