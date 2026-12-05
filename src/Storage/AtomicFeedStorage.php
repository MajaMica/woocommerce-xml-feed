<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Storage;

use Closure;
use InvalidArgumentException;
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

        $validator = new FeedPath();

        try {
            $destination = $validator->validate($destination);
        } catch (InvalidArgumentException $exception) {
            throw new RuntimeException(
                'Invalid feed destination.',
                0,
                $exception
            );
        }

        $directory = dirname($destination);

        if (!is_writable($directory)) {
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
            if (realpath(dirname($temporary)) !== $directory) {
                throw new RuntimeException(
                    'Temporary feed file is outside the destination directory.'
                );
            }

            $initial = $this->inspect($temporary);

            $generate($temporary);

            clearstatcache(true, $temporary);

            if (@lstat($temporary) === false) {
                throw new RuntimeException(
                    'Generated feed file is empty or missing.'
                );
            }

            $generated = $this->inspect($temporary);

            if (
                $initial['dev'] !== $generated['dev']
                || $initial['ino'] !== $generated['ino']
            ) {
                throw new RuntimeException(
                    'Temporary feed file identity changed.'
                );
            }

            if ($generated['size'] <= 0) {
                throw new RuntimeException(
                    'Generated feed file is empty or missing.'
                );
            }

            try {
                $validated = $validator->validate($destination);
            } catch (InvalidArgumentException $exception) {
                throw new RuntimeException(
                    'Unable to publish feed file.',
                    0,
                    $exception
                );
            }

            if ($validated !== $destination) {
                throw new RuntimeException(
                    'Feed destination changed during generation.'
                );
            }

            if (!@rename($temporary, $destination)) {
                throw new RuntimeException(
                    'Unable to publish feed file.'
                );
            }
        } finally {
            clearstatcache(true, $temporary);

            if (is_link($temporary) || is_file($temporary)) {
                if (!@unlink($temporary)) {
                    error_log(
                        'Unable to remove temporary feed file.'
                    );
                }
            }
        }
    }

    /** @return array<int|string, int> */
    private function inspect(string $path): array
    {
        $stat = (new LocalFile())->inspect($path);

        if (($stat['mode'] & 0077) !== 0) {
            throw new RuntimeException(
                'Temporary feed file permissions are not private.'
            );
        }

        return $stat;
    }
}
