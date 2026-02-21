<?php
/**
 * WCLVC_Plugin
 *
 * Bootstraps the plugin: checks dependencies, instantiates all
 * service classes, and wires them together.
 */

defined( 'ABSPATH' ) || exit;

final class WCLVC_Plugin {

    /** @var WCLVC_Plugin|null */
    private static ?WCLVC_Plugin $instance = null;

    /** @var WCLVC_Tracker */
    public WCLVC_Tracker $tracker;

    /** @var WCLVC_Session */
    public WCLVC_Session $session;

    /** @var WCLVC_Heartbeat */
    public WCLVC_Heartbeat $heartbeat;

    /** @var WCLVC_Frontend */
    public WCLVC_Frontend $frontend;

    /** @var WCLVC_Settings */
    public WCLVC_Settings $settings;

    /**
     * Returns the singleton instance, creating it on first call.
     */
    public static function instance(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Private constructor — use ::instance().
     */
    private function __construct() {
        if ( ! $this->woocommerce_active() ) {
            add_action( 'admin_notices', [ $this, 'missing_woocommerce_notice' ] );
            return;
        }

        $this->init_services();
    }

    /**
     * Instantiate service classes and register their hooks.
     */
    private function init_services(): void {
        $this->session   = new WCLVC_Session();
        $this->tracker   = new WCLVC_Tracker();
        $this->heartbeat = new WCLVC_Heartbeat( $this->session, $this->tracker );
        $this->frontend  = new WCLVC_Frontend( $this->session, $this->tracker );
        $this->settings  = new WCLVC_Settings();

        $this->session->register_hooks();
        $this->heartbeat->register_hooks();
        $this->frontend->register_hooks();
        $this->settings->register_hooks();
    }

    /**
     * Checks whether WooCommerce is active.
     */
    private function woocommerce_active(): bool {
        return class_exists( 'WooCommerce' );
    }

    /**
     * Admin notice displayed when WooCommerce is missing.
     */
    public function missing_woocommerce_notice(): void {
        echo '<div class="notice notice-error"><p>'
            . '<strong>WC Live Viewer Count</strong> requires WooCommerce to be installed and active.'
            . '</p></div>';
    }

    /** Prevent cloning of the singleton. */
    private function __clone() {}

    /** Prevent unserialization of the singleton. */
    public function __wakeup(): void {
        throw new \RuntimeException( 'Cannot unserialize singleton.' );
    }
}
