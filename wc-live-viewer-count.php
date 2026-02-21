<?php
/**
 * Plugin Name: WC Live Viewer Count
 * Plugin URI:  https://example.com
 * Description: Shows the live number of viewers on WooCommerce product pages using session-based tracking and the WordPress Heartbeat API.
 * Version:     2.0.0
 * Author:      Your Name
 * License:     GPL-2.0+
 * Text Domain: wc-live-viewer-count
 */

defined( 'ABSPATH' ) || exit;

define( 'WCLVC_VERSION', '2.0.0' );
define( 'WCLVC_DIR',     plugin_dir_path( __FILE__ ) );
define( 'WCLVC_URL',     plugin_dir_url( __FILE__ ) );

/**
 * Autoload all plugin classes from the includes/ directory.
 */
spl_autoload_register( function ( string $class ): void {
    // Only handle classes in our namespace
    if ( strpos( $class, 'WCLVC_' ) !== 0 ) {
        return;
    }

    // Convert class name to filename: WCLVC_Foo_Bar -> class-foo-bar.php
    $filename = 'class-' . strtolower( str_replace( [ 'WCLVC_', '_' ], [ '', '-' ], $class ) ) . '.php';
    $path     = WCLVC_DIR . 'includes/' . $filename;

    if ( file_exists( $path ) ) {
        require_once $path;
    }
} );

/**
 * Returns the singleton Plugin instance.
 */
function wclvc(): WCLVC_Plugin {
    return WCLVC_Plugin::instance();
}

// Kick everything off after all plugins are loaded.
add_action( 'plugins_loaded', 'wclvc' );
