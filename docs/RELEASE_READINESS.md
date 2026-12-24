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
- [ ] Test activation, deactivation, uninstall behavior, and a clean ZIP installation.
- [ ] Test on the minimum declared WordPress and PHP versions.
- [ ] Verify compatibility with the current supported WooCommerce release; do not claim a tested version until that test is completed.
- [ ] Review third-party code/assets and ensure the distributed package contains no Playground fixtures, test instrumentation, secrets, or development-only files.
- [ ] Confirm the final package folder name and plugin header match the WordPress.org slug.
- [ ] Create the WordPress.org SVN `trunk` and version tag only after the above checks pass.

## Current evidence and limitations

- GitHub Actions syntax workflow checks PHP syntax, JavaScript syntax, and Blueprint JSON validity; all passed in workflow run #104.
- Official WordPress Plugin Check passed in workflow run #104 with no plugin-check errors.
- Manual WordPress Playground testing has passed for the currently tested scenarios.
- Plugin Check, i18n catalog validation, PHP/JavaScript/Blueprint syntax, and the blocking PHPCS audit have passed in CI. Minimum-version compatibility and a clean ZIP installation test remain outstanding.
- The minimum versions currently declared in the plugin header are WordPress 6.2 and PHP 7.4. They must be verified before submission.
- `Tested up to: 7.2` is currently declared in `readme.txt`; the release owner must verify that this version is genuinely covered by a compatibility test before submission.
