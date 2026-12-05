<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Http;

final class FeedEndpoint
{
    public function __construct(
        private readonly string $path
    ) {
    }

    public function register(): void
    {
        add_action('init', [$this, 'handle']);
    }

    public function handle(): void
    {
        if (($_GET['xml'] ?? null) !== 'customexport') {
            return;
        }

        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        if (!is_string($method)) {
            $method = '';
        }

        if (!in_array($method, ['GET', 'HEAD'], true)) {
            header('Allow: GET, HEAD');
            $this->respond(405, 'Method not allowed.', $method);
        }

        clearstatcache(true, $this->path);

        if (
            $this->path === ''
            || is_link($this->path)
            || !is_file($this->path)
            || !is_readable($this->path)
        ) {
            header('Retry-After: 300');
            $this->respond(503, 'Feed temporarily unavailable.', $method);
        }

        $handle = @fopen($this->path, 'rb');

        if ($handle === false) {
            header('Retry-After: 300');
            $this->respond(503, 'Feed temporarily unavailable.', $method);
        }

        $stat = fstat($handle);

        if (
            $stat === false
            || ($stat['mode'] & 0170000) !== 0100000
            || $stat['size'] <= 0
        ) {
            fclose($handle);

            header('Retry-After: 300');
            $this->respond(503, 'Feed temporarily unavailable.', $method);
        }

        status_header(200);
        header('Content-Type: application/xml; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store');

        if ($method === 'GET') {
            try {
                if (fpassthru($handle) !== $stat['size']) {
                    error_log('Commerce Feed: incomplete published feed stream.');
                }
            } finally {
                fclose($handle);
            }
        } else {
            fclose($handle);
        }

        exit;
    }

    private function respond(
        int $status,
        string $message,
        string $method
    ): never {
        status_header($status);
        header('Content-Type: text/plain; charset=UTF-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');

        if ($method !== 'HEAD') {
            echo $message;
        }

        exit;
    }
}
