<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Storage;

use Closure;
use RuntimeException;

final class AtomicFeedStorage
{
    public function publish(
        string $destination,
        Closure $generate
    ): void {
        $directory = dirname($destination);

        if (!is_dir($directory) || !is_writable($directory)) {
            throw new RuntimeException(
                'Feed directory is not writable.'
            );
        }

        $temporary = @tempnam($directory, '.feed-');

        if ($temporary === false) {
            throw new RuntimeException(
                'Unable to create temporary feed file.'
            );
        }

        try {
            if (realpath(dirname($temporary)) !== realpath($directory)) {
                throw new RuntimeException(
                    'Temporary feed file is outside the destination directory.'
                );
            }

            $generate($temporary);

            clearstatcache(true, $temporary);

            $size = is_file($temporary)
                ? filesize($temporary)
                : false;

            if ($size === false || $size === 0) {
                throw new RuntimeException(
                    'Generated feed file is empty or missing.'
                );
            }

            if (!@rename($temporary, $destination)) {
                throw new RuntimeException(
                    'Unable to publish feed file.'
                );
            }
        } finally {
            if (is_file($temporary)) {
                if (!@unlink($temporary)) {
                    error_log(
                        'Unable to remove temporary feed file.'
                    );
                }
            }
        }
    }
}
