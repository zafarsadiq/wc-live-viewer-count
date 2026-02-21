<?php
/**
 * WCLVC_Frontend
 *
 * Handles all front-end concerns:
 *  - Enqueuing the WordPress Heartbeat script on all pages.
 *  - Rendering the badge server-side on page load (no extra HTTP request).
 *  - Attaching ongoing Heartbeat event listeners via inline JS for live updates.
 *  - Registering the badge CSS.
 */

defined( 'ABSPATH' ) || exit;

class WCLVC_Frontend {

    /** @var WCLVC_Session */
    private WCLVC_Session $session;

    /** @var WCLVC_Tracker */
    private WCLVC_Tracker $tracker;

    public function __construct( WCLVC_Session $session, WCLVC_Tracker $tracker ) {
        $this->session = $session;
        $this->tracker = $tracker;
    }

    /**
     * Register WordPress hooks.
     */
    public function register_hooks(): void {
        add_action( 'wp_enqueue_scripts',                    [ $this, 'enqueue_assets' ] );
        add_action( 'woocommerce_before_add_to_cart_button', [ $this, 'render_badge' ] );
    }

    // ─────────────────────────────────────────
    // Hook callbacks
    // ─────────────────────────────────────────

    /**
     * Enqueues heartbeat.js and attaches our inline JS + CSS on all front-end pages.
     */
    public function enqueue_assets(): void {
        // heartbeat.js ships with WordPress but is only auto-loaded on admin
        // pages — request it explicitly for the front end.
        wp_enqueue_script( 'heartbeat' );
        wp_add_inline_script( 'heartbeat', $this->get_inline_script() );

        // Badge styles piggyback on WooCommerce's stylesheet handle
        wp_add_inline_style( 'woocommerce-general', $this->get_inline_css() );
    }

    /**
     * Registers the current visitor, computes the live count, and renders
     * the badge directly into the page HTML — no AJAX call needed on load.
     *
     * The badge is shown/hidden based on the server-side count right away,
     * then kept up-to-date by the Heartbeat API thereafter.
     */
    public function render_badge(): void {
        $product_id = (int) get_the_ID();
        $visitor_id = $this->session->get_visitor_id();

        // Register the visitor and get the current count.
        // Falls back to a read-only count if no visitor ID is available.
        $count = $visitor_id
            ? $this->tracker->record_visit( $product_id, $visitor_id )
            : $this->tracker->get_count( $product_id );

        $show    = $count >= WCLVC_Settings::get_min_display();
        $message = WCLVC_Settings::format_message( $count );
        $display = $show ? 'flex' : 'none';

        $eye_svg = '<svg class="wclvc-eye" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" '
            . 'width="16" height="16" fill="none" stroke="currentColor" '
            . 'stroke-width="2" stroke-linecap="round" stroke-linejoin="round" '
            . 'aria-hidden="true" focusable="false">'
            . '<path d="M1 12S5 4 12 4s11 8 11 8-4 8-11 8S1 12 1 12z"/>'
            . '<circle cx="12" cy="12" r="3"/>'
            . '</svg>';

        echo '<p id="wclvc-badge" aria-live="polite" style="display:' . esc_attr( $display ) . ';align-items:center;gap:6px;">'
            . $eye_svg
            . '<span id="wclvc-message">' . esc_html( $message ) . '</span>'
            . '</p>';
    }

    // ─────────────────────────────────────────
    // Private helpers
    // ─────────────────────────────────────────

    /**
     * Returns inline JS that keeps the badge live via the Heartbeat API.
     * The initial state is already rendered by render_badge(); JS only
     * handles subsequent updates.
     */
    private function get_inline_script(): string {
        $product_id = (int) get_the_ID();

        return <<<JS
(function (\$) {
    var productId = {$product_id};

    /**
     * Update the badge element from a Heartbeat response payload.
     * Payload shape: { show: bool, message: string }
     */
    function updateBadge( payload ) {
        var badge   = document.getElementById('wclvc-badge');
        var msgSpan = document.getElementById('wclvc-message');
        if ( ! badge || ! msgSpan ) return;

        msgSpan.textContent = payload.message;
        badge.style.display = payload.show ? 'flex' : 'none';
    }

    // Attach product ID to every outgoing Heartbeat tick
    \$(document).on('heartbeat-send', function ( e, data ) {
        data.wclvc_product_id = productId;
    });

    // Refresh the badge on every Heartbeat response
    \$(document).on('heartbeat-tick', function ( e, data ) {
        if ( data.wclvc ) {
            updateBadge( data.wclvc );
        }
    });
}(jQuery));
JS;
    }

    /**
     * Returns inline CSS for the viewer-count badge.
     */
    private function get_inline_css(): string {
        return '
#wclvc-badge {
    margin-bottom: 12px;
    font-size: 0.875em;
    color: #555;
    line-height: 1.4;
}
.wclvc-eye {
    flex-shrink: 0;
    color: #e04040;
}';
    }
}
