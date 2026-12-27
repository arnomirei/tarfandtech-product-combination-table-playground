# Release readiness — TarfandTech Product Combination Table

This checklist applies to the WordPress.org packaging candidate. It does not change the canonical private repository.

## Established project conventions

- License: GPL-2.0-or-later.
- Plugin folder/slug: `tarfandtech-product-combination-table`.
- Text domain: `tarfandtech-product-combination-table`.
- Primary documentation language: English.
- Persian localization: `fa_IR`, using the standard WordPress translation workflow.
- WordPress.org release layout: plugin files in `trunk`, versioned releases in `tags/<version>`, and a matching stable tag in `readme.txt`.

## Packaging files added

- `readme.txt`: WordPress.org readme format, feature and installation documentation.
- `license.txt`: GPL-2.0-or-later notice.
- `.distignore`: excludes repository and Playground-only material from release packaging.

## Required before submitting to WordPress.org

- [x] Run the official Plugin Check action against a clean WordPress + WooCommerce environment; result: `Success: Checks complete. No errors found.` (workflow run #104, 2026-12-24). Review environment-level WooCommerce activation notices separately; they occurred during dependency setup, before the plugin check.
- [x] Generate and validate the POT file from the complete PHP and JavaScript source with WP-CLI i18n tooling.
- [x] Add and validate the Persian `fa_IR` translation with `msgfmt --check --check-format` and `msgcmp --use-fuzzy`.
- [ ] Verify every user-facing string uses the plugin text domain and is properly internationalized.
- [x] Run WordPress Coding Standards (PHPCS); PHPCBF applied 201 automatic formatting fixes across 6 files, then the blocking PHPCS audit passed with no remaining findings (workflow run #112, 2026-12-24).
- [ ] Install the generated ZIP through the WordPress Plugins uploader and verify activation/deactivation/uninstall behavior. CI currently builds and validates the ZIP, then smoke-tests the staged plugin directory.
- [x] Run the minimum-version smoke test on WordPress 6.2, WooCommerce 8.2.3 and PHP 7.4 (CI workflow run #148).
- [x] Run the official Plugin Check environment on current WordPress 7.2 with the current WooCommerce dependency installed and TTPCT activated (CI workflow run #148). This is a Plugin Check/activation test, not a full manual functional matrix.
- [x] Exclude `assets/playground` and `.wp-env.minimum.json` in `.distignore`; the ZIP guard checks both. The latest CI artifact (run #162) was extracted and verified: 25 plugin files, valid ZIP integrity, correct slug folder, and no Playground/test files.
- [x] Confirm the package folder name and plugin header match `tarfandtech-product-combination-table`.
- [ ] Create the WordPress.org SVN `trunk` and version tag only after the above checks pass.

## Current evidence and limitations

- GitHub Actions syntax workflow checks PHP syntax, JavaScript syntax, and Blueprint JSON validity; all passed in workflow run #104.
- Official WordPress Plugin Check passed in workflow run #104 with no plugin-check errors.
- Manual WordPress Playground testing has passed for the currently tested scenarios.
- Plugin Check, i18n catalog validation, PHP/JavaScript/Blueprint syntax, and the blocking PHPCS audit have passed in CI. Minimum-version compatibility and a clean ZIP installation test remain outstanding.
- The minimum versions currently declared in the plugin header are WordPress 6.2 and PHP 7.4. They must be verified before submission.
- `Tested up to: 7.2` is backed by the current WordPress 7.2 Plugin Check environment, where WooCommerce and TTPCT were installed/activated and the plugin check was executed. The minimum-version smoke test separately covers WordPress 6.2, WooCommerce 8.2.3 and PHP 7.4 (latest full CI run #162 passed).


## WordPress.org screenshots

- [ ] Finalize screenshot 1: combination table with visible, correct variation images and no clipped content.
- [ ] Finalize screenshot 2: advanced order review with readable columns and no clipped content.
- [ ] Finalize screenshot 3: WooCommerce cart with real product thumbnails.
- [x] Settings screenshots 4 and 6 are usable as supporting captures; screenshot 5 is readable but should be recaptured with the full panel visible.
- Do not fabricate UI screenshots or replace product/cart captures with mockups.
