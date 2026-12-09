<?php
/**
 * Plugin Name: Fitgear Custom Plugin
 * Description: Custom post types, ACF hooks & WPGraphQL extensions for FitgearShop.
 * Version: 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

require_once plugin_dir_path(__FILE__) . 'includes/graphql-product-brand-mutations.php';
require_once plugin_dir_path(__FILE__) . 'includes/graphql-product-brand-where.php';
require_once plugin_dir_path(__FILE__) . 'includes/graphql-product-brand-id-type.php';