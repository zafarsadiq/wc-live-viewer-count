<?php
/**
 * WCLVC_Tracker
 *
 * Manages per-product viewer counts using WordPress transients.
 *
 * Storage format (one transient per product):
 *   transient key : "wclvc_viewers_{product_id}"
 *   transient value: array( visitor_id => last_seen_timestamp )
 *
 * Visitors whose last_seen is older than TTL_SECONDS are treated
 * as gone and are pruned on the next write.
 */

defined( 'ABSPATH' ) || exit;

class WCLVC_Tracker {

    /**
     * Seconds of inactivity before a visitor is considered gone.
     * Should be at least 2× the Heartbeat interval (default 15 s).
     */
    private const TTL_SECONDS = 90;

    /**
     * Transient key prefix.
     */
    private const KEY_PREFIX = 'wclvc_viewers_';

    // ─────────────────────────────────────────
    // Public API
    // ─────────────────────────────────────────

    /**
     * Records a heartbeat for the given visitor on the given product,
     * purges stale visitors, and returns the live viewer count.
     *
     * @param  int    $product_id  WooCommerce product post ID.
     * @param  string $visitor_id  Unique visitor identifier.
     * @return int                 Number of current viewers (after purge).
     */
    public function record_visit( int $product_id, string $visitor_id ): int {
        $viewers = $this->get_viewers( $product_id );

        // Refresh this visitor's timestamp
        $viewers[ $visitor_id ] = time();

        // Prune anyone who has gone quiet
        $viewers = $this->purge_stale( $viewers );

        $this->save_viewers( $product_id, $viewers );

        return count( $viewers );
    }

    /**
     * Returns the current viewer count for a product without modifying anything.
     *
     * @param  int $product_id
     * @return int
     */
    public function get_count( int $product_id ): int {
        $viewers = $this->purge_stale( $this->get_viewers( $product_id ) );
        return count( $viewers );
    }

    // ─────────────────────────────────────────
    // Private helpers
    // ─────────────────────────────────────────

    /**
     * Returns the transient key for a given product ID.
     */
    private function transient_key( int $product_id ): string {
        return self::KEY_PREFIX . $product_id;
    }

    /**
     * Loads the viewer array from the transient store.
     *
     * @return array<string, int>  visitor_id => timestamp
     */
    private function get_viewers( int $product_id ): array {
        $data = get_transient( $this->transient_key( $product_id ) );
        return is_array( $data ) ? $data : [];
    }

    /**
     * Persists the viewer array.
     * The transient TTL is set to 10× the visitor TTL so WordPress does
     * not auto-delete it between heartbeats; we manage expiry ourselves.
     */
    private function save_viewers( int $product_id, array $viewers ): void {
        set_transient(
            $this->transient_key( $product_id ),
            $viewers,
            self::TTL_SECONDS * 10
        );
    }

    /**
     * Returns the viewer array with stale entries removed.
     *
     * @param  array<string, int> $viewers
     * @return array<string, int>
     */
    private function purge_stale( array $viewers ): array {
        $cutoff = time() - self::TTL_SECONDS;

        return array_filter(
            $viewers,
            fn( int $last_seen ): bool => $last_seen > $cutoff
        );
    }
}
