<?php
/**
 * Plugin Name: Fitgear Custom Plugin
 * Description: Custom post types, ACF hooks & WPGraphQL extensions for FitgearShop.
 * Version: 1.1.0
 * Requires at least: 6.4
 * Requires PHP: 8.3
 * Author: FitgearShop
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

if (PHP_VERSION_ID < 80300) {
    add_action('admin_notices', static function (): void {
        echo '<div class="notice notice-error"><p><strong>Fitgear Custom Plugin</strong> yêu cầu phiên bản PHP từ <strong>8.3</strong> trở lên.</p></div>';
    });
    return;
}

spl_autoload_register(static function (string $class): void {
    $prefix   = 'Fitgear\\Cms\\';$base_dir = __DIR__ . '/src/';

    if (!str_starts_with($class,$prefix)) {
        return;
    }

    $relative_class = substr($class, strlen($prefix));$file           = $base_dir . str_replace('\\', '/', $relative_class) . '.php';

    if (is_file($file)) {
        require_once $file;
    }
});

(new \Fitgear\Cms\Plugin())->register();