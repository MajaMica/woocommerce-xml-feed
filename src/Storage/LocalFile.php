<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Storage;

use RuntimeException;

final class LocalFile
{
    public function validatePath(string $path): void
    {
        if (
            $path === ''
            || !str_starts_with($path, '/')
            || str_contains($path, '://')
            || preg_match('/[\x00-\x1F\x7F]/', $path) === 1
        ) {
            throw new RuntimeException(
                'Invalid local filesystem path.'
            );
        }
    }

    public function inspect(string $path): array
    {
        $stat = $this->inspectIfExists($path);

        if ($stat === null) {
            throw new RuntimeException(
                'Local file does not exist.'
            );
        }

        return $stat;
    }

    public function inspectIfExists(string $path): ?array
    {
        $this->validatePath($path);

        clearstatcache(true, $path);

        $stat = @lstat($path);

        if ($stat === false) {
            return null;
        }

        if (
            ($stat['mode'] & 0170000) !== 0100000
            || $stat['nlink'] !== 1
        ) {
            throw new RuntimeException(
                'Invalid local file.'
            );
        }

        return $stat;
    }

    public function verify(
        mixed $handle,
        string $path
    ): array {
        $current = $this->inspect($path);
        $opened = fstat($handle);

        if (
            $opened === false
            || ($opened['mode'] & 0170000) !== 0100000
            || $opened['nlink'] !== 1
            || $opened['dev'] !== $current['dev']
            || $opened['ino'] !== $current['ino']
        ) {
            throw new RuntimeException(
                'Local file integrity check failed.'
            );
        }

        return $opened;
    }
}
