<?php
/**
 * WCLVC_Settings
 *
 * Adds a "Live Viewer Count" sub-section under
 * WooCommerce → Settings → Products.
 *
 * Registered settings:
 *   wclvc_message      (string)  – Message template; use {count} as placeholder.
 *   wclvc_min_display  (int)     – Minimum viewer count before the badge is shown.
 */

defined( 'ABSPATH' ) || exit;

class WCLVC_Settings {

    /**
     * Section identifier used by WooCommerce's settings API.
     */
    private const SECTION_ID = 'wclvc';

    /**
     * Default minimum viewer count to display the badge.
     */
    private const DEFAULT_MIN_DISPLAY = 2;

    // ─────────────────────────────────────────
    // Static helpers (consumed by other classes)
    // ─────────────────────────────────────────

    /**
     * Returns the admin-configured minimum viewer count threshold.
     * Falls back to DEFAULT_MIN_DISPLAY if the option has not been saved yet.
     */
    public static function get_min_display(): int {
        return (int) get_option( 'wclvc_min_display', self::DEFAULT_MIN_DISPLAY );
    }

    /**
     * Returns the admin-configured message template.
     * Falls back to the default translatable string.
     */
    public static function get_message(): string {
        return (string) get_option(
            'wclvc_message',
            apply_filters(
                'wclvc_default_message',
                __( '{count} people are viewing this right now', 'wc-live-viewer-count' )
            )
        );
    }

    /**
     * Substitutes {count} in the message template and sanitises for output.
     */
    public static function format_message( int $count ): string {
        return esc_html( str_replace( '{count}', (string) $count, self::get_message() ) );
    }

    // ─────────────────────────────────────────
    // Hooks
    // ─────────────────────────────────────────

    /**
     * Register WordPress / WooCommerce hooks.
     */
    public function register_hooks(): void {
        add_filter( 'woocommerce_get_sections_products', [ $this, 'add_section' ] );
        add_filter( 'woocommerce_get_settings_products', [ $this, 'get_settings' ], 10, 2 );
    }

    /**
     * Appends our section to the Products settings tab navigation.
     *
     * @param  array<string, string> $sections
     * @return array<string, string>
     */
    public function add_section( array $sections ): array {
        $sections[ self::SECTION_ID ] = __( 'Live Viewer Count', 'wc-live-viewer-count' );
        return $sections;
    }

    /**
     * Returns the settings fields when our section is active.
     *
     * @param  array  $settings
     * @param  string $current_section
     * @return array
     */
    public function get_settings( array $settings, string $current_section ): array {
        if ( $current_section !== self::SECTION_ID ) {
            return $settings;
        }

        return $this->build_fields();
    }

    // ─────────────────────────────────────────
    // Private helpers
    // ─────────────────────────────────────────

    /**
     * Defines the settings fields for our section.
     */
    private function build_fields(): array {
        return [
            // Section header
            [
                'title' => __( 'Live Viewer Count Settings', 'wc-live-viewer-count' ),
                'type'  => 'title',
                'desc'  => __( 'Customise how the live viewer count badge appears on product pages.', 'wc-live-viewer-count' ),
                'id'    => 'wclvc_section_start',
            ],

            // Message template
            [
                'title'    => __( 'Viewer Message', 'wc-live-viewer-count' ),
                'desc'     => __( 'Use <code>{count}</code> as the placeholder for the live viewer number. Example: <em>{count} people are viewing this right now</em>.', 'wc-live-viewer-count' ),
                'id'       => 'wclvc_message',
                'type'     => 'text',
                'default'  => apply_filters(
                    'wclvc_default_message',
                    __( '{count} people are viewing this right now', 'wc-live-viewer-count' )
                ),
                'css'      => 'min-width: 420px;',
                'desc_tip' => false,
            ],

            // Minimum display threshold
            [
                'title'             => __( 'Minimum Viewers to Display', 'wc-live-viewer-count' ),
                'desc'              => __( 'Hide the badge when the viewer count is below this number. Set to <code>1</code> to always show it.', 'wc-live-viewer-count' ),
                'id'                => 'wclvc_min_display',
                'type'              => 'number',
                'default'           => self::DEFAULT_MIN_DISPLAY,
                'css'               => 'width: 80px;',
                'desc_tip'          => false,
                'custom_attributes' => [
                    'min'  => 1,
                    'step' => 1,
                ],
            ],

            // Section footer
            [
                'type' => 'sectionend',
                'id'   => 'wclvc_section_end',
            ],
        ];
    }
}
