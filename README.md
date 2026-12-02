# Mirrora RTL Audit

Finds right-to-left layout bugs in WordPress themes and plugins and shows you the exact CSS fix.

[![CI](https://github.com/SunnysApartment/mirrora-rtl-audit/actions/workflows/ci.yml/badge.svg)](https://github.com/SunnysApartment/mirrora-rtl-audit/actions/workflows/ci.yml)
[![WordPress.org plugin](https://img.shields.io/wordpress/plugin/v/mirrora-rtl-audit.svg?label=WordPress.org)](https://wordpress.org/plugins/mirrora-rtl-audit/)
[![License: GPL-2.0-or-later](https://img.shields.io/badge/license-GPL--2.0--or--later-blue.svg)](LICENSE)
![Requires WordPress 6.3+](https://img.shields.io/badge/WordPress-6.3%2B-21759b.svg)
![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4.svg)

## Why it exists

Arabic, Persian and Urdu sites read right to left. Most RTL bugs come from CSS written with physical directions (`left`, `right`, `margin-left`, `float: left`) that stay fixed when the page direction flips. CSS logical properties (`margin-inline-start`, `inset-inline-end`, `text-align: start`) follow the writing direction instead, so one rule works in both LTR and RTL. Mirrora RTL Audit finds the physical rules in your theme and plugins and tells you the logical replacement.

## Screenshots

![CSS scan report listing findings by severity with suggested fixes](.wordpress-org/screenshot-1.png)

![Page audit overlay highlighting RTL issues on a live page](.wordpress-org/screenshot-2.png)

## Features

**CSS scan** (Tools → Mirrora RTL Audit). Reads the `.css` files of the active theme (and parent theme) and active plugins. Each finding shows the file, line, selector, severity and a copy-ready fix. Findings are marked "covered" when WordPress will load an RTL companion stylesheet for that file (`rtl.css`, `*-rtl.css`, `*-rtl.min.css`). You can filter by severity, source or text, and export to CSV.

**Page audit** (front-end admin bar → Mirrora RTL Audit → Audit this page). A JavaScript overlay, visible only to you, that highlights live problems on the rendered page. It runs eight checks:

1. Physical text alignment: RTL text aligned with `text-align: left`.
2. Letter-spacing on Arabic text, which breaks the joins between letters.
3. Punctuation on the wrong side of Latin text or numbers inside RTL content.
4. LTR fields (email, URL, phone, number, password) without `dir="ltr"`.
5. Directional icons (arrows, chevrons) that are not mirrored.
6. Mixed-direction text: Arabic and Latin next to punctuation.
7. Arabic text falling back to a system font because the font stack is Latin-only.
8. Mixed digit systems: Western (123) and Arabic-Indic (١٢٣) digits in the same text.

**RTL preview** (admin bar → Preview site in RTL). Switches the front end to RTL for your own account only, so you can audit an LTR site. Visitors see no change.

## What it flags

Examples taken from the rules engine (`RTLD_Rules`):

| Rule | Before | Suggested fix |
| --- | --- | --- |
| `spacing` | `margin-left: 10px;` | `margin-inline-start: 10px;` |
| `text-align` | `text-align: left;` | `text-align: start;` |
| `float` | `float: left;` | `float: inline-start;` |
| `offset` | `left: 0;` | `inset-inline-start: 0;` |
| `shorthand` | `margin: 1px 2px 3px 4px;` | `margin-block: 1px 3px; margin-inline: 4px 2px;` |
| `radius-shorthand` | `border-radius: 4px 0 0 4px;` | `border-start-start-radius: 4px; border-start-end-radius: 0; border-end-end-radius: 0; border-end-start-radius: 4px;` |
| `gradient` | `linear-gradient(to right, …)` | `[dir="rtl"] .x { background: linear-gradient(to left, …); }` |
| `position-keyword` | `background-position: left center;` | `[dir="rtl"] .x { background-position: right center; }` |

Other rule ids: `border`, `radius`, `scroll`, `clear`, `direction`.

### What it deliberately ignores

- Rules already scoped by `[dir="rtl"]`, `[dir="ltr"]`, `.rtl`, `.ltr` or `:dir()`.
- Symmetric pairs such as `margin-left: auto; margin-right: auto` and `left: 0; right: 0`.
- The `left: 50%` plus `transform: translateX(-50%)` centering trick.
- Custom properties, `@font-face` and `@page`.
- Anything inside strings or comments.
- `direction: ltr` on form inputs and code.

### Known limits

- At most 600 files per scan, 1.5 MB per file, and 3000 findings stored. The report says when results are partial.
- Native CSS nesting: only leaf blocks are analyzed. Declarations in a parent rule that also contains nested rules are skipped.
- The page audit uses heuristics (icons are detected by class name, fonts by a built-in list), so expect some misses and some false alarms.
- It reads CSS files only. Inline styles, `theme.json` and block markup are not scanned yet.

## Installation

Mirrora RTL Audit is in the WordPress.org plugin directory: https://wordpress.org/plugins/mirrora-rtl-audit/

- In your WordPress admin, go to Plugins → Add New, search for "Mirrora RTL Audit", then install and activate it.

Other ways:

- Download the release zip from the GitHub Releases page and upload it at Plugins → Add New → Upload Plugin, or
- Build the zip yourself: `bash bin/build-zip.sh` writes `dist/mirrora-rtl-audit.zip`.

Requires WordPress 6.3+ and PHP 7.4+.

## Usage

1. Activate the plugin and go to Tools → Mirrora RTL Audit. Click "Scan theme and plugins".
2. Review the findings, apply the suggested fixes in your theme or child theme, and scan again.
3. On the front end, use the admin bar menu: "Preview site in RTL" if the site is LTR, then "Audit this page" to see live issues.

Mirrora RTL Audit never edits your files. You apply the fixes yourself.

## For developers

### Filters

`rtld_capability` changes the capability required to scan and use the overlay (default `manage_options`):

```php
add_filter( 'rtld_capability', function () {
	return 'edit_theme_options';
} );
```

`rtld_scan_sources` adds or removes folders to scan. Each item has `type` (`theme`, `plugin` or `custom`), `name` and `dir`:

```php
add_filter( 'rtld_scan_sources', function ( $sources ) {
	$sources[] = array(
		'type' => 'custom',
		'name' => 'Shared styles',
		'dir'  => WP_CONTENT_DIR . '/shared-styles',
	);
	return $sources;
} );
```

### Local setup

```bash
composer install
npx @wordpress/env start   # http://localhost:8888  (admin / password)
```

### Tests and lint

```bash
php tests/run.php            # rules tests, no WordPress needed
python3 tests/overlay-check.py   # page audit in headless Chromium (pip install playwright; playwright install chromium)
composer lint                # WordPress Coding Standards + PHP compatibility
```

CI runs lint, the rules tests on PHP 7.4 to 8.4, and the overlay test.

### Project layout

```
mirrora-rtl-audit.php                   bootstrap, capability filter
includes/class-rtld-rules.php    pure-PHP CSS analyzer (no WordPress calls)
includes/class-rtld-scanner.php  sources, file listing, RTL companion detection, report storage
includes/class-rtld-admin.php    Tools page and report
includes/class-rtld-overlay.php  RTL preview, admin bar menu, overlay loader
assets/js/overlay.js             page audit
tests/                           rules tests and overlay test
```

Adding a rule: add it to `RTLD_Rules::check()`, add its label in `RTLD_Admin::rule_label()`, and add a fixture line and expectation in `tests/run.php`.

## Privacy and security

- Read-only: it never writes to theme or plugin files.
- No external requests, no tracking, no remote assets.
- Admin-only: scans, the page audit and the preview require the `rtld_capability` capability, and state-changing actions use nonces.
- The last scan report and each user's toggle settings are stored in your database and removed on uninstall.

To report a vulnerability, see [SECURITY.md](SECURITY.md).

## Roadmap

Planned, not implemented:

- A WP-CLI command (`wp mirrora-rtl-audit scan`).
- Batched scanning with progress for very large sites.
- Scanning `theme.json`, block templates and inline `style=""` attributes.
- A Site Health "RTL readiness" test.
- A downloadable `rtl-overrides.css` generated from findings.
- Persian and Urdu font lists for the page audit.

## Contributing

Bug reports and pull requests are welcome. Read [CONTRIBUTING.md](CONTRIBUTING.md) first, and follow the [Code of Conduct](CODE_OF_CONDUCT.md).

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).

By [Khaled Omar](https://sunnysapartment.com).
