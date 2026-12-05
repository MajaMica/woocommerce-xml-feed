<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Admin;

use Throwable;
use ZenCode\CommerceFeed\Scheduling\FeedScheduler;
use ZenCode\CommerceFeed\Xml\PublishedFeedReader;

final class FeedAdmin
{
    private const PAGE = 'xml-price-preview';
    private const ACTION = 'zencode_generate_feed';
    private const CAPABILITY = 'manage_woocommerce';

    public function __construct(
        private readonly FeedScheduler $scheduler,
        private readonly string $path,
        private readonly PublishedFeedReader $reader = new PublishedFeedReader()
    ) {
    }

    public function register(): void
    {
        add_action('admin_menu', [$this, 'registerMenu']);

        add_action(
            'admin_post_' . self::ACTION,
            [$this, 'generate']
        );
    }

    public function registerMenu(): void
    {
        add_submenu_page(
            'woocommerce',
            'XML Feed',
            'XML Feed',
            self::CAPABILITY,
            self::PAGE,
            [$this, 'render']
        );
    }

    public function generate(): void
    {
        $this->authorize();

        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            wp_die(
                'Method not allowed.',
                '',
                ['response' => 405]
            );
        }

        check_admin_referer(self::ACTION);

        try {
            if (trim($this->path) === '') {
                throw new \RuntimeException(
                    'Feed storage path is not configured.'
                );
            }

            $this->scheduler->enqueue();
            $status = 'success';
        } catch (Throwable $exception) {
            error_log(
                'Commerce Feed generation failed: '
                . $exception->getMessage()
            );

            $status = 'error';
        }

        wp_safe_redirect(
            add_query_arg(
                [
                    'page' => self::PAGE,
                    'feed_status' => $status,
                ],
                admin_url('admin.php')
            )
        );

        exit;
    }

    public function render(): void
    {
        $this->authorize();

        clearstatcache(true, $this->path);

        $available = is_file($this->path)
            && is_readable($this->path);

        $size = $available
            ? filesize($this->path)
            : false;

        $modified = $available
            ? filemtime($this->path)
            : false;

        $available = $available
            && $size !== false
            && $size > 0;

        $url = add_query_arg(
            'xml',
            'customexport',
            home_url('/')
        );

        echo '<div class="wrap">';
        echo '<h1>WooCommerce XML Feed</h1>';

        $this->renderNotice();

        echo '<table class="widefat striped" style="max-width:800px">';
        echo '<tbody>';

        $this->renderRow(
            'Status',
            $available ? 'Available' : 'Unavailable'
        );

        $this->renderRow(
            'Last publication',
            $modified !== false
                ? (wp_date('Y-m-d H:i:s', $modified) ?: 'Unavailable')
                : 'Not published'
        );

        $this->renderRow(
            'File size',
            $available ? (size_format($size, 2) ?: '—') : '—'
        );

        $this->renderRow('Feed URL', $url);

        echo '</tbody></table>';

        echo '<form method="post" action="'
            . esc_url(admin_url('admin-post.php'))
            . '" style="margin:20px 0">';

        echo '<input type="hidden" name="action" value="'
            . esc_attr(self::ACTION)
            . '">';

        wp_nonce_field(self::ACTION);

        echo '<button type="submit" class="button button-primary">';
        echo 'Generate feed</button> ';

        if ($available) {
            echo '<a class="button" href="'
                . esc_url($url)
                . '" target="_blank" rel="noopener noreferrer">';
            echo 'View XML feed</a>';
        }

        echo '</form>';

        if ($available) {
            $this->renderPreview();
        }

        echo '</div>';
    }

    private function renderPreview(): void
    {
        echo '<h2>Published price preview</h2>';
        echo '<p>First 50 products from the published XML document.</p>';

        try {
            $products = $this->reader->preview($this->path);
        } catch (Throwable $exception) {
            error_log(
                'Commerce Feed preview failed: '
                . $exception->getMessage()
            );

            echo '<p>Unable to read the published feed.</p>';

            return;
        }

        echo '<table class="widefat striped">';
        echo '<thead><tr>';
        echo '<th>Product Name</th>';
        echo '<th>SKU</th>';
        echo '<th>Published Price</th>';
        echo '</tr></thead><tbody>';

        foreach ($products as $product) {
            echo '<tr>';
            echo '<td>' . esc_html($product['Name']) . '</td>';
            echo '<td>' . esc_html($product['SKU']) . '</td>';
            echo '<td>' . esc_html($product['ProdajnaCena']) . '</td>';
            echo '</tr>';
        }

        if ($products === []) {
            echo '<tr><td colspan="3">No published products.</td></tr>';
        }

        echo '</tbody></table>';
    }

    private function renderRow(
        string $label,
        string $value
    ): void {
        echo '<tr>';
        echo '<th scope="row">' . esc_html($label) . '</th>';
        echo '<td>' . esc_html($value) . '</td>';
        echo '</tr>';
    }

    private function renderNotice(): void
    {
        $status = $_GET['feed_status'] ?? '';

        if ($status === 'success') {
            echo '<div class="notice notice-success is-dismissible">';
            echo '<p>Feed generation requested. Refresh this page to check the published document.</p></div>';
        }

        if ($status === 'error') {
            echo '<div class="notice notice-error is-dismissible">';
            echo '<p>Unable to schedule feed generation. Check the server log.</p>';
            echo '</div>';
        }
    }

    private function authorize(): void
    {
        if (!current_user_can(self::CAPABILITY)) {
            wp_die(
                'Access denied.',
                '',
                ['response' => 403]
            );
        }
    }
}
