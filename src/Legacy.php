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

// ========== 2. XML FEED ENDPOINT ==========
add_action( 'init', function() {
    if ( ! isset( $_GET['xml'] ) || $_GET['xml'] !== 'customexport' ) {
        return;
    }

    // Clean buffers and suppress warnings
    while ( ob_get_level() ) ob_end_clean();
    error_reporting( E_ALL & ~E_NOTICE & ~E_WARNING );

    header( 'Content-Type: application/xml; charset=UTF-8' );

    $csv_special_prices = (new \ZenCode\CommerceFeed\Pricing\CsvPriceProvider())->load('');

    // Get all published product IDs
    $products = get_posts( [
        'post_type'      => 'product',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
        'fields'         => 'ids',
    ] );

    // Start XML
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<Products>' . "\n";

    $snapshot_factory = new \ZenCode\CommerceFeed\Infrastructure\WooCommerce\ProductSnapshotFactory();
    $mapper = (new \ZenCode\CommerceFeed\Infrastructure\WooCommerce\ProductMapperFactory())->create();

    foreach ($products as $id) {
        $product = wc_get_product($id);

        if (!$product) {
            continue;
        }

        $sku = $product->get_sku();

        if (!$sku) {
            continue;
        }

        $snapshot = $snapshot_factory->create($product);

        $data = $mapper->map(
            $snapshot,
            $csv_special_prices[$sku] ?? null
        );

        if ($data === null) {
            continue;
        }

        $fields = [
            'EAN' => $data->ean,
            'SKU' => $data->sku,
            'Name' => $data->name,
            'Description' => $data->description,
            'Images' => implode('|', $data->images),
            'Brand' => $data->brand,
            'BackendCategory' => $data->categoryPath,
            'NabavnaCena' => $data->purchasePrice,
            'ProdajnaCena' => $data->salePrice,
            'TaxClass' => $data->taxClass,
            'Width' => woo_xml_clean_raw($data->width),
            'Length' => woo_xml_clean_raw($data->length),
            'Height' => woo_xml_clean_raw($data->height),
            'Weight' => woo_xml_clean_raw($data->weight),
            'Color' => $data->color,
            'Size' => $data->size,
            'GroupID' => $data->groupId,
            'Lager' => $data->stock,
        ];

        echo '<Product>' . "\n";

        foreach ($fields as $tag => $value) {
            $flags = $tag === 'Images'
                ? ENT_XML1 | ENT_QUOTES
                : ENT_XML1 | ENT_COMPAT;

            echo '  <' . $tag . '>'
                . htmlspecialchars((string) $value, $flags, 'UTF-8')
                . '</' . $tag . '>' . "\n";
        }

        echo '</Product>' . "\n";
    }

    echo '</Products>';
    exit;
} );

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

    $products = get_posts( [
        'post_type'      => 'product',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
        'fields'         => 'ids',
    ] );

    echo '<table class="widefat fixed striped">';
    echo '<thead><tr><th>Product Name</th><th>SKU</th><th>XML Price (RSD)</th></tr></thead><tbody>';

    $pricing_engine = new \ZenCode\CommerceFeed\Pricing\PricingEngine(
        \ZenCode\CommerceFeed\Pricing\PricingPolicy::legacy()
    );

    foreach ( $products as $id ) {
        $product = wc_get_product( $id );
        if ( ! $product ) continue;

        // Apply same product filtering as in XML feed
        // if ( ! my_custom_filter( $product ) ) continue;

        $sku = $product->get_sku();
        if ( ! $sku ) continue;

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
