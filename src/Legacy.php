<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// ========== 1. POMOĆNE FUNKCIJE ZA XML ==========

/**
 * Clean raw text for XML: remove HTML tags, decode entities, trim whitespace.
 */
function woo_xml_clean_raw( $string ) {
    return (new \ZenCode\CommerceFeed\Support\TextNormalizer())->normalize($string);
}

/**
 * Escape string for XML 1.0 content.
 */
function woo_xml_escape( $string ) {
    $raw = woo_xml_clean_raw( $string );
    return htmlspecialchars( $raw, ENT_XML1 | ENT_COMPAT, 'UTF-8' );
}

/**
 * Parse dimensions from short description (universal).
 * Supports: "Dim:45x35x60cm", "45 x 35 x 22", "Š:90 cm D:18 cm V:35 cm"
 */
function woo_parse_dimensions_from_short_desc( $short ) {
    return (new \ZenCode\CommerceFeed\Product\DimensionParser())->parse($short);
}

// ========== 3. ADMIN PREGLED XML CIJENA ==========
add_action( 'admin_menu', function() {
    add_submenu_page(
        'woocommerce',
        'XML Prices',
        'XML Prices',
        'manage_woocommerce',
        'xml-price-preview',
        'woo_xml_price_preview_page'
    );
} );

function woo_xml_price_preview_page() {
    $decimal_formatter = new \ZenCode\CommerceFeed\Pricing\DecimalFormatter();

    echo '<div class="wrap"><h1>XML Price Preview</h1>';
    echo '<p>Prices included in the XML feed (<a href="?xml=customexport" target="_blank">View XML Feed</a>).</p>';

    $csv_special_prices = (new \ZenCode\CommerceFeed\Pricing\CsvPriceProvider())->load('');

    $repository = new \ZenCode\CommerceFeed\Infrastructure\WooCommerce\ProductRepository();

    echo '<table class="widefat fixed striped">';
    echo '<thead><tr><th>Product Name</th><th>SKU</th><th>XML Price (RSD)</th></tr></thead><tbody>';

    $pricing_engine = new \ZenCode\CommerceFeed\Pricing\PricingEngine(
        \ZenCode\CommerceFeed\Pricing\PricingPolicy::legacy()
    );

    foreach ($repository->products() as $product) {
        $id = $product->get_id();
        $sku = $product->get_sku();

        $title = get_post_field( 'post_title', $id );

        $final_price = $pricing_engine->calculate(
            (string) $product->get_regular_price(),
            (string) $product->get_sale_price(),
            $csv_special_prices[$sku] ?? null
        );

        // Optional discount (example)
        // if ( has_term( 'example-category', 'product_cat', $id ) && $brand === 'EXAMPLE_BRAND' ) {
        //     $final_price = round( $final_price * 0.95, 2 );
        // }

        echo '<tr>';
        echo '<td>' . esc_html( $title ) . '</td>';
        echo '<td>' . esc_html( $sku ) . '</td>';
        echo '<td><strong>' . esc_html( $decimal_formatter->format($final_price) ) . ' RSD</strong></td>';
        echo '</tr>';
    }

    echo '</tbody></table>';
    echo '</div>';
}
