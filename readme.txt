=== TarfandTech Product Combination Table ===
Contributors: arnomirei
Tags: woocommerce, product-variations, product-table, bulk-ordering
Requires at least: 6.2
Requires PHP: 7.4
Tested up to: 7.2
Requires Plugins: woocommerce
Stable tag: 0.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Display WooCommerce product variations in an order-oriented combination table and let customers submit quantities together.

== Description ==

TarfandTech Product Combination Table provides an alternative way to browse and order variable products in WooCommerce.

The plugin groups product variations into a structured table, helping customers compare combinations and enter quantities without opening each variation separately.

Key features:

* Display a combination table on supported variable product pages.
* Render a table for a selected product with the [ttpct_table] shortcode.
* Select a global primary product attribute in the plugin settings.
* Build combination labels from the remaining variation attributes.
* Display variation prices, stock information, quantities and line totals.
* Distinguish zero-price or inquiry-only variations from purchasable variations.
* Configure inquiry actions and selected table display options.
* Support grouped ordering, quantity confirmation and submission to the WooCommerce cart.
* Validate submitted quantities on the server and roll back partial cart additions when a batch cannot be completed.

WooCommerce must be installed and active.

== Installation ==

1. Upload the `tarfandtech-product-combination-table` folder to the `/wp-content/plugins/` directory, or install the plugin ZIP through the WordPress Plugins screen.
2. Activate WooCommerce.
3. Activate TarfandTech Product Combination Table through the Plugins screen.
4. Configure the plugin settings.
5. Open a variable product page to view the table, or place `[ttpct_table product_id="123"]` in a page or post and replace `123` with the product ID.

== Frequently Asked Questions ==

= Does this plugin require WooCommerce? =
Yes. WooCommerce must be installed and active.

= Which products are supported? =
The table is intended for WooCommerce variable products with product variations.

= Can I display the table with a shortcode? =
Yes. Use `[ttpct_table product_id="123"]` and replace `123` with the variable product ID.

= How are zero-price variations handled? =
Zero-price or inquiry-only variations are presented as inquiry rows rather than normal purchasable quantity rows.

== Screenshots ==

1. Combination table on a variable product page.
2. Quantity entry and grouped order interface.
3. Plugin settings.

== Changelog ==

= 0.3.0 (Development) =
* Start per-product display-mode controls for choosing between the TTPCT combination table and the default WooCommerce variation form.

= 0.2.0 =
* Add full and compact responsive column headings.
* Inherit typography from the active theme and improve responsive display controls.
* Add configurable column heading labels and localized interface strings.
* Improve the administration layout for column heading settings.
* Expand the Persian Blueprint fixture to cover three attributes and eight combinations.

= 0.1.1 =
* Add grouped quantity confirmation and final order submission workflow.
* Improve server-side quantity and stock validation.
* Roll back partial cart additions when a batch submission fails.
* Add configurable inquiry rows and table display options.
* Improve responsive table controls and order feedback.

= 0.1.0 =
* Initial development release.

== Upgrade Notice ==

= 0.3.0 (Development) =
Development branch for per-product control of variation display. Not yet approved as a production release.
