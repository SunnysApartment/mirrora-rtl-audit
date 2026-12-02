# Contributing to Mirrora RTL Audit

Thanks for helping. Mirrora RTL Audit finds right-to-left (Arabic, Persian, Urdu) layout bugs in WordPress themes and plugins. Bug reports, false positives, new rules, translations and documentation fixes are all welcome. By taking part you agree to follow the [Code of Conduct](CODE_OF_CONDUCT.md).

## Set up

You need PHP 7.4 or newer, Composer, and Node (for `npx`). Docker is needed for the local WordPress site.

```bash
git clone https://github.com/SunnysApartment/mirrora-rtl-audit.git
cd mirrora-rtl-audit
composer install
npx @wordpress/env start    # http://localhost:8888  (admin / password)
```

The local site loads this plugin and Plugin Check. To try it in Arabic:

```bash
npx @wordpress/env run cli wp language core install ar --activate
```

## Run the checks

```bash
php tests/run.php                                  # rules tests, no WordPress needed
composer lint                                      # WordPress Coding Standards + PHP compatibility
composer lint:fix                                  # auto-fix what phpcbf can
npx @wordpress/env run cli wp plugin check mirrora-rtl-audit   # Plugin Check, needs the wp-env site running
python3 tests/overlay-check.py                     # page audit test (pip install playwright; playwright install chromium)
bash bin/build-zip.sh                              # builds dist/mirrora-rtl-audit.zip
```

Please run at least `php tests/run.php` and `composer lint` before opening a pull request.

## Rules every change must follow

- **Prefixes.** Prefix all functions, classes, hooks, options and globals with `rtld_` / `RTLD_`. The text domain is `mirrora-rtl-audit`.
- **Translatable strings.** Every user-facing string goes through `__()` and friends in PHP or `wp.i18n` in JavaScript. Add a translator comment to any string with placeholders.
- **Capability and nonce.** Every action that changes state checks `rtld_current_user_can()` and a nonce (`check_admin_referer`).
- **Sanitize early, escape late.** Use `sanitize_key`, `wp_unslash` and similar on input; use `esc_html`, `esc_attr`, `esc_url` at the point of output.
- **Read-only.** The plugin never writes to theme or plugin files.
- **No external requests.** No remote HTTP calls, tracking, telemetry or remote assets.
- **Logical CSS in our own styles.** Files in `assets/css/` use `margin-inline-start`, `inset-inline-end` and so on, not `left`/`right`. The report UI must work in an Arabic admin.
- **PHP 7.4.** No `match`, union types, named arguments or `str_contains`. WordPress 6.3 or newer.
- **Keep `RTLD_Rules` pure.** `includes/class-rtld-rules.php` must not call WordPress functions, so `php tests/run.php` runs without WordPress.

The README has the project layout and the list of what each rule flags.

## How to add a new CSS rule

1. Add the check to `RTLD_Rules::check()` in `includes/class-rtld-rules.php`. Give the rule a short id (for example `position-keyword`) and make it produce a suggestion.
2. Add a label for the id in `RTLD_Admin::rule_label()` (the `rule_labels()` array in `includes/class-rtld-admin.php`). Use `__()` with the `mirrora-rtl-audit` text domain.
3. Add a line that triggers the rule to `tests/fixtures/sample.css`. Add it at the end so existing line numbers do not shift.
4. Add the expected `line:rule` entry to the `$expected` array in `tests/run.php`, in line order. If the suggestion text matters, add an assertion for it too.
5. Add a fixture line for the case that must not be flagged (a symmetric pair, an `[dir=rtl]` scope, and so on). False positives cost more trust than missed findings.
6. Run `php tests/run.php` and `composer lint`.

## Report a false positive

A false positive is a CSS rule that Mirrora RTL Audit flags but that works fine in RTL. Use the "False positive" issue form and include:

- The smallest CSS snippet that still gets flagged. Strip it down to one or two rules.
- What Mirrora RTL Audit reported (rule, suggestion).
- Why it is wrong, for example "this is already scoped by `[dir=ltr]`" or "left and right are set symmetrically".
- The theme or plugin the CSS came from, with its version if you know it.

If you can add the snippet to `tests/fixtures/sample.css` with the expectation in `tests/run.php`, even better.

## Translations

All strings use the `mirrora-rtl-audit` text domain, and WordPress.org loads translations automatically, so the plugin does not call `load_plugin_textdomain()`. Translations are not bundled with the plugin. They are managed on [translate.wordpress.org](https://translate.wordpress.org/projects/wp-plugins/mirrora-rtl-audit/), where anyone can contribute a language. Wording fixes to the English source strings are welcome as pull requests.

Do not name a script file so that it ends in `min.js` (for example `admin.js`): the WordPress translation tooling treats that ending as a minified file and files its strings under the wrong name.

## Commits and pull requests

- Branch from `main` and keep each pull request to one change.
- Write short commit messages in the imperative: "Flag background-position keywords", not "Flagged" or "Updates".
- Describe what changed and why in the pull request. Link the issue if there is one.
- Fill in the pull request checklist. If you changed any UI, test it in an RTL locale such as Arabic.
- Do not bump the version or edit the changelog unless a maintainer asks.

## License

Mirrora RTL Audit is licensed under GPL-2.0-or-later. By submitting a contribution you agree that it is licensed under GPL-2.0-or-later too.
