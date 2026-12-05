<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Storage;

use InvalidArgumentException;
use RuntimeException;

final class FeedPath
{
    /** @param array<array-key, mixed> $publicRoots */
    public function validate(
        string $path,
        array $publicRoots = []
    ): string
    {
        $file = new LocalFile();

        try {
            $file->validatePath($path);
        } catch (RuntimeException $exception) {
            throw new InvalidArgumentException(
                'Feed path must be an absolute local filesystem path.',
                0,
                $exception
            );
        }

        if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'xml') {
            throw new InvalidArgumentException(
                'Feed path must point to an XML file.'
            );
        }

        $directory = realpath(dirname($path));

        if ($directory === false || !is_dir($directory)) {
            throw new InvalidArgumentException(
                'Feed storage directory does not exist.'
            );
        }

        foreach ($publicRoots as $publicRoot) {
            if (!is_string($publicRoot) || $publicRoot === '') {
                throw new InvalidArgumentException(
                    'Invalid public root configuration.'
                );
            }

            $root = realpath($publicRoot);

            if ($root === false || !is_dir($root)) {
                throw new InvalidArgumentException(
                    'Unable to resolve public root directory.'
                );
            }

            if (
                $directory === $root
                || str_starts_with(
                    $directory,
                    rtrim($root, '/') . '/'
                )
            ) {
                throw new InvalidArgumentException(
                    'Feed storage must be outside public directories.'
                );
            }
        }

        $resolved = rtrim($directory, '/') . '/' . basename($path);

        foreach ([$resolved, $resolved . '.lock'] as $candidate) {
            try {
                $file->inspectIfExists($candidate);
            } catch (RuntimeException $exception) {
                throw new InvalidArgumentException(
                    'Feed and lock paths must point to regular files without additional links.',
                    0,
                    $exception
                );
            }
        }

        return $resolved;
    }
}
