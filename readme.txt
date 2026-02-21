=== WC Live Viewer Count ===
Contributors:      yourwordpressusername
Tags:              woocommerce, live viewers, product page, social proof, urgency
Requires at least: 6.0
Tested up to:      6.7
Requires PHP:      7.4
Stable tag:        2.0.0
License:           GPL-2.0+
License URI:       https://www.gnu.org/licenses/gpl-2.0.html

Show a live viewer count on WooCommerce product pages to build social proof and encourage purchases.

== Description ==

**WC Live Viewer Count** displays a real-time badge on your WooCommerce product pages showing how many people are currently viewing that product. The urgency this creates is a proven way to reduce hesitation and increase conversions.

= How It Works =

When a visitor lands on a product page, the plugin registers their browser session using a lightweight first-party cookie (`wclvc_visitor`). The viewer count is rendered directly into the page HTML on load — no delay, no spinner. The count then stays fresh automatically using the WordPress Heartbeat API, which pings the server every ~15 seconds without any custom polling loop.

Viewer sessions expire automatically after 90 seconds of inactivity, so the count always reflects genuinely active visitors.

= Key Features =

* **Instant display** — the count is rendered server-side on page load, so there is no flash of empty content.
* **No external services** — everything runs on your own server using WordPress core APIs.
* **Heartbeat API** — piggybacks on WordPress's built-in real-time communication layer; no custom AJAX polling required.
* **First-party cookie tracking** — a secure, HttpOnly, SameSite=Lax cookie identifies each browser session. Works for both guests and logged-in users.
* **Configurable message** — set your own message template with a `{count}` placeholder from the WooCommerce settings panel.
* **Configurable minimum threshold** — hide the badge until the viewer count reaches a number you choose (default: 2), so visitors never see "1 person viewing."
* **SVG eye icon** — a clean, theme-neutral eye icon sits beside the message with no image dependencies.
* **Lightweight** — no JavaScript libraries beyond jQuery (already loaded by WooCommerce), no extra database tables, no cron jobs.
* **Object-oriented codebase** — cleanly separated classes for session handling, tracking, Heartbeat integration, front-end output, and settings.

= Privacy =

The plugin sets a first-party cookie (`wclvc_visitor`) containing a random 32-character token. No personally identifiable information is stored. The cookie expires after 30 days. You should mention this cookie in your site's privacy policy and cookie notice.

== Installation ==

1. Upload the `wc-live-viewer-count` folder to the `/wp-content/plugins/` directory, or install directly through the WordPress Plugins screen.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. Make sure WooCommerce is installed and active.
4. Go to **WooCommerce → Settings → Products → Live Viewer Count** to configure the message and minimum display threshold.

== Configuration ==

Navigate to **WooCommerce → Settings → Products → Live Viewer Count**.

= Viewer Message =

The text shown beside the eye icon on product pages. Use `{count}` anywhere in the message as the placeholder for the live viewer number.

**Examples:**
* `{count} people are viewing this right now`
* `Hurry! {count} others are looking at this item`
* `🔥 {count} shoppers have this open`

= Minimum Viewers to Display =

The badge is hidden when the viewer count is below this number. The default is `2`, which prevents the current visitor from seeing "1 person viewing" (themselves). Set it to `1` to always show the badge.

== Frequently Asked Questions ==

= Does this work with page caching? =

Yes. The initial badge state is rendered server-side, but the viewer count itself is stored in WordPress transients (not in the full-page HTML cache). On a cached page, the badge will show the count from the moment the page was cached. It self-corrects on the first Heartbeat tick (~15 seconds after load). For fully accurate counts on cached pages, exclude product pages from full-page caching, or use object caching (Redis/Memcached) which transients already use automatically when available.

= Does it count bots or crawlers? =

The cookie is only set once WordPress's `init` hook runs and a browser processes the `Set-Cookie` header. Most bots do not store cookies, so they will not be counted. However, sophisticated crawlers that accept cookies may be counted. The 90-second session TTL limits any inflated counts to a short window.

= Can I change the refresh interval? =

The plugin uses the default WordPress Heartbeat interval (~15 seconds). You can adjust this site-wide using the `heartbeat_settings` filter, or with a plugin such as **Heartbeat Control**. Shortening the interval increases server load; lengthening it reduces accuracy.

= Does it work with logged-in users? =

Yes. Logged-in users receive the same first-party cookie as guests, so each browser tab is counted as an independent session. This is intentional — it more accurately reflects the number of active browser windows on a product, rather than collapsing all of a user's tabs into one entry.

= Is it compatible with multisite? =

The plugin has not been tested on WordPress Multisite. It may work, but use it at your own risk on multisite installations.

= Where is the viewer data stored? =

Viewer sessions are stored as WordPress transients (one per product ID). No custom database tables are created. On sites with Redis or Memcached configured, transients are stored in-memory for maximum performance.

= Will this slow down my site? =

The plugin adds one transient read and one transient write per Heartbeat tick per active product page. On high-traffic stores, enabling object caching (Redis/Memcached) is strongly recommended to keep these operations fast.

== Screenshots ==

1. The live viewer badge displayed above the Add to Cart button on a product page.
2. The settings panel under WooCommerce → Settings → Products → Live Viewer Count.

== Changelog ==

= 2.0.0 =
* Refactored into a fully object-oriented, multi-file architecture.
* Replaced custom AJAX polling with the WordPress Heartbeat API.
* Replaced WooCommerce session dependency with a dedicated first-party cookie.
* Cookie now set for all users (guests and logged-in) for accurate per-tab counting.
* Initial viewer count now rendered server-side in PHP — no page-load AJAX call.
* Added SVG eye icon to the badge.
* Added "Minimum Viewers to Display" setting to WooCommerce settings panel.
* Moved message formatting helpers to a centralised `WCLVC_Settings` class.

= 1.1.0 =
* Replaced custom `setInterval` AJAX polling with the WordPress Heartbeat API.
* Removed manual nonce handling — Heartbeat API manages its own authentication.

= 1.0.0 =
* Initial release.
* Session-based viewer tracking using WooCommerce session cookies.
* Custom AJAX polling every 30 seconds.
* Configurable message template with `{count}` placeholder.
* WooCommerce settings integration under Products tab.

== Upgrade Notice ==

= 2.0.0 =
Major rewrite. The plugin now uses its own first-party cookie instead of the WooCommerce session. Existing viewer counts stored in transients are forward-compatible and will be purged naturally as sessions expire.
