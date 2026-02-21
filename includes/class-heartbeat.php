<?php
/**
 * WCLVC_Heartbeat
 *
 * Handles the server-side Heartbeat API integration for live viewer updates.
 *
 * The initial count is rendered directly into the page HTML by WCLVC_Frontend::render_badge().
 * This class is responsible only for keeping that count fresh on subsequent
 * Heartbeat ticks (~every 15 seconds) without any additional AJAX calls.
 */

defined( 'ABSPATH' ) || exit;

class WCLVC_Heartbeat {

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
        // heartbeat_received        → logged-in users
        // heartbeat_nopriv_received → guests / non-authenticated users
        add_filter( 'heartbeat_received',        [ $this, 'handle_tick' ], 10, 2 );
        add_filter( 'heartbeat_nopriv_received', [ $this, 'handle_tick' ], 10, 2 );
    }

    /**
     * Processes a Heartbeat tick that contains our product ID.
     *
     * @param  array $response  Data being sent back to the browser.
     * @param  array $data      Data received from the browser.
     * @return array            Modified $response.
     */
    public function handle_tick( array $response, array $data ): array {
        if ( empty( $data['wclvc_product_id'] ) ) {
            return $response;
        }

        $product_id = absint( $data['wclvc_product_id'] );

        if ( ! $this->is_valid_product( $product_id ) ) {
            return $response;
        }

        $visitor_id = $this->session->get_visitor_id();
        if ( ! $visitor_id ) {
            return $response;
        }

        $count = $this->tracker->record_visit( $product_id, $visitor_id );

        $response['wclvc'] = $this->build_response( $count );

        return $response;
    }

    // ─────────────────────────────────────────
    // Private helpers
    // ─────────────────────────────────────────

    /**
     * Returns true when the ID corresponds to a published WooCommerce product.
     */
    private function is_valid_product( int $product_id ): bool {
        return $product_id > 0 && get_post_type( $product_id ) === 'product';
    }

    /**
     * Builds the response payload sent back to the JS client.
     *
     * @return array{ count: int, message: string, show: bool }
     */
    private function build_response( int $count ): array {
        return [
            'count'   => $count,
            'message' => WCLVC_Settings::format_message( $count ),
            'show'    => $count >= WCLVC_Settings::get_min_display(),
        ];
    }
}
