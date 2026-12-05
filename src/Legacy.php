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
