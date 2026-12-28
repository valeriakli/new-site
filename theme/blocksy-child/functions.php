<?php

if (! defined('WP_DEBUG')) {
    die( 'Direct access forbidden.' );
}

add_action( 'wp_enqueue_scripts', function () {
    wp_enqueue_style( 'parent-style', get_template_directory_uri() . '/style.css' );
});

/**
 * Enable lossy WebP/image compression (quality=82, strip=all) on Jetpack Photon CDN site-wide.
 */
add_filter( 'jetpack_photon_pre_args', function ( $args ) {
    if ( ! is_array( $args ) ) {
        $args = array();
    }
    if ( ! isset( $args['quality'] ) ) {
        $args['quality'] = 82;
    }
    if ( ! isset( $args['strip'] ) ) {
        $args['strip'] = 'all';
    }
    return $args;
}, 10, 1 );

/**
 * Responsive image sizing for header logo, single-product gallery, and archive cards.
 */
add_filter( 'wp_get_attachment_image_attributes', function ( $attr, $attachment, $size ) {
    if ( is_admin() || ! ( $attachment instanceof WP_Post ) ) {
        return $attr;
    }

    $att_id = (int) $attachment->ID;
    $class  = isset( $attr['class'] ) ? (string) $attr['class'] : '';

    // 1. Site logo (1024x1024 rendered at ~111x111 on desktop)
    if ( $att_id === 1164 || strpos( $class, 'default-logo' ) !== false ) {
        $attr['sizes']   = '(max-width: 689px) 80px, 111px';
        $attr['loading'] = 'eager';
        if ( ! empty( $attr['src'] ) && strpos( $attr['src'], 'i0.wp.com' ) !== false ) {
            $attr['src']    = preg_replace( '/\?.*$/', '?fit=222%2C222&quality=82&strip=all&ssl=1', $attr['src'] );
            $attr['width']  = '222';
            $attr['height'] = '222';
        }
        return $attr;
    }

    // 2. Single-product main & gallery images (rendered at ~494x494 on desktop, ~92vw on mobile)
    if (
        function_exists( 'is_product' ) &&
        is_product() &&
        isset( $attr['sizes'] ) &&
        $attr['sizes'] === '(max-width: 600px) 100vw, 600px'
    ) {
        $attr['sizes'] = '(max-width: 689px) 92vw, 500px';
        if ( $att_id === (int) get_post_thumbnail_id() && ( ! isset( $attr['loading'] ) || $attr['loading'] !== 'lazy' ) ) {
            $attr['fetchpriority'] = 'high';
            $attr['loading']       = 'eager';
        }
        return $attr;
    }

    // 3. WooCommerce product archive cards (rendered ~260-280px wide on desktop)
    if (
        $size === 'woocommerce_archive_thumbnail' ||
        $size === 'woocommerce_thumbnail' ||
        ( isset( $attr['sizes'] ) && $attr['sizes'] === '(max-width: 500px) 100vw, 500px' )
    ) {
        $attr['sizes'] = '(max-width: 689px) 48vw, (max-width: 999px) 32vw, 280px';
    }

    return $attr;
}, 999, 3 );

/**
 * Reserve space for WOOF mobile filter button on catalog archives so it does not shift layout.
 */
add_action( 'woocommerce_archive_description', function () {
    if ( is_admin() ) {
        return;
    }
    if (
        ( function_exists( 'is_shop' ) && is_shop() ) ||
        ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) ||
        is_tax( 'pwb-brand' )
    ) {
        echo '<div class="woof_show_mobile_filter_container"></div>';
    }
}, 25 );

/**
 * Font fallback metrics and WOOF mobile container / icon sizing to prevent CLS.
 */
add_action( 'wp_head', function () {
    if ( is_admin() ) {
        return;
    }
    ?>
<style id="prof-cls-fix">
@font-face{font-family:'Montserrat Fallback';src:local('Arial'),local('Roboto'),local('Helvetica Neue');size-adjust:112%;ascent-override:86%;descent-override:22%;line-gap-override:0%}
html:root{--theme-font-family:'Montserrat','Montserrat Fallback',sans-serif;--theme-button-font-family:'Montserrat','Montserrat Fallback',sans-serif}
.woof_show_mobile_filter_container{display:none}
@media (max-width:999.98px){body:has(.woof_show_mobile_filter) .woof_show_mobile_filter_container{display:flex;align-items:center;min-height:36px}}
.woof_show_mobile_filter img,.woof_hide_mobile_filter img{width:30px;height:30px;aspect-ratio:1/1;object-fit:contain}
</style>
    <?php
}, 5 );

/**
 * Dequeue unused CSS bloat site-wide, on non-Elementor single product pages, and on WooCommerce archives.
 */
add_action( 'wp_enqueue_scripts', function () {
    if ( is_admin() || isset( $_GET['elementor-preview'] ) ) {
        return;
    }

    $global_unused = array(
        'mediaelement',
        'wp-mediaelement',
        'jetpack-block-podcast-episode',
        'jetpack-block-paypal-payment-buttons',
        'wp-block-code',
        'gravatar-enhanced-patterns-shared',
        'gravatar-enhanced-patterns-edit',
        'gravatar-enhanced-patterns-view',
    );
    foreach ( $global_unused as $handle ) {
        wp_dequeue_style( $handle );
        wp_deregister_style( $handle );
    }

    if (
        function_exists( 'is_product' ) &&
        is_product() &&
        get_post_meta( get_queried_object_id(), '_elementor_edit_mode', true ) !== 'builder'
    ) {
        $product_unused = array(
            'wpr-addons-css',
            'wpr-text-animations-css',
            'font-awesome-5-all',
            'ct-elementor-styles',
            'ct-elementor-woocommerce-styles',
            'jetpack-forms-layout',
            'aioseo/css/src/vue/standalone/blocks/table-of-contents/global.scss',
            'woof',
            'chosen-drop-down',
            'icheck-jquery-color-flat',
            'icheck-jquery-color-square',
            'icheck-jquery-color-minimal',
            'woof_by_author_html_items',
            'woof_by_instock_html_items',
            'woof_by_onsales_html_items',
            'woof_label_html_items',
            'woof_select_radio_check_html_items',
            'woof_sd_html_items_checkbox',
            'woof_sd_html_items_radio',
            'woof_sd_html_items_switcher',
            'woof_sd_html_items_color',
            'woof_sd_html_items_tooltip',
            'woof_sd_html_items_front',
            'woof-switcher23',
        );
        foreach ( $product_unused as $handle ) {
            wp_dequeue_style( $handle );
        }
    } elseif (
        (
            ( function_exists( 'is_shop' ) && is_shop() ) ||
            ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) ||
            is_tax( 'pwb-brand' )
        ) &&
        get_post_meta( get_queried_object_id(), '_elementor_edit_mode', true ) !== 'builder'
    ) {
        $archive_unused = array(
            'wpr-addons-css',
            'wpr-text-animations-css',
            'font-awesome-5-all',
            'ct-elementor-styles',
            'ct-elementor-woocommerce-styles',
            'jetpack-carousel',
            'jetpack-forms-layout',
            'jetpack-swiper-library',
            'tiled-gallery',
            'aioseo/css/src/vue/standalone/blocks/table-of-contents/global.scss',
            'wcml-dropdown-0',
            'icheck-jquery-color-minimal',
            'icheck-jquery-color-flat',
            'ion.range-slider',
            'chosen-drop-down',
            'woof_by_author_html_items',
            'woof_by_instock_html_items',
            'woof_by_onsales_html_items',
            'woof_label_html_items',
            'woof_select_radio_check_html_items',
            'woof_sd_html_items_checkbox',
            'woof_sd_html_items_radio',
            'woof_sd_html_items_switcher',
            'woof_sd_html_items_color',
            'woof_sd_html_items_tooltip',
            'woof_sd_html_items_front',
            'woof-front-builder-css',
            'woof-slideout-tab-css',
            'woof-slideout-css',
            'woof_tooltip-css',
            'woof_tooltip-css-noir',
        );
        foreach ( $archive_unused as $handle ) {
            wp_dequeue_style( $handle );
        }
    }
}, 999 );

/**
 * Remove unused preconnect hints (c0.wp.com and fonts.gstatic.com).
 */
add_filter( 'wp_resource_hints', function ( $urls, $relation_type ) {
    if ( 'preconnect' !== $relation_type || ! is_array( $urls ) ) {
        return $urls;
    }
    return array_values( array_filter( $urls, function ( $item ) {
        $href = is_array( $item ) ? ( $item['href'] ?? '' ) : (string) $item;
        return strpos( $href, 'c0.wp.com' ) === false && strpos( $href, 'fonts.gstatic.com' ) === false;
    } ) );
}, 999, 2 );

add_filter( 'autoptimize_html_after_minify', function ( $html ) {
    if ( ! is_string( $html ) || $html === '' ) {
        return $html;
    }
    $html = preg_replace( '#<link\b[^>]*rel=["\']preconnect["\'][^>]*href=["\'][^"\']*(?:c0\.wp\.com|fonts\.gstatic\.com)[^"\']*["\'][^>]*>\s*#i', '', $html );
    $html = preg_replace( '#<link\b[^>]*href=["\'][^"\']*(?:c0\.wp\.com|fonts\.gstatic\.com)[^"\']*["\'][^>]*rel=["\']preconnect["\'][^>]*>\s*#i', '', $html );

    // Add explicit 30x30 dimensions to WOOF mobile filter open/close icons to prevent Lighthouse sizing warnings and CLS
    $html = preg_replace_callback(
        '#(<div\b[^>]*class=["\'][^"\']*\bwoof_(?:show|hide)_mobile_filter\b[^"\']*["\'][^>]*>\s*<img\b)([^>]*>)#i',
        function ( $m ) {
            if ( stripos( $m[2], 'width=' ) === false ) {
                return $m[1] . ' width="30" height="30" decoding="async"' . $m[2];
            }
            return $m[0];
        },
        $html
    );

    return $html;
}, 99 );
