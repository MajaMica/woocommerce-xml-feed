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

    $pricing_engine = new \ZenCode\CommerceFeed\Pricing\PricingEngine(
        \ZenCode\CommerceFeed\Pricing\PricingPolicy::legacy()
    );

    $image_resolver = new \ZenCode\CommerceFeed\Product\ImageResolver(
        static function (int $attachment_id): string|false {
            $image = wp_get_attachment_image_src($attachment_id, 'full');

            return $image ? $image[0] : false;
        }
    );

    $attribute_resolver = new \ZenCode\CommerceFeed\Product\AttributeResolver(
        static function (int $product_id, string $taxonomy): array {
            $terms = wp_get_post_terms(
                $product_id,
                $taxonomy,
                ['fields' => 'names']
            );

            return is_wp_error($terms) ? [] : $terms;
        }
    );

    $category_mapper = static fn (\WP_Term $term): array => [
        'id' => (int) $term->term_id,
        'name' => $term->name,
        'parent' => (int) $term->parent,
    ];

    $category_resolver = new \ZenCode\CommerceFeed\Product\CategoryResolver(
        static function (int $term_id) use ($category_mapper): ?array {
            $term = get_term($term_id, 'product_cat');

            return $term instanceof \WP_Term
                ? $category_mapper($term)
                : null;
        },
        \ZenCode\CommerceFeed\Product\CategoryMode::Legacy
    );

    $dimension_resolver = new \ZenCode\CommerceFeed\Product\DimensionResolver();

    $stock_resolver = new \ZenCode\CommerceFeed\Product\StockResolver(
        \ZenCode\CommerceFeed\Product\StockPolicy::legacy()
    );

    foreach ( $products as $id ) {
        $product = wc_get_product( $id );
        if ( ! $product ) continue;

        // Apply your own product filtering logic here
        // Example: if ( ! my_custom_filter( $product ) ) continue;

        $sku = $product->get_sku();
        if ( ! $sku ) continue; // skip products without SKU

        $title       = get_post_field( 'post_title', $id );
        $description = $product->get_description();

        $attributes = $attribute_resolver->resolve(
            (int) $id,
            static fn (string $name): string => $product->get_attribute($name)
        );

        $brand = $attributes['brand'];

        $category_terms = wp_get_post_terms(
            $id,
            'product_cat',
            ['orderby' => 'name', 'order' => 'ASC']
        );

        $category_path = $category_resolver->resolve(
            is_wp_error($category_terms)
                ? []
                : array_map($category_mapper, $category_terms)
        );

        $image_urls = $image_resolver->resolve(
            (int) $product->get_image_id(),
            $product->get_gallery_image_ids()
        );

        $images_str = implode('|', $image_urls);

        $dimensions = $dimension_resolver->resolve(
            (string) $product->get_width(),
            (string) $product->get_length(),
            (string) $product->get_height(),
            (string) $product->get_weight(),
            (string) $product->get_short_description()
        );

        $width = $dimensions['width'];
        $length = $dimensions['length'];
        $height = $dimensions['height'];
        $weight = $dimensions['weight'];

        $color = $attributes['color'];
        $size = $attributes['size'];

        // Price logic: regular / sale / CSV override
        $final_price = $pricing_engine->calculate(
            (string) $product->get_regular_price(),
            (string) $product->get_sale_price(),
            $csv_special_prices[$sku] ?? null
        );

        // Optional: extra discount for specific category/brand (example)
        // if ( has_term( 'example-category', 'product_cat', $id ) && $brand === 'EXAMPLE_BRAND' ) {
        //     $final_price = round( $final_price * 0.95, 2 );
        // }

        $group_id = $id;
        $stock = $stock_resolver->resolve(
            $product->managing_stock(),
            $product->get_stock_quantity(),
            $product->get_stock_status(),
            $product->backorders_allowed()
        );

        // Output product node
        echo '<Product>' . "\n";
        echo '  <EAN>' . woo_xml_escape( get_post_meta( $id, '_alg_ean', true ) ) . '</EAN>' . "\n";
        echo '  <SKU>' . woo_xml_escape( $sku ) . '</SKU>' . "\n";
        echo '  <Name>' . woo_xml_escape( $title ) . '</Name>' . "\n";
        echo '  <Description>' . woo_xml_escape( $description ) . '</Description>' . "\n";
        echo '  <Images>' . htmlspecialchars($images_str, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</Images>' . "\n";
        echo '  <Brand>' . woo_xml_escape( $brand ) . '</Brand>' . "\n";
        echo '  <BackendCategory>' . woo_xml_escape( $category_path ) . '</BackendCategory>' . "\n";
        echo '  <NabavnaCena></NabavnaCena>' . "\n";
        echo '  <ProdajnaCena>' . woo_xml_escape( $final_price ) . '</ProdajnaCena>' . "\n";
        echo '  <TaxClass>' . woo_xml_escape( $product->get_tax_class() ) . '</TaxClass>' . "\n";
        echo '  <Width>' . woo_xml_escape( $width ) . '</Width>' . "\n";
        echo '  <Length>' . woo_xml_escape( $length ) . '</Length>' . "\n";
        echo '  <Height>' . woo_xml_escape( $height ) . '</Height>' . "\n";
        echo '  <Weight>' . woo_xml_escape( $weight ) . '</Weight>' . "\n";
        echo '  <Color>' . woo_xml_escape( $color ) . '</Color>' . "\n";
        echo '  <Size>' . woo_xml_escape( $size ) . '</Size>' . "\n";
        echo '  <GroupID>' . woo_xml_escape( $group_id ) . '</GroupID>' . "\n";
        echo '  <Lager>' . woo_xml_escape( $stock ) . '</Lager>' . "\n";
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
