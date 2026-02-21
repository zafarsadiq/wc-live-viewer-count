# WC Live Viewer Count

A lightweight WooCommerce plugin that displays a live viewer count on product pages to build social proof and encourage purchases.

## How It Works

When a visitor lands on a product page, the plugin registers their browser session using a secure first-party cookie (`wclvc_visitor`). The viewer count is rendered directly into the page HTML on load — no delay, no spinner, no extra HTTP request. The count then refreshes automatically every ~15 seconds using the **WordPress Heartbeat API**.

Viewer sessions expire after 90 seconds of inactivity, so the count always reflects genuinely active visitors.

## Features

- **Instant display** — count is rendered server-side in PHP on page load
- **WordPress Heartbeat API** — no custom polling loop or extra AJAX endpoints
- **First-party cookie tracking** — secure, `HttpOnly`, `SameSite=Lax` cookie for both guests and logged-in users; each browser tab counted independently
- **Configurable message** — set your own template with a `{count}` placeholder
- **Configurable minimum threshold** — hide the badge until a minimum viewer count is reached
- **SVG eye icon** — no image dependencies
- **No external services** — everything runs on your own server
- **No custom database tables** — viewer sessions stored as WordPress transients

## Requirements

- WordPress 6.0+
- WooCommerce 7.0+
- PHP 7.4+

## Installation

1. Clone or download this repository into your `wp-content/plugins/` directory:
   ```bash
   git clone https://github.com/yourusername/wc-live-viewer-count.git
   ```
2. Activate the plugin from the **Plugins** screen in WordPress.
3. Go to **WooCommerce → Settings → Products → Live Viewer Count** to configure.

## Configuration

Navigate to **WooCommerce → Settings → Products → Live Viewer Count**.

| Setting | Description | Default |
|---|---|---|
| **Viewer Message** | Message shown on the product page. Use `{count}` as the placeholder. | `{count} people are viewing this right now` |
| **Minimum Viewers to Display** | Badge is hidden below this count. Set to `1` to always show. | `2` |

## File Structure

```
wc-live-viewer-count/
├── wc-live-viewer-count.php   # Plugin entry point, constants, autoloader
├── readme.txt                 # WordPress.org readme
└── includes/
    ├── class-plugin.php       # Singleton bootstrap, dependency wiring
    ├── class-session.php      # Cookie-based visitor ID resolution
    ├── class-tracker.php      # Transient read/write, session expiry
    ├── class-heartbeat.php    # WordPress Heartbeat API handler
    ├── class-frontend.php     # Asset enqueuing, badge rendering
    └── class-settings.php     # WooCommerce settings panel
```

## Architecture

The plugin follows a service-oriented OOP design. Each class has a single responsibility and is wired together in `WCLVC_Plugin` via constructor injection.

```
WCLVC_Plugin (singleton)
├── WCLVC_Session    → resolves visitor ID from cookie
├── WCLVC_Tracker    → manages viewer counts in transients
├── WCLVC_Heartbeat  → handles Heartbeat API ticks (depends on Session + Tracker)
├── WCLVC_Frontend   → renders badge + enqueues assets (depends on Session + Tracker)
└── WCLVC_Settings   → WooCommerce settings panel + static helpers
```

**Page load flow:**
1. `WCLVC_Session` sets/reads the `wclvc_visitor` cookie on `init`
2. `WCLVC_Frontend::render_badge()` calls `WCLVC_Tracker::record_visit()` and renders the count directly into the HTML
3. JS attaches the product ID to every Heartbeat tick via `heartbeat-send`
4. `WCLVC_Heartbeat::handle_tick()` updates the transient and returns fresh data
5. JS receives the response via `heartbeat-tick` and updates the badge

## Caching Compatibility

Viewer counts are stored in WordPress transients. On sites with **Redis** or **Memcached** configured, transients are stored in-memory automatically for maximum performance.

On sites with **full-page caching** (e.g. WP Rocket, W3 Total Cache), the initial badge state will reflect the count from when the page was cached. It self-corrects on the first Heartbeat tick (~15 seconds after load). For real-time accuracy on cached pages, exclude product pages from full-page caching.

## Privacy

The plugin sets a first-party cookie (`wclvc_visitor`) containing a cryptographically random 32-character token. No personally identifiable information is stored. The cookie expires after 30 days and is refreshed on every page load.

You should mention this cookie in your site's **privacy policy** and **cookie consent notice**.

## Changelog

### 2.0.0
- Refactored into a fully object-oriented, multi-file architecture
- Replaced custom AJAX polling with the WordPress Heartbeat API
- Replaced WooCommerce session dependency with a dedicated first-party cookie
- Cookie now set for all users (guests and logged-in) for accurate per-tab counting
- Initial viewer count rendered server-side in PHP — no page-load AJAX call
- Added SVG eye icon to the badge
- Added "Minimum Viewers to Display" setting
- Centralised message formatting in `WCLVC_Settings`

### 1.1.0
- Replaced custom `setInterval` AJAX polling with the WordPress Heartbeat API
- Removed manual nonce handling

### 1.0.0
- Initial release

## License

GPL-2.0+. See [LICENSE](LICENSE) for details.
