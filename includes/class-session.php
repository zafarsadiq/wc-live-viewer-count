<?php
/**
 * WCLVC_Session
 *
 * Responsible for:
 *  - Setting and reading a lightweight first-party cookie that gives
 *    every visitor — guest or logged-in — a stable, unique browser token.
 *  - Resolving a unique visitor identifier from that cookie for all users.
 *
 * Using a cookie for everyone (instead of falling back to the WP user ID
 * for logged-in users) means a single user opening multiple tabs or
 * browsers is counted as separate viewers, which more accurately reflects
 * the number of active browser sessions on a product page.
 *
 * Cookie details
 * ──────────────
 *  Name     : wclvc_visitor
 *  Value    : 32-character cryptographically random hex token
 *  Lifetime : 30 days (rolling — refreshed on every page load)
 *  Flags    : HttpOnly, SameSite=Lax, Secure (when site uses HTTPS)
 */

defined( 'ABSPATH' ) || exit;

class WCLVC_Session {

    /** Cookie name. */
    private const COOKIE_NAME = 'wclvc_visitor';

    /** Cookie lifetime in seconds (30 days). */
    private const COOKIE_TTL = 30 * DAY_IN_SECONDS;

    /** Cached token for the current request. */
    private ?string $token = null;

    // ─────────────────────────────────────────
    // Hooks
    // ─────────────────────────────────────────

    /**
     * Register WordPress hooks.
     */
    public function register_hooks(): void {
        // 'init' fires early enough to set cookies before any output,
        // and runs for all users on all pages.
        add_action( 'init', [ $this, 'maybe_set_cookie' ] );
    }

    /**
     * Sets (or refreshes) the visitor cookie for all users on every page load.
     * The cookie is the single source of truth for visitor identity —
     * login status is intentionally ignored here.
     */
    public function maybe_set_cookie(): void {
        $token = $this->get_or_create_token();
        $this->write_cookie( $token );
    }

    // ─────────────────────────────────────────
    // Public API
    // ─────────────────────────────────────────

    /**
     * Returns a unique string identifier for the current browser session.
     *
     * Always returns "c_{cookie_token}" regardless of login status,
     * so each browser tab/window is counted independently.
     *
     * Returns null only in the rare edge case where no cookie exists and
     * headers have already been sent (e.g. REST/cron context).
     */
    public function get_visitor_id(): ?string {
        $token = $this->get_or_create_token();
        return $token ? 'c_' . $token : null;
    }

    // ─────────────────────────────────────────
    // Private helpers
    // ─────────────────────────────────────────

    /**
     * Returns the current visitor token, reading from:
     *  1. In-memory cache (same request, avoids re-reading $_COOKIE)
     *  2. Existing cookie sent by the browser
     *  3. Freshly generated token (first visit or invalid cookie)
     */
    private function get_or_create_token(): ?string {
        if ( $this->token !== null ) {
            return $this->token;
        }

        // Read and validate existing cookie
        if ( ! empty( $_COOKIE[ self::COOKIE_NAME ] ) ) {
            $raw = sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE_NAME ] ) );
            if ( $this->is_valid_token( $raw ) ) {
                $this->token = $raw;
                return $this->token;
            }
        }

        // Generate a fresh token for new or invalid cookies
        $this->token = $this->generate_token();

        return $this->token;
    }

    /**
     * Writes the visitor cookie to the browser.
     * Skips silently if headers have already been sent.
     */
    private function write_cookie( string $token ): void {
        if ( headers_sent() ) {
            return;
        }

        $expires = time() + self::COOKIE_TTL;
        $secure  = is_ssl();
        $path    = COOKIEPATH ?: '/';
        $domain  = COOKIE_DOMAIN ?: '';

        // PHP 7.3+ array-options signature — required to set SameSite natively.
        setcookie( self::COOKIE_NAME, $token, [
            'expires'  => $expires,
            'path'     => $path,
            'domain'   => $domain,
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ] );

        // Populate $_COOKIE immediately so the token is readable
        // within the same request without waiting for the next page load.
        $_COOKIE[ self::COOKIE_NAME ] = $token;
    }

    /**
     * Generates a cryptographically random 32-character hex token.
     */
    private function generate_token(): string {
        try {
            return bin2hex( random_bytes( 16 ) );
        } catch ( \Exception $e ) {
            // Fallback for environments where random_bytes() is unavailable
            return md5( uniqid( (string) mt_rand(), true ) );
        }
    }

    /**
     * Validates that a token is exactly 32 lowercase hex characters.
     * Rejects tampered or injected values before use.
     */
    private function is_valid_token( string $value ): bool {
        return (bool) preg_match( '/^[0-9a-f]{32}$/', $value );
    }
}
