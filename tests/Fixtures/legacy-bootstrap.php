<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__DIR__, 2) . '/');
}

if (!function_exists('add_action')) {
    function add_action(...$args): void
    {
    }
}

if (!function_exists('wp_strip_all_tags')) {
    function wp_strip_all_tags($text, $remove_breaks = false): string
    {
        $text = preg_replace(
            '@<(script|style)[^>]*?>.*?</\1>@si',
            '',
            $text
        );

        $text = strip_tags($text);

        if ($remove_breaks) {
            $text = preg_replace('/[\r\n\t ]+/', ' ', $text);
        }

        return trim($text);
    }
}

require_once dirname(__DIR__, 2) . '/src/Legacy.php';
