# Gliffen Newsletter Popup

A lightweight WordPress plugin that adds a popup modal containing its own widget area. Put a mailing-list signup form (or anything else) in the **Newsletter Popup** widget area, and the plugin handles showing it.

The plugin is only responsible for:

- the modal (open/close, overlay, Esc key, focus handling, scroll lock)
- the **Newsletter Popup** widget area
- the settings page (auto trigger, delay, cookie length)

The form itself, and whatever service it submits to, sits outside the plugin.

## Setup

1. Install and activate the plugin.
2. Go to **Appearance → Widgets** and add your signup form to the **Newsletter Popup** area.
3. Go to **Settings → Newsletter Popup** to configure auto triggering.

The popup's markup, CSS and JS only load on the site when the widget area has content.

## Settings

| Setting | Description |
| --- | --- |
| Open on page load | Automatically open the popup on page load. |
| Delay (seconds) | How long after page load before it opens. `0` = immediately. |
| Don't show again for (days) | Once auto-opened, the `gnp_popup_seen` cookie stops it auto-opening again for this many days. `0` = until the browser closes. |

Manual triggers ignore the cookie.

## Opening the popup manually

- **Link:** any link to `#popup-trigger` opens the popup, e.g. `<a href="#popup-trigger">Join our newsletter</a>`. This works for block editor buttons and links, and for menu items (a Custom Link with the URL `#popup-trigger`).
- **URL:** loading any page with `#popup-trigger` on the end opens the popup, e.g. `https://example.com/#popup-trigger`.
- **JavaScript:** `window.GliffenPopup.open()`, `window.GliffenPopup.close()`, `window.GliffenPopup.isOpen()`.
- **Events:** `gnp:open` and `gnp:close` fire on `document`.
- **Close buttons:** any element inside the popup with `data-gnp-close` closes it.

## Styling

Override the CSS variables from your theme:

```css
.gnp-popup {
	--gnp-max-width: 560px;
	--gnp-bg: #ffffff;
	--gnp-color: inherit;
	--gnp-radius: 8px;
	--gnp-padding: 40px 32px 32px;
	--gnp-overlay: rgba(0, 0, 0, 0.6);
	--gnp-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
	--gnp-close-color: #333333;
	--gnp-z-index: 999999;
	--gnp-duration: 250ms;
}
```

Main classes: `.gnp-popup`, `.gnp-popup__overlay`, `.gnp-popup__dialog`, `.gnp-popup__close`, `.gnp-popup__content`, `.gnp-widget`, `.gnp-widget-title`. While open, `html` gets the class `gnp-popup-open`.

## Filters

- `gnp_should_load` (bool): whether the popup loads on the current request. Use it to turn the popup off on certain pages.
- `gnp_dialog_label` (string): the dialog's accessible label (default "Newsletter signup").

```php
// Example: don't load the popup on the checkout page
add_filter( 'gnp_should_load', function ( $load ) {
	return is_page( 'checkout' ) ? false : $load;
} );
```

## Updates (GitHub, not wordpress.org)

Updates come from this repo's GitHub releases (`inc/class-update-checker.php`), the same way as the Gliffen WebP Converter plugin. Sites check every 12 hours and show the update in **Dashboard → Updates** like any other plugin.

### Releasing a new version

1. Bump the version in **both** places in `gliffen-newsletter-popup.php`:
   - the `Version:` header
   - `define( 'GNP_VERSION', '…' );`
2. Commit and push to `main`.
3. Tag and push the tag:
   ```bash
   git tag v1.0.1
   git push origin v1.0.1
   ```
4. The **Build and Upload WordPress Plugin ZIP** GitHub Action checks that the tag matches both version numbers, builds `Gliffen-Newsletter-Popup.zip` (with a `Gliffen-Newsletter-Popup/` folder inside) and attaches it to a GitHub release.

To force a site to check right away, delete the `gnp_github_release_info` transient (or call `GNP_Update_Checker::clear_cache()`).

If the repo is ever made private, add `define( 'GNP_GITHUB_TOKEN', '…' );` to each site's `wp-config.php`.

## Install folder

Install the plugin in `wp-content/plugins/Gliffen-Newsletter-Popup/`. The release zip already uses this folder name.
